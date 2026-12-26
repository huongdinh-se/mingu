<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $instance = null;

    private static array $config = [];

    public static function configure(array $dbConfig): void
    {
        self::$config = $dbConfig;
        self::$instance = null;
    }



    public static function connection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $host = (string) (self::$config['host'] ?? '127.0.0.1');
        $port = (int) (self::$config['port'] ?? 3307);
        $name = (string) (self::$config['name'] ?? '');
        $user = (string) (self::$config['user'] ?? '');
        $pass = (string) (self::$config['pass'] ?? '');
        $charset = (string) (self::$config['charset'] ?? 'utf8mb4');

        if ($name === '' || $user === '') {
            throw new RuntimeException('Cấu hình cơ sở dữ liệu chưa đầy đủ (thiếu DB_NAME hoặc DB_USER trong .env).');
        }

        if ($port > 0) {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);
        } else {
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $host, $name, $charset);
        }

        self::$instance = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ]);

        return self::$instance;
    }



    public static function disconnect(): void
    {
        self::$instance = null;
    }
}
