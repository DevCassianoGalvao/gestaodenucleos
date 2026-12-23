<?php

// Fuso oficial do sistema. Fica aqui (arquivo versionado, carregado pelo site,
// pelos crons e pelos scripts) porque config.php não vai para o repositório.
date_default_timezone_set('America/Sao_Paulo');

class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                // NOW()/CURDATE() no mesmo fuso do PHP. Usa o deslocamento (-03:00)
                // porque o nome do fuso exige tabelas que a hospedagem pode não ter.
                self::$instance->exec("SET time_zone = '" . date('P') . "'");
            } catch (PDOException $e) {
                error_log('[DB] Conexão falhou: ' . $e->getMessage());
                http_response_code(500);
                require_once ROOT_PATH . '/app/views/errors/500.php';
                exit;
            }
        }

        return self::$instance;
    }
}
