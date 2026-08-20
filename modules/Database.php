<?php
if (!defined('ABSPATH')) { exit; }

class Database {
    public static function connect(): PDO {
        $host    = self::getDefined('DB_HOST');
        $name    = self::getDefined('DB_NAME');
        $user    = self::getDefined('DB_USER');
        $pass    = defined('DB_PASSWORD') ? DB_PASSWORD : '';
        $charset = defined('DB_CHARSET')  ? DB_CHARSET  : 'utf8mb4';

        $dsn = self::buildDsn($host, $name, $charset);

        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    private static function getDefined(string $const): string {
        if (!defined($const)) {
            throw new RuntimeException("定数 {$const} が定義されていません。wp-config.php の読み込みを確認してください。");
        }
        return constant($const);
    }

    private static function buildDsn(string $dbHost, string $dbName, string $charset): string {
        if (strpos($dbHost, ':') !== false) {
            [$h, $suffix] = explode(':', $dbHost, 2);
            if (ctype_digit($suffix)) {
                return "mysql:host={$h};port={$suffix};dbname={$dbName};charset={$charset}";
            }
            return "mysql:unix_socket={$suffix};dbname={$dbName};charset={$charset}";
        }
        return "mysql:host={$dbHost};dbname={$dbName};charset={$charset}";
    }
}
