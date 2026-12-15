<?php
declare(strict_types=1);
namespace Pazardayiz\Infrastructure;
use PDO;
use RuntimeException;

final class Database
{
    public static function connect(): PDO
    {
        $host = getenv('PZ_DB_HOST');
        $name = getenv('PZ_DB_NAME');
        $user = getenv('PZ_DB_USER');
        $password = getenv('PZ_DB_PASSWORD');
        $port = getenv('PZ_DB_PORT') ?: '3306';
        if (!$host || !preg_match('/\A[a-zA-Z0-9.-]+\z/D', $host) || !$name || !preg_match('/\A[a-z][a-z0-9_]{0,62}\z/D', $name) || !$user || $password === false || $password === '' || !ctype_digit($port) || (int)$port < 1 || (int)$port > 65535) {
            throw new RuntimeException('Database configuration invalid');
        }
        $db = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db->exec("SET time_zone = '+00:00'");
        $db->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
        return $db;
    }
}
