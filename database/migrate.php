<?php
/**
 * Migração completa — executa schema.sql e seed.php
 *
 * CLI:  php database/migrate.php [--seed]
 * Flags:
 *   --seed   Também popula dados de teste após criar as tabelas
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/config/config.php';
require_once ROOT_PATH . '/app/models/Database.php';

$runSeed = in_array('--seed', $argv ?? [], true);

echo "=== Migração — Gestão de Núcleos ===\n\n";

$db  = Database::getInstance();
$sql = file_get_contents(__DIR__ . '/schema.sql');

if ($sql === false) {
    echo "ERRO: schema.sql não encontrado.\n";
    exit(1);
}

if ($db->query("SHOW TABLES LIKE 'usuarios'")->fetch()) {
    echo "Este banco já está instalado. Para atualizar a estrutura, execute:\n";
    echo "  php database/aplicar_migrations.php\n";
    exit(1);
}

/**
 * Separa os comandos em cada ";", ignorando os que estão dentro de textos,
 * nomes entre crases e comentários.
 */
function comandosSql(string $sql): array
{
    preg_match_all(
        "/(?:'(?:[^'\\\\]|\\\\.|'')*'|`[^`]*`|--[^\\n]*|\\/\\*.*?\\*\\/|[^;])+/s",
        $sql,
        $m
    );
    return array_filter($m[0], fn($c) => trim(preg_replace('/--[^\n]*|\/\*.*?\*\//s', '', $c)) !== '');
}

$db->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (comandosSql($sql) as $stmt) {
    try {
        $db->exec($stmt);
    } catch (PDOException $e) {
        echo "ERRO no statement:\n$stmt\n\nMensagem: " . $e->getMessage() . "\n";
        exit(1);
    }
}
$db->exec('SET FOREIGN_KEY_CHECKS = 1');

echo "  ✓ Schema aplicado com sucesso.\n";

// Completa com o que só a migração cria (ex: catálogo de permissões).
require __DIR__ . '/aplicar_migrations.php';

if ($runSeed) {
    echo "\nExecutando seed...\n";
    require __DIR__ . '/seed.php';
} else {
    echo "\nDica: execute  php database/migrate.php --seed  para popular dados de teste.\n";
}

echo "\nMigração concluída.\n";
