<?php
/**
 * Cron: avisa por e-mail sobre prazos de prestação de contas, relatórios e
 * documentos. A coordenação recebe um resumo; o professor, o relatório do
 * próprio núcleo.
 *
 * Configurar no cPanel → Cron Jobs, uma vez por dia às 8h (0 8 * * *):
 *   php /home/<user>/gestao-nucleos/cron/notificar_prazos.php >> /home/<user>/gestao-nucleos/logs/cron.log 2>&1
 */

define('ROOT_PATH', dirname(__DIR__));
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once ROOT_PATH . '/config/config.php';
foreach (['models/Database', 'helpers/Auth', 'helpers/Security', 'helpers/Permissao', 'helpers/Escopo', 'helpers/Operacional', 'helpers/Mailer', 'helpers/Alertas'] as $f) {
    require_once ROOT_PATH . "/app/$f.php";
}

// Só nestes dias, para o aviso não virar ruído. Vencidos repetem a cada 7 dias.
$avisar = fn(int $d) => in_array($d, [30, 7, 3, 1, 0, -1], true) || ($d < 0 && $d % 7 === 0);
$log    = fn(string $m) => fwrite(STDOUT, '[' . date('Y-m-d H:i:s') . "] $m\n");
$db     = Database::getInstance();
$ja     = $db->prepare("SELECT 1 FROM notificacoes_log WHERE tipo = ? AND enviado_para = ? AND status = 'enviado' AND DATE(criado_em) = CURDATE() LIMIT 1");

$enviar = function (array $u, string $tipo, string $titulo, array $itens, string $url) use ($ja, $log): void {
    $ja->execute([$tipo, $u['email']]);
    if (!$itens || $ja->fetch()) return;
    $ok = Mailer::aviso($u['email'], $u['nome'], $tipo, $titulo, implode("\n", array_map(fn($i) => '• ' . $i, $itens)), 'Abrir o sistema', APP_URL . $url);
    $log("$tipo para usuário {$u['id']}: " . ($ok ? 'enviado' : 'falhou'));
};

// Coordenação e administração
foreach ($db->query("SELECT id, nome, email FROM usuarios WHERE perfil IN ('super_admin','gestor') AND COALESCE(cargo, '') <> 'monitor' AND status = 'ativo'")->fetchAll() as $u) {
    $itens = array_filter(Alertas::lista((int) $u['id']), fn($a) => $avisar($a['dias']));
    $enviar($u, 'prazos-coordenacao', 'Prazos da prestação de contas', array_map(fn($a) => $a['texto'] . ', ' . Alertas::quando($a['dias']), $itens), '/relatorios');
}

// Professores: relatório do núcleo ainda não enviado
$porProfessor = [];
foreach (Relatorio::modelos(array_map('intval', $db->query("SELECT id FROM projetos WHERE status = 'ativo'")->fetchAll(PDO::FETCH_COLUMN)), 'nucleo') as $m) {
    $st = $db->prepare("SELECT chave, status FROM relatorios WHERE modelo_id = ?");
    $st->execute([$m['id']]);
    $feitos = $st->fetchAll(PDO::FETCH_KEY_PAIR);
    $profs = $db->prepare("SELECT u.id, u.nome, u.email, n.id AS nucleo_id, n.nome AS nucleo FROM nucleo_professores np JOIN usuarios u ON u.id = np.usuario_id JOIN nucleos n ON n.id = np.nucleo_id WHERE n.projeto_id = ? AND n.status = 'ativo' AND u.status = 'ativo'");
    $profs->execute([$m['projeto_id']]);
    $profs = $profs->fetchAll();
    foreach (Relatorio::periodos($m) as $p) {
        $dias = (int) round((strtotime($p['limite']) - strtotime(date('Y-m-d'))) / 86400);
        if ($p['fim'] >= date('Y-m-d') || !$avisar($dias)) continue;
        foreach ($profs as $u) {
            if (in_array($feitos["{$m['id']}-{$u['nucleo_id']}-{$p['inicio']}"] ?? '', ['enviado', 'aprovado'], true)) continue;
            $porProfessor[$u['id']]['u'] = $u;
            $porProfessor[$u['id']]['itens'][] = "{$m['nome']}, {$p['rotulo']}, {$u['nucleo']}: " . Alertas::quando($dias);
        }
    }
}
foreach ($porProfessor as $x) $enviar($x['u'], 'prazos-professor', 'Relatório para enviar', $x['itens'], '/relatorios');
$log('Prazos verificados.');
