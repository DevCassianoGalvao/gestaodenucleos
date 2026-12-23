<?php
/**
 * Apaga os dados do sistema para começar do zero. Ficam só as contas de administração geral.
 *
 *   php database/limpar_dados.php                          mostra o que seria apagado, sem mexer em nada
 *   php database/limpar_dados.php --apagar                 guarda uma cópia, pede confirmação e apaga
 *   php database/limpar_dados.php --apagar --manter=a@b.c  mantém só as contas citadas (separe com vírgula)
 *
 * Antes de apagar, copia o banco e os arquivos enviados para uma pasta fora do site.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }

define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/config/config.php';
require_once ROOT_PATH . '/app/models/Database.php';

$op     = getopt('', ['apagar', 'manter:']);
$db     = Database::getInstance();
$parar  = function (string $m): never { fwrite(STDERR, "\n$m\n"); exit(1); };
$manter = array_values(array_filter(array_map('trim', explode(',', strtolower($op['manter'] ?? '')))));

// ── Quem fica ───────────────────────────────────────────────────────────────
$contas = $db->query("SELECT id, nome, email, perfil, status, foto FROM usuarios ORDER BY nome")->fetchAll();
$ficam  = array_values(array_filter($contas, fn($c) => $manter ? in_array(strtolower($c['email']), $manter, true) : $c['perfil'] === 'super_admin'));
if ($falta = array_diff($manter, array_map('strtolower', array_column($ficam, 'email')))) $parar('Não achei esta conta: ' . implode(', ', $falta) . '. Nada foi apagado.');
if (!array_filter($ficam, fn($c) => $c['perfil'] === 'super_admin' && $c['status'] === 'ativo')) $parar('É preciso manter pelo menos uma conta de administração geral ativa. Nada foi apagado.');
$ids = implode(',', array_map('intval', array_column($ficam, 'id')));

// ── O que sai ───────────────────────────────────────────────────────────────
$tabelas = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
$limpar  = array_values(array_diff($tabelas, ['permissoes', 'usuarios']));
echo "Banco: " . DB_NAME . "\n\nVai apagar:\n";
$total = 0;
foreach ($limpar as $t) if ($n = (int) $db->query("SELECT COUNT(*) FROM `$t`")->fetchColumn()) { printf("  %-28s %d\n", $t, $n); $total += $n; }
printf("  %-28s %d\n", 'usuarios (contas)', count($contas) - count($ficam));
$total += count($contas) - count($ficam);

$fotos = array_filter(array_column($ficam, 'foto'));
$arquivos = [];
if (is_dir(UPLOAD_PATH)) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(UPLOAD_PATH, FilesystemIterator::SKIP_DOTS)) as $f) {
        $rel = substr($f->getPathname(), strlen(UPLOAD_PATH) + 1);
        if ($f->isFile() && $f->getFilename() !== '.htaccess' && !in_array($rel, $fotos, true)) $arquivos[] = $rel;
    }
}
printf("  %-28s %d\n", 'arquivos enviados', count($arquivos));
echo "\nContas que ficam, com a mesma senha:\n";
foreach ($ficam as $c) echo "  {$c['nome']} <{$c['email']}>\n";

if (!isset($op['apagar'])) { echo "\nNada foi apagado. Para apagar, rode de novo com --apagar.\n"; exit; }
if (!$total && !$arquivos) { echo "\nJá está vazio.\n"; exit; }

echo "\nPara confirmar, digite APAGAR e tecle Enter: ";
if (trim((string) fgets(STDIN)) !== 'APAGAR') $parar('Cancelado. Nada foi apagado.');

// ── Cópia de segurança ──────────────────────────────────────────────────────
$pasta = dirname(ROOT_PATH) . '/backup-nucleos-' . date('Y-m-d-His');
if (!@mkdir($pasta, 0700)) $parar("Não consegui criar a pasta $pasta. Nada foi apagado.");
echo "\nGuardando cópia em $pasta ...\n";
$sai = fopen("$pasta/banco.sql", 'wb');
$grava = function (string $s) use ($sai, $parar): void { if (fwrite($sai, $s) !== strlen($s)) $parar('Falhou ao gravar a cópia (disco cheio?). Nada foi apagado.'); };
$grava("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n");
foreach ($tabelas as $t) {
    $grava("\nDROP TABLE IF EXISTS `$t`;\n" . $db->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1] . ";\n");
    $q = $db->query("SELECT * FROM `$t`");
    $n = 0;
    while ($l = $q->fetch(PDO::FETCH_ASSOC)) {
        $grava("INSERT INTO `$t` (`" . implode('`,`', array_keys($l)) . '`) VALUES (' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $db->quote((string) $v), $l)) . ");\n");
        $n++;
    }
    if ($n !== (int) $db->query("SELECT COUNT(*) FROM `$t`")->fetchColumn()) $parar("A cópia da tabela $t ficou incompleta. Nada foi apagado.");
}
$grava("\nSET FOREIGN_KEY_CHECKS = 1;\n");
if (!fclose($sai)) $parar('Falhou ao fechar a cópia. Nada foi apagado.');
foreach ($arquivos as $a) {
    $d = "$pasta/uploads/" . dirname($a);
    if ((!is_dir($d) && !mkdir($d, 0700, true)) || !copy(UPLOAD_PATH . "/$a", "$pasta/uploads/$a")) $parar("Não consegui copiar o arquivo $a. Nada foi apagado.");
}

// ── Apagar ──────────────────────────────────────────────────────────────────
try {
    $db->exec('SET FOREIGN_KEY_CHECKS = 0');
    $db->beginTransaction();
    foreach ($limpar as $t) $db->exec("DELETE FROM `$t`");
    $db->exec("DELETE FROM usuarios WHERE id NOT IN ($ids)");
    $db->commit();
    foreach ($limpar as $t) $db->exec("ALTER TABLE `$t` AUTO_INCREMENT = 1");
    $db->exec('SET FOREIGN_KEY_CHECKS = 1');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    $parar('Erro ao apagar: ' . $e->getMessage() . "\nA cópia está em $pasta.");
}
$sobrou = array_filter($arquivos, fn($a) => !@unlink(UPLOAD_PATH . "/$a"));
if ($sobrou) echo count($sobrou) . " arquivos enviados não puderam ser apagados.\n";
echo "Pronto. O sistema está vazio.\nCópia guardada em: $pasta\nEla tem dados de pessoas. Apague essa pasta quando não precisar mais.\n";
