<?php
declare(strict_types=1);

/**
 * Single PDO connection for the request.
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        try {
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::$pdo->exec("SET time_zone = '+01:00'");
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            if (APP_DEBUG) {
                throw $e;
            }
            if (!headers_sent()) {
                http_response_code(500);
            }
            exit('Service temporairement indisponible. Vérifiez que MySQL est démarré et que la base mundiafood a été importée.');
        }

        return self::$pdo;
    }
}

function db(): PDO
{
    return Database::getConnection();
}
