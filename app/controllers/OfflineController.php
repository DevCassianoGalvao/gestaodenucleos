<?php

require_once ROOT_PATH . '/app/helpers/Chamada.php';
require_once ROOT_PATH . '/app/helpers/Cronograma.php';

/** Chamada sem internet: o celular guarda e envia quando o sinal volta. */
class OfflineController
{
    /** Quantos dias uma chamada guardada no celular ainda pode ser enviada. */
    private const DIAS = 7;

    /** Arquivo que o navegador deixa instalado. Sai por aqui porque precisa ficar na raiz do sistema. */
    public function sw(): void
    {
        $versao = 0;
        foreach (['css/main.css', 'js/offline.js', 'icones.svg'] as $f) $versao = max($versao, filemtime(ROOT_PATH . '/public/assets/' . $f));
        $versao = max($versao, filemtime(ROOT_PATH . '/public/sw.js'), filemtime(ROOT_PATH . '/app/views/sem_internet.php'));
        header('Content-Type: application/javascript; charset=utf-8');
        header('Cache-Control: no-cache');
        echo "const VERSAO = '$versao';\nconst BASE = " . json_encode((string) parse_url(APP_URL, PHP_URL_PATH)) . ";\n";
        readfile(ROOT_PATH . '/public/sw.js');
    }

    /** Página guardada no celular. Não tem dado de ninguém: a lista vem do próprio aparelho. */
    public function pagina(): void
    {
        require_once ROOT_PATH . '/app/views/sem_internet.php';
    }

    /** O que o celular precisa para fazer chamada sem sinal: turmas e aulas próximas. */
    public function dados(): void
    {
        $this->exigir();
        $db      = Database::getInstance();
        $monitor = Operacional::ehMonitor();
        $nucleos = [];
        foreach (Operacional::nucleos() as $n) {
            $id = (int) $n['id'];
            $stmt = $db->prepare("SELECT id FROM grade_horarios WHERE nucleo_id = ? AND status = 'ativo'" . ($monitor ? '' : ' AND professor_id = ' . (int) Auth::id()));
            $stmt->execute([$id]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $h) {
                Cronograma::gerarOcorrenciasIntervalo($db, date('Y-m-d'), date('Y-m-d', strtotime('+' . self::DIAS . ' days')), (int) $h);
            }
            $stmt = $db->prepare("SELECT id, nome FROM alunos WHERE nucleo_id = ? AND status = 'ativo' ORDER BY nome");
            $stmt->execute([$id]);
            $alunos = $stmt->fetchAll();
            $stmt = $db->prepare("
                SELECT ap.id, ap.data, LEFT(ap.horario_inicio, 5) AS inicio, LEFT(ap.horario_fim, 5) AS fim, u.nome AS professor
                FROM aulas_previstas ap JOIN usuarios u ON u.id = ap.professor_id
                WHERE ap.nucleo_id = ? AND ap.status = 'prevista' AND ap.chamada_id IS NULL AND ap.data BETWEEN ? AND ?" . ($monitor ? '' : ' AND ap.professor_id = ' . (int) Auth::id()) . '
                ORDER BY ap.data, ap.horario_inicio');
            $stmt->execute([$id, Cronograma::dataLimite((int) $n['prazo_chamada_dias']), date('Y-m-d', strtotime('+' . self::DIAS . ' days'))]);
            $nucleos[] = ['id' => $id, 'nome' => $n['nome'], 'prazo' => (int) $n['prazo_chamada_dias'], 'alunos' => $alunos, 'aulas' => $stmt->fetchAll()];
        }
        $this->json(200, ['uid' => (int) Auth::id(), 'csrf' => Security::csrfToken(), 'monitor' => $monitor, 'nucleos' => $nucleos]);
    }

    /** Recebe uma chamada guardada. Mandar duas vezes não duplica (id_envio). */
    public function receber(): void
    {
        $this->exigir();
        if (!hash_equals(Security::csrfToken(), (string) ($_POST['csrf_token'] ?? ''))) $this->json(403, ['erro' => 'sessao']);
        $db    = Database::getInstance();
        $envio = strtolower((string) ($_POST['id_envio'] ?? ''));
        if (!preg_match('/^[0-9a-f-]{36}$/', $envio)) $this->recusar('Os dados guardados estão incompletos.');

        if ($this->jaRecebida($db, $envio)) $this->json(200, ['ok' => true]);

        $nucleo = Operacional::nucleo();
        if (!$nucleo || !isset($_POST['nucleo_id'])) $this->recusar('Você não está mais vinculado a esse núcleo.');
        $nucleoId = (int) $nucleo['id'];
        $monitor  = Operacional::ehMonitor();

        // A hora é a do celular. Quem confere depois vê os dois horários na chamada.
        $feito = min(time(), (int) ($_POST['feito_em'] ?? 0));
        if ($feito < strtotime('-' . self::DIAS . ' days')) $this->recusar('Ficou mais de ' . self::DIAS . ' dias no celular sem ser enviada.');
        $limite = date('Y-m-d', strtotime('-' . (int) $nucleo['prazo_chamada_dias'] . ' days', $feito));

        $sql = "SELECT * FROM aulas_previstas WHERE nucleo_id = ?" . ($monitor ? '' : ' AND professor_id = ' . (int) Auth::id());
        $aula = null;
        if ($aulaId = (int) ($_POST['aula_prevista_id'] ?? 0)) {
            $stmt = $db->prepare("$sql AND id = ?");
            $stmt->execute([$nucleoId, $aulaId]);
            $aula = $stmt->fetch() ?: $this->recusar('Essa aula saiu do cronograma.');
            if ($aula['status'] === 'cancelada') $this->recusar('A aula de ' . date('d/m', strtotime($aula['data'])) . ' foi cancelada pela coordenação.');
            $data = $aula['data'];
            $professorId = (int) $aula['professor_id'];
        } else {
            $data = (string) ($_POST['data_aula'] ?? '');
            $d = DateTime::createFromFormat('!Y-m-d', $data);
            if (!$d || $d->format('Y-m-d') !== $data) $this->recusar('A data da aula não é válida.');
            $professorId = Operacional::professorResponsavel($nucleoId) ?? $this->recusar('Faltou escolher o professor da aula.');
            // Se havia aula no cronograma nesse dia, a chamada é dela.
            $stmt = $db->prepare("$sql AND professor_id = ? AND data = ? AND chamada_id IS NULL AND status <> 'cancelada' ORDER BY horario_inicio LIMIT 1");
            $stmt->execute([$nucleoId, $professorId, $data]);
            $aula = $stmt->fetch() ?: null;
        }
        if ($data > date('Y-m-d', $feito) || $data < $limite) $this->recusar('A aula de ' . date('d/m', strtotime($data)) . ' estava fora do prazo para lançar chamada.');

        // Só entra quem aparecia na lista do celular e é mesmo deste núcleo.
        $lista = array_values(array_unique(array_map('intval', (array) ($_POST['lista'] ?? []))));
        [$w, $p] = Escopo::whereIn($lista, 'id');
        $stmt = $db->prepare("SELECT id FROM alunos WHERE nucleo_id = ? AND $w");
        $stmt->execute([$nucleoId, ...$p]);
        $alunos = $lista ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
        if (!$alunos) $this->recusar('Nenhum aluno da lista está neste núcleo.');

        $db->beginTransaction();
        try {
            $id = Chamada::gravar($db, $nucleoId, $professorId, $data, $aula, $alunos,
                array_flip(array_map('intval', (array) ($_POST['presentes'] ?? []))),
                ['sem_internet_em' => date('Y-m-d H:i:s', $feito), 'id_envio' => $envio]);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($this->jaRecebida($db, $envio)) $this->json(200, ['ok' => true]); // dois envios ao mesmo tempo
            error_log('[Offline] ' . $e->getMessage());
            $this->json(500, ['erro' => 'servidor']);
        }
        if ($id === null) {
            if ($this->jaRecebida($db, $envio)) $this->json(200, ['ok' => true]);
            $this->recusar('A chamada de ' . date('d/m', strtotime($data)) . ' já tinha sido registrada.');
        }
        Security::auditLog('cadastro', 'chamadas', $id, null, ['sem_internet_em' => date('Y-m-d H:i:s', $feito)]);
        $this->json(200, ['ok' => true, 'data' => date('d/m', strtotime($data))]);
    }

    private function jaRecebida(PDO $db, string $envio): bool
    {
        $stmt = $db->prepare('SELECT 1 FROM chamadas WHERE id_envio = ?');
        $stmt->execute([$envio]);
        return (bool) $stmt->fetch();
    }

    private function exigir(): void
    {
        if (!Operacional::pode()) $this->json(401, ['erro' => 'entrar']);
    }

    /** Não adianta tentar de novo: o celular mostra o motivo e tira da fila. */
    private function recusar(string $motivo): never
    {
        $this->json(422, ['recusada' => $motivo]);
    }

    private function json(int $codigo, array $dados): never
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
