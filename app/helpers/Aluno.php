<?php

/** Regras do aluno: ficha, vagas do núcleo, faltas seguidas e quem pode ver. */
class Aluno
{
    /** Quantas faltas seguidas acendem o alerta. */
    public const FALTAS = 3;

    public const PARENTESCOS = ['Mãe', 'Pai', 'Avó ou avô', 'Tia ou tio', 'Irmã ou irmão', 'Responsável legal', 'Outro'];

    private const CAMPOS = ['responsavel_nome', 'responsavel_parentesco', 'responsavel_telefone', 'emergencia_nome', 'emergencia_telefone', 'saude_obs', 'autoriza_imagem'];

    /** Mesma regra de falta(), em SQL. Alias `a` = alunos. */
    public const SQL_INCOMPLETA = "(a.data_nascimento IS NULL OR a.emergencia_telefone IS NULL OR a.autoriza_imagem IS NULL
        OR (TIMESTAMPDIFF(YEAR, a.data_nascimento, CURDATE()) < 18 AND (a.responsavel_nome IS NULL OR a.responsavel_telefone IS NULL)))";

    // ── Ficha ─────────────────────────────────────────────────────────────────

    public static function idade(?string $nascimento): ?int
    {
        return $nascimento ? (new DateTime($nascimento))->diff(new DateTime('today'))->y : null;
    }

    /** O que ainda falta preencher, em palavras de quem usa. */
    public static function falta(array $a): array
    {
        $idade = self::idade($a['data_nascimento']);
        $f = [];
        if ($idade === null) $f[] = 'data de nascimento';
        if ($idade !== null && $idade < 18 && (!$a['responsavel_nome'] || !$a['responsavel_telefone'])) $f[] = 'responsável';
        if (!$a['emergencia_telefone']) $f[] = 'contato de emergência';
        if ($a['autoriza_imagem'] === null) $f[] = 'autorização de imagem';
        return $f;
    }

    /**
     * Lê a ficha do formulário. Com $exigir (cadastro feito pela família), o
     * responsável do menor, a emergência e a resposta sobre imagem são obrigatórios.
     */
    public static function lerFicha(?string $nascimento, bool $exigir = false): array
    {
        $max = ['responsavel_nome' => 150, 'responsavel_parentesco' => 40, 'responsavel_telefone' => 20, 'emergencia_nome' => 150, 'emergencia_telefone' => 20, 'saude_obs' => 2000];
        $f = [];
        foreach ($max as $c => $n) $f[$c] = mb_substr(Security::sanitize((string) ($_POST[$c] ?? '')), 0, $n) ?: null;
        $img = (string) ($_POST['autoriza_imagem'] ?? '');
        $f['autoriza_imagem'] = in_array($img, ['0', '1'], true) ? (int) $img : null;

        $e = [];
        foreach (['responsavel_telefone', 'emergencia_telefone'] as $c) {
            if ($f[$c] && strlen(preg_replace('/\D/', '', $f[$c])) < 8) $e[$c] = 'Confira o telefone. Parece faltar número.';
        }
        if ($exigir) {
            if (!$nascimento) $e['data_nascimento'] = 'Informe a data de nascimento.';
            elseif (self::idade($nascimento) < 18) {
                if (!$f['responsavel_nome'])     $e['responsavel_nome'] = 'Para menor de 18 anos, informe o responsável.';
                if (!$f['responsavel_telefone']) $e['responsavel_telefone'] = 'Informe o telefone do responsável.';
            }
            if (!$f['emergencia_telefone']) $e['emergencia_telefone'] = $e['emergencia_telefone'] ?? 'Informe um telefone para emergência.';
            if ($f['autoriza_imagem'] === null) $e['autoriza_imagem'] = 'Escolha sim ou não.';
        }
        return [$f, $e];
    }

    public static function salvarFicha(PDO $db, int $id, array $f, ?int $por): void
    {
        $stmt = $db->prepare('SELECT autoriza_imagem FROM alunos WHERE id = ?');
        $stmt->execute([$id]);
        $antes = $stmt->fetchColumn();
        $antes = $antes === null || $antes === false ? null : (int) $antes;

        $sets = implode(', ', array_map(fn($c) => "$c = ?", self::CAMPOS));
        $db->prepare("UPDATE alunos SET $sets WHERE id = ?")->execute([...array_map(fn($c) => $f[$c], self::CAMPOS), $id]);
        // Guarda quando e quem respondeu, só quando a resposta muda.
        if ($antes !== $f['autoriza_imagem']) {
            $db->prepare('UPDATE alunos SET autoriza_imagem_em = IF(? IS NULL, NULL, NOW()), autoriza_imagem_por = ? WHERE id = ?')
               ->execute([$f['autoriza_imagem'], $f['autoriza_imagem'] === null ? null : $por, $id]);
        }
    }

    // ── Vagas ─────────────────────────────────────────────────────────────────

    /** vagas e livres nulos = núcleo sem limite. Com $travar, segura o núcleo até o fim da transação. */
    public static function vagas(PDO $db, int $nucleoId, bool $travar = false): array
    {
        $stmt = $db->prepare('SELECT vagas FROM nucleos WHERE id = ?' . ($travar ? ' FOR UPDATE' : ''));
        $stmt->execute([$nucleoId]);
        $vagas = $stmt->fetchColumn();
        $vagas = $vagas === null || $vagas === false ? null : (int) $vagas;
        $stmt = $db->prepare("SELECT COALESCE(SUM(status = 'ativo'), 0) AS ativos, COALESCE(SUM(status = 'espera'), 0) AS espera FROM alunos WHERE nucleo_id = ?");
        $stmt->execute([$nucleoId]);
        $c = $stmt->fetch();
        return [
            'vagas' => $vagas, 'ativos' => (int) $c['ativos'], 'espera' => (int) $c['espera'],
            'livres' => $vagas === null ? null : max(0, $vagas - (int) $c['ativos']),
        ];
    }

    /**
     * Situação de quem se cadastra agora: vaga livre entra ativo; núcleo cheio, ou
     * com gente esperando na frente, vai para a lista. Chamar dentro de transação.
     */
    public static function situacaoNova(PDO $db, int $nucleoId): string
    {
        $v = self::vagas($db, $nucleoId, true);
        return $v['livres'] !== null && $v['livres'] <= $v['espera'] ? 'espera' : 'ativo';
    }

    // ── Faltas seguidas ───────────────────────────────────────────────────────

    /**
     * Alunos ativos com FALTAS ou mais faltas seguidas até a última chamada, dos
     * núcleos dados. 'falado' = alguém já conversou e não houve novo alerta depois.
     */
    public static function faltando(PDO $db, array $nucleoIds): array
    {
        [$w, $p] = Escopo::whereIn($nucleoIds, 'a.nucleo_id');
        $stmt = $db->prepare("
            SELECT a.*, n.nome AS nucleo, pr.nome AS projeto, up.ultima,
                   COUNT(*) AS faltas, MIN(c.data_aula) AS desde,
                   ct.em AS contato_em, SUM(c.data_aula > DATE(ct.em)) AS faltas_depois,
                   (SELECT x.observacao FROM aluno_contatos x WHERE x.aluno_id = a.id ORDER BY x.id DESC LIMIT 1) AS contato_obs,
                   (SELECT u.nome FROM aluno_contatos x JOIN usuarios u ON u.id = x.usuario_id WHERE x.aluno_id = a.id ORDER BY x.id DESC LIMIT 1) AS contato_por
            FROM alunos a
            JOIN nucleos n ON n.id = a.nucleo_id AND n.status = 'ativo'
            JOIN projetos pr ON pr.id = n.projeto_id
            JOIN chamada_presencas cp ON cp.aluno_id = a.id AND cp.presente = 0
            JOIN chamadas c ON c.id = cp.chamada_id AND c.nucleo_id = a.nucleo_id
            LEFT JOIN (
                SELECT cp2.aluno_id, MAX(c2.data_aula) AS ultima FROM chamada_presencas cp2 JOIN chamadas c2 ON c2.id = cp2.chamada_id
                WHERE cp2.presente = 1 GROUP BY cp2.aluno_id
            ) up ON up.aluno_id = a.id
            LEFT JOIN (SELECT aluno_id, MAX(criado_em) AS em FROM aluno_contatos GROUP BY aluno_id) ct ON ct.aluno_id = a.id
            WHERE a.status = 'ativo' AND (up.ultima IS NULL OR c.data_aula > up.ultima) AND $w
            GROUP BY a.id, n.nome, pr.nome, up.ultima, ct.em
            HAVING faltas >= " . self::FALTAS . "
            ORDER BY faltas DESC, a.nome
        ");
        $stmt->execute($p);
        $lista = $stmt->fetchAll();
        foreach ($lista as &$a) {
            $a['falado'] = $a['contato_em'] && substr($a['contato_em'], 0, 10) >= $a['desde'] && (int) $a['faltas_depois'] < self::FALTAS;
        }
        return $lista;
    }

    /** Telefone de quem procurar: responsável, WhatsApp, telefone ou emergência. [número, de quem] */
    public static function contato(array $a): ?array
    {
        $quem = $a['responsavel_nome'] ? $a['responsavel_nome'] . ($a['responsavel_parentesco'] ? " ({$a['responsavel_parentesco']})" : '') : 'Responsável';
        foreach ([[$a['responsavel_telefone'], $quem], [$a['whatsapp'], $a['nome']], [$a['telefone'], $a['nome']], [$a['emergencia_telefone'], $a['emergencia_nome'] ?: 'Emergência']] as [$t, $n]) {
            if ($t && strlen(preg_replace('/\D/', '', $t)) >= 8) return [$t, $n];
        }
        return null;
    }

    /** Link que abre a conversa no WhatsApp. Sem DDD não dá para montar. */
    public static function whats(?string $telefone, string $mensagem = ''): ?string
    {
        $n = ltrim(preg_replace('/\D/', '', (string) $telefone), '0');
        if (strlen($n) === 10 || strlen($n) === 11) $n = '55' . $n;
        if (!preg_match('/^55\d{10,11}$/', $n)) return null;
        return "https://wa.me/$n" . ($mensagem !== '' ? '?text=' . rawurlencode($mensagem) : '');
    }

    // ── Acesso ────────────────────────────────────────────────────────────────

    /** Núcleos cujos alunos a pessoa logada acompanha: professor, monitor ou gestão com a permissão. */
    public static function nucleos(string $perm = 'alunos.visualizar'): array
    {
        Auth::requireAuth();
        if (Operacional::pode()) {
            $ids = array_map('intval', array_column(Operacional::nucleos(), 'id'));
        } else {
            Auth::requireAdminArea();
            Permissao::requer($perm);
            $ids = Escopo::nucleosPermitidos((int) Auth::id());
        }
        [$w, $p] = Escopo::whereIn($ids, 'n.id');
        $stmt = Database::getInstance()->prepare("
            SELECT n.id, n.nome, n.municipio, n.estado, pr.id AS projeto_id, pr.nome AS projeto, pr.logo, i.nome AS instituto, i.logotipo, i.identificacao, i.responsavel_nome
            FROM nucleos n JOIN projetos pr ON pr.id = n.projeto_id JOIN institutos i ON i.id = pr.instituto_id
            WHERE n.status = 'ativo' AND $w ORDER BY pr.nome, n.nome");
        $stmt->execute($p);
        return array_column($stmt->fetchAll(), null, 'id');
    }

    /** Aluno que a pessoa logada pode ver, ou página de acesso negado. */
    public static function buscar(int $id, string $perm = 'alunos.visualizar'): array
    {
        $nucleos = self::nucleos($perm);
        $stmt = Database::getInstance()->prepare('SELECT * FROM alunos WHERE id = ?');
        $stmt->execute([$id]);
        $a = $stmt->fetch();
        if (!$a || !isset($nucleos[$a['nucleo_id']])) Auth::negar();
        return $a + ['nucleo' => $nucleos[$a['nucleo_id']]['nome'], 'projeto' => $nucleos[$a['nucleo_id']]['projeto']];
    }
}
