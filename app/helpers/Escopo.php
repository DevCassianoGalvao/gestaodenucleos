<?php

/**
 * Escopo de acesso: EM QUAIS institutos/projetos/núcleos o usuário pode atuar.
 * Diferente de Permissão (O QUE ele pode fazer — ver Permissao.php).
 *
 * super_admin sempre enxerga tudo. Demais usuários herdam de cima para baixo:
 * escopo de instituto → todos os projetos e núcleos dele; escopo de projeto →
 * todos os núcleos dele; escopo de núcleo → só aquele núcleo. Professores
 * cadastrados via nucleo_professores (fluxo tradicional) continuam
 * funcionando sem precisar de linha em escopos_usuario.
 */
class Escopo
{
    private static array $cacheSuper = [];

    public static function isSuperAdmin(int $usuarioId): bool
    {
        if (isset(self::$cacheSuper[$usuarioId])) {
            return self::$cacheSuper[$usuarioId];
        }
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT perfil FROM usuarios WHERE id = ? LIMIT 1");
        $stmt->execute([$usuarioId]);
        return self::$cacheSuper[$usuarioId] = ($stmt->fetchColumn() === 'super_admin');
    }

    public static function institutosPermitidos(int $usuarioId): array
    {
        $db = Database::getInstance();
        if (self::isSuperAdmin($usuarioId)) {
            return array_map('intval', $db->query("SELECT id FROM institutos")->fetchAll(PDO::FETCH_COLUMN));
        }

        $direto = self::idsPorTipo($db, $usuarioId, 'instituto');

        $viaProjeto = $db->prepare("
            SELECT DISTINCT p.instituto_id FROM escopos_usuario eu
            JOIN projetos p ON p.id = eu.referencia_id
            WHERE eu.usuario_id = ? AND eu.tipo = 'projeto'
        ");
        $viaProjeto->execute([$usuarioId]);

        $viaNucleo = $db->prepare("
            SELECT DISTINCT p.instituto_id FROM escopos_usuario eu
            JOIN nucleos n ON n.id = eu.referencia_id
            JOIN projetos p ON p.id = n.projeto_id
            WHERE eu.usuario_id = ? AND eu.tipo = 'nucleo'
        ");
        $viaNucleo->execute([$usuarioId]);

        return self::unicos(array_merge(
            $direto,
            $viaProjeto->fetchAll(PDO::FETCH_COLUMN),
            $viaNucleo->fetchAll(PDO::FETCH_COLUMN)
        ));
    }

    public static function projetosPermitidos(int $usuarioId): array
    {
        $db = Database::getInstance();
        if (self::isSuperAdmin($usuarioId)) {
            return array_map('intval', $db->query("SELECT id FROM projetos")->fetchAll(PDO::FETCH_COLUMN));
        }

        $direto = self::idsPorTipo($db, $usuarioId, 'projeto');

        $institutoIds = self::idsPorTipo($db, $usuarioId, 'instituto');
        $viaInstituto = [];
        if ($institutoIds) {
            [$where, $params] = self::whereIn($institutoIds, 'instituto_id');
            $stmt = $db->prepare("SELECT id FROM projetos WHERE $where");
            $stmt->execute($params);
            $viaInstituto = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        $viaNucleo = $db->prepare("
            SELECT DISTINCT n.projeto_id FROM escopos_usuario eu
            JOIN nucleos n ON n.id = eu.referencia_id
            WHERE eu.usuario_id = ? AND eu.tipo = 'nucleo'
        ");
        $viaNucleo->execute([$usuarioId]);

        return self::unicos(array_merge($direto, $viaInstituto, $viaNucleo->fetchAll(PDO::FETCH_COLUMN)));
    }

    public static function nucleosPermitidos(int $usuarioId): array
    {
        $db = Database::getInstance();
        if (self::isSuperAdmin($usuarioId)) {
            return array_map('intval', $db->query("SELECT id FROM nucleos")->fetchAll(PDO::FETCH_COLUMN));
        }

        $direto = self::idsPorTipo($db, $usuarioId, 'nucleo');

        // Só projetos liberados por inteiro. projetosPermitidos() também traz o
        // projeto "pai" de um núcleo, e usá-lo aqui abriria os núcleos vizinhos.
        $projetoIds = self::projetosInteiros($usuarioId);
        $viaProjeto = [];
        if ($projetoIds) {
            [$where, $params] = self::whereIn($projetoIds, 'projeto_id');
            $stmt = $db->prepare("SELECT id FROM nucleos WHERE $where");
            $stmt->execute($params);
            $viaProjeto = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        // Compatibilidade com o fluxo tradicional de professor (nucleo_professores).
        $viaProfessor = $db->prepare("SELECT nucleo_id FROM nucleo_professores WHERE usuario_id = ?");
        $viaProfessor->execute([$usuarioId]);

        return self::unicos(array_merge($direto, $viaProjeto, $viaProfessor->fetchAll(PDO::FETCH_COLUMN)));
    }

    /** Institutos concedidos diretamente (acesso a tudo que há dentro). */
    public static function institutosInteiros(int $usuarioId): array
    {
        return self::isSuperAdmin($usuarioId)
            ? self::institutosPermitidos($usuarioId)
            : self::unicos(self::idsPorTipo(Database::getInstance(), $usuarioId, 'instituto'));
    }

    /** Projetos concedidos por inteiro: diretamente ou pelo instituto. */
    public static function projetosInteiros(int $usuarioId): array
    {
        if (self::isSuperAdmin($usuarioId)) return self::projetosPermitidos($usuarioId);

        $db = Database::getInstance();
        [$where, $params] = self::whereIn(self::institutosInteiros($usuarioId), 'instituto_id');
        $stmt = $db->prepare("SELECT id FROM projetos WHERE $where");
        $stmt->execute($params);
        return self::unicos(array_merge(
            self::idsPorTipo($db, $usuarioId, 'projeto'),
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        ));
    }

    /**
     * Filtro SQL das pessoas da equipe que o usuário pode ver: ele mesmo e quem
     * atua em algo que está dentro do escopo dele. Quem tem alcance maior (ex:
     * presidente do instituto, para um coordenador de núcleo) não aparece.
     */
    public static function filtroPessoas(int $usuarioId, string $coluna = 'u.id'): array
    {
        if (self::isSuperAdmin($usuarioId)) return ['1=1', []];

        $nucleos = self::nucleosPermitidos($usuarioId);
        [$wNp, $pNp] = self::whereIn($nucleos, 'nucleo_id');
        [$wEu, $pEu] = self::whereEscoposDentro($usuarioId, $nucleos);

        return [
            "($coluna = ?
              OR $coluna IN (SELECT usuario_id FROM nucleo_professores WHERE $wNp)
              OR $coluna IN (SELECT usuario_id FROM escopos_usuario WHERE $wEu))",
            array_merge([$usuarioId], $pNp, $pEu),
        ];
    }

    public static function podeVerPessoa(int $usuarioId, int $pessoaId): bool
    {
        [$where, $params] = self::filtroPessoas($usuarioId);
        $stmt = Database::getInstance()->prepare("SELECT 1 FROM usuarios u WHERE u.id = ? AND $where");
        $stmt->execute(array_merge([$pessoaId], $params));
        return (bool) $stmt->fetch();
    }

    /** A pessoa também atua em algo fora do escopo do usuário? */
    public static function pessoaAtuaFora(int $usuarioId, int $pessoaId): bool
    {
        if (self::isSuperAdmin($usuarioId)) return false;

        $nucleos = self::nucleosPermitidos($usuarioId);
        [$wNp, $pNp] = self::whereIn($nucleos, 'nucleo_id');
        [$wEu, $pEu] = self::whereEscoposDentro($usuarioId, $nucleos);
        $stmt = Database::getInstance()->prepare("
            SELECT 1 FROM nucleo_professores WHERE usuario_id = ? AND NOT ($wNp)
            UNION ALL
            SELECT 1 FROM escopos_usuario WHERE usuario_id = ? AND NOT ($wEu)
            LIMIT 1
        ");
        $stmt->execute(array_merge([$pessoaId], $pNp, [$pessoaId], $pEu));
        return (bool) $stmt->fetch();
    }

    /** Linhas de escopos_usuario que estão inteiramente dentro do escopo do usuário. */
    private static function whereEscoposDentro(int $usuarioId, array $nucleos): array
    {
        [$wN, $pN] = self::whereIn($nucleos, 'referencia_id');
        [$wP, $pP] = self::whereIn(self::projetosInteiros($usuarioId), 'referencia_id');
        [$wI, $pI] = self::whereIn(self::institutosInteiros($usuarioId), 'referencia_id');
        return [
            "((tipo = 'nucleo' AND $wN) OR (tipo = 'projeto' AND $wP) OR (tipo = 'instituto' AND $wI))",
            array_merge($pN, $pP, $pI),
        ];
    }

    public static function podeAcessarInstituto(int $usuarioId, int $institutoId): bool
    {
        return in_array($institutoId, self::institutosPermitidos($usuarioId), true);
    }

    public static function podeAcessarProjeto(int $usuarioId, int $projetoId): bool
    {
        return in_array($projetoId, self::projetosPermitidos($usuarioId), true);
    }

    public static function podeAcessarNucleo(int $usuarioId, int $nucleoId): bool
    {
        return in_array($nucleoId, self::nucleosPermitidos($usuarioId), true);
    }

    /**
     * Monta um trecho `coluna IN (...)` seguro para usar em queries já
     * existentes. Lista vazia = nenhum acesso (nunca casa com ID real, não
     * remove o filtro por engano).
     */
    public static function whereIn(array $ids, string $coluna): array
    {
        if (empty($ids)) {
            return ["$coluna = -1", []];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        return ["$coluna IN ($placeholders)", array_values($ids)];
    }

    /**
     * Para quem um aviso ou feriado pode valer, conforme o alcance de quem cria.
     * Chaves: 'todos' (só administração geral), 'p:ID' = projeto, 'n:ID' = núcleo.
     */
    public static function destinos(int $usuarioId): array
    {
        $db = Database::getInstance();
        $lista = self::isSuperAdmin($usuarioId) ? ['todos' => 'Todos os núcleos'] : [];
        [$w, $p] = self::whereIn(self::projetosInteiros($usuarioId), 'id');
        $stmt = $db->prepare("SELECT id, nome FROM projetos WHERE status = 'ativo' AND $w ORDER BY nome");
        $stmt->execute($p);
        foreach ($stmt->fetchAll() as $x) $lista['p:' . $x['id']] = 'Projeto ' . $x['nome'] . ' inteiro';
        [$w, $p] = self::whereIn(self::nucleosPermitidos($usuarioId), 'id');
        $stmt = $db->prepare("SELECT id, nome FROM nucleos WHERE status = 'ativo' AND $w ORDER BY nome");
        $stmt->execute($p);
        foreach ($stmt->fetchAll() as $x) $lista['n:' . $x['id']] = 'Só o núcleo ' . $x['nome'];
        return $lista;
    }

    /** Chave de destinos() em [projeto_id, nucleo_id]; null se a pessoa não pode escolher isso. */
    public static function destino(int $usuarioId, string $chave): ?array
    {
        if (!isset(self::destinos($usuarioId)[$chave])) return null;
        [$tipo, $id] = explode(':', $chave . ':');
        return [$tipo === 'p' ? (int) $id : null, $tipo === 'n' ? (int) $id : null];
    }

    /** Escopos concedidos a um usuário, com nome legível — usado na tela de edição. */
    public static function doUsuario(int $usuarioId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM escopos_usuario WHERE usuario_id = ? ORDER BY tipo, referencia_id");
        $stmt->execute([$usuarioId]);
        return $stmt->fetchAll();
    }

    /**
     * Salva os escopos de um usuário. Substitui só o que está ao alcance de
     * quem concede: o que a pessoa tem em outro instituto/projeto é preservado.
     * Nunca permite conceder escopo que o concedente não possua (exceto super_admin).
     * $desejados = array de ['tipo' => 'instituto'|'projeto'|'nucleo', 'referencia_id' => int]
     */
    public static function salvar(PDO $db, int $usuarioId, array $desejados, int $concedidoPor, bool $concedentEhSuperAdmin): void
    {
        if (!$concedentEhSuperAdmin) {
            $institutosDoConcedente = self::institutosInteiros($concedidoPor);
            $projetosDoConcedente   = self::projetosInteiros($concedidoPor);
            $nucleosDoConcedente    = self::nucleosPermitidos($concedidoPor);

            $desejados = array_values(array_filter($desejados, function ($d) use ($institutosDoConcedente, $projetosDoConcedente, $nucleosDoConcedente) {
                return match ($d['tipo']) {
                    'instituto' => in_array($d['referencia_id'], $institutosDoConcedente, true),
                    'projeto'   => in_array($d['referencia_id'], $projetosDoConcedente, true),
                    'nucleo'    => in_array($d['referencia_id'], $nucleosDoConcedente, true),
                    default     => false,
                };
            }));
        }

        [$dentro, $params] = $concedentEhSuperAdmin
            ? ['1=1', []]
            : self::whereEscoposDentro($concedidoPor, $nucleosDoConcedente);
        $db->prepare("DELETE FROM escopos_usuario WHERE usuario_id = ? AND $dentro")
           ->execute(array_merge([$usuarioId], $params));

        $ins = $db->prepare("INSERT INTO escopos_usuario (usuario_id, tipo, referencia_id, concedido_por) VALUES (?, ?, ?, ?)");
        foreach ($desejados as $d) {
            $ins->execute([$usuarioId, $d['tipo'], (int) $d['referencia_id'], $concedidoPor]);
        }
    }

    private static function idsPorTipo(PDO $db, int $usuarioId, string $tipo): array
    {
        $stmt = $db->prepare("SELECT referencia_id FROM escopos_usuario WHERE usuario_id = ? AND tipo = ?");
        $stmt->execute([$usuarioId, $tipo]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    private static function unicos(array $ids): array
    {
        return array_values(array_unique(array_map('intval', $ids)));
    }
}
