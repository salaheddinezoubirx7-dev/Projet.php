<?php
declare(strict_types=1);

/**
 * Single PDO connection for the request with automatic database initialization.
 */
class Database
{
    private static ?PDO $pdo = null;

    private const CORE_TABLES = [
        'utilisateurs',
        'categories',
        'plats',
        'menus_jour',
        'menu_jour_plats',
        'commandes',
        'commande_details',
        'horaires',
        'fermetures_exceptionnelles',
        'reservations',
        'parametres',
        'avis',
        'messages_contact',
    ];

    private const CORE_VIEWS = [
        'v_commandes_detaillees',
        'v_plats_populaires',
        'v_stats_ventes',
    ];

    public static function getConnection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        if (!extension_loaded('pdo_mysql')) {
            error_log('Database connection failed: pdo_mysql extension is not loaded.');
            self::abortWithMessage(
                'Extension PHP pdo_mysql manquante. Activez extension=pdo_mysql dans php.ini puis redémarrez Apache.'
            );
        }

        $options = self::pdoOptions();
        $hosts = self::candidateHosts();
        $lastException = null;

        foreach ($hosts as $host) {
            try {
                $pdo = self::connectToDatabase($host, $options);
                self::ensureSchemaReady($pdo, $host, $options);
                self::$pdo = $pdo;
                return self::$pdo;
            } catch (PDOException $e) {
                $lastException = $e;
                if (self::isUnknownDatabaseError($e)) {
                    try {
                        $pdo = self::bootstrapDatabase($host, $options);
                        self::$pdo = $pdo;
                        return self::$pdo;
                    } catch (Throwable $initError) {
                        error_log('Database auto-setup failed: ' . $initError->getMessage());
                        if (APP_DEBUG) {
                            throw $initError;
                        }
                        self::abortWithMessage(self::userFriendlyError($initError));
                    }
                }
            }
        }

        if ($lastException !== null) {
            error_log('Database connection failed: ' . $lastException->getMessage());
            if (APP_DEBUG) {
                throw $lastException;
            }
            self::abortWithMessage(self::userFriendlyError($lastException));
        }

        self::abortWithMessage('Service temporairement indisponible. Vérifiez que MySQL est démarré dans XAMPP.');
    }

    private static function pdoOptions(): array
    {
        return [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
        ];
    }

    private static function candidateHosts(): array
    {
        $hosts = [DB_HOST];
        if (strtolower(DB_HOST) === 'localhost') {
            $hosts[] = '127.0.0.1';
        }
        return array_values(array_unique($hosts));
    }

    private static function connectToDatabase(string $host, array $options): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $host,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET time_zone = '+01:00'");
        return $pdo;
    }

    private static function connectToServer(string $host, array $options): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=%s',
            $host,
            DB_PORT,
            DB_CHARSET
        );
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET time_zone = '+01:00'");
        return $pdo;
    }

    private static function isUnknownDatabaseError(PDOException $e): bool
    {
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        return $driverCode === 1049 || str_contains($e->getMessage(), 'Unknown database');
    }

    private static function ensureSchemaReady(PDO $pdo, string $host, array $options): void
    {
        $existing = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $missingTables = array_diff(self::CORE_TABLES, $existing);
        $missingViews = array_diff(self::CORE_VIEWS, $existing);

        if ($missingTables === [] && $missingViews === []) {
            return;
        }

        self::withInitLock(static function () use ($pdo, $host, $options): void {
            $existing = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            $missingTables = array_diff(self::CORE_TABLES, $existing);
            $missingViews = array_diff(self::CORE_VIEWS, $existing);

            if ($missingTables === [] && $missingViews === []) {
                return;
            }

            if ($missingTables !== [] && !in_array('utilisateurs', $existing, true)) {
                self::runImport($pdo, $existing === []);
                return;
            }

            if ($missingViews !== []) {
                self::recreateViews($pdo);
            }
        });
    }

    private static function bootstrapDatabase(string $host, array $options): PDO
    {
        $dbName = self::safeIdentifier(DB_NAME);
        self::withInitLock(static function () use ($host, $options, $dbName): void {
            $serverPdo = self::connectToServer($host, $options);
            $serverPdo->exec(
                sprintf(
                    'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                    $dbName
                )
            );
            $serverPdo->exec(sprintf('USE `%s`', $dbName));
            $existing = $serverPdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('utilisateurs', $existing, true)) {
                self::runImport($serverPdo, $existing === []);
            }
        });

        return self::connectToDatabase($host, $options);
    }

    private static function withInitLock(callable $callback): void
    {
        $lockPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'mundiafood_db_init_' . md5(DB_HOST . ':' . DB_PORT . ':' . DB_NAME) . '.lock';
        $handle = @fopen($lockPath, 'c+');
        if ($handle === false) {
            $callback();
            return;
        }
        try {
            flock($handle, LOCK_EX);
            $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private static function runImport(PDO $pdo, bool $freshDatabase): void
    {
        $sqlPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'mundiafood.sql';
        if (!is_file($sqlPath)) {
            throw new RuntimeException('Fichier SQL introuvable : database/mundiafood.sql');
        }
        $sql = file_get_contents($sqlPath);
        if ($sql === false) {
            throw new RuntimeException('Impossible de lire database/mundiafood.sql');
        }

        $statements = self::splitSqlStatements($sql);
        foreach ($statements as $statement) {
            if (preg_match('/^(DROP\s+DATABASE|CREATE\s+DATABASE|USE)\b/i', $statement) === 1) {
                continue;
            }
            if (!$freshDatabase) {
                if (preg_match('/^CREATE\s+TABLE\s+/i', $statement) === 1) {
                    $statement = preg_replace('/^CREATE\s+TABLE\s+(?!IF\s+NOT\s+EXISTS\b)/i', 'CREATE TABLE IF NOT EXISTS ', $statement) ?? $statement;
                } elseif (preg_match('/^INSERT\s+INTO\s+/i', $statement) === 1) {
                    $statement = preg_replace('/^INSERT\s+INTO\s+/i', 'INSERT IGNORE INTO ', $statement) ?? $statement;
                }
            }
            $pdo->exec($statement);
        }
    }

    private static function recreateViews(PDO $pdo): void
    {
        $sqlPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'mundiafood.sql';
        if (!is_file($sqlPath)) {
            return;
        }
        $sql = file_get_contents($sqlPath);
        if ($sql === false) {
            return;
        }
        foreach (self::splitSqlStatements($sql) as $statement) {
            if (preg_match('/^CREATE\s+(?:OR\s+REPLACE\s+)?VIEW\b/i', $statement) === 1) {
                $pdo->exec($statement);
            }
        }
    }

    private static function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $len = strlen($sql);
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                    $buffer .= $ch;
                }
                continue;
            }

            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }

            if (!$inSingle && !$inDouble && !$inBacktick) {
                if ($ch === '-' && $next === '-' && ($i + 2 >= $len || $sql[$i + 2] === ' ' || $sql[$i + 2] === "\t" || $sql[$i + 2] === "\r" || $sql[$i + 2] === "\n")) {
                    $inLineComment = true;
                    $i++;
                    continue;
                }
                if ($ch === '#') {
                    $inLineComment = true;
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $inBlockComment = true;
                    $i++;
                    continue;
                }
            }

            if ($ch === "'" && !$inDouble && !$inBacktick) {
                if ($inSingle) {
                    if ($next === "'") {
                        $buffer .= "''";
                        $i++;
                        continue;
                    }
                    if (!self::isEscapedByBackslash($sql, $i)) {
                        $inSingle = false;
                    }
                } else {
                    $inSingle = true;
                }
                $buffer .= $ch;
                continue;
            }

            if ($ch === '"' && !$inSingle && !$inBacktick) {
                if ($inDouble && !self::isEscapedByBackslash($sql, $i)) {
                    $inDouble = false;
                } elseif (!$inDouble) {
                    $inDouble = true;
                }
                $buffer .= $ch;
                continue;
            }

            if ($ch === '`' && !$inSingle && !$inDouble) {
                $inBacktick = !$inBacktick;
                $buffer .= $ch;
                continue;
            }

            if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
                continue;
            }

            $buffer .= $ch;
        }

        $trimmed = trim($buffer);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }

    private static function isEscapedByBackslash(string $sql, int $index): bool
    {
        $backslashes = 0;
        for ($j = $index - 1; $j >= 0 && $sql[$j] === '\\'; $j--) {
            $backslashes++;
        }
        return ($backslashes % 2) === 1;
    }

    private static function safeIdentifier(string $name): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9_]/', '', $name) ?? '';
        return $clean !== '' ? $clean : 'mundiafood';
    }

    private static function userFriendlyError(Throwable $e): string
    {
        if ($e instanceof PDOException) {
            $code = (int) ($e->errorInfo[1] ?? 0);
            if ($code === 1045) {
                return 'Accès MySQL refusé. Vérifiez DB_USER et DB_PASS dans includes/config.php.';
            }
            if ($code === 2002 || $code === 2003) {
                return 'Impossible de joindre le serveur MySQL. Démarrez MySQL dans le panneau de contrôle XAMPP.';
            }
        }
        return 'Connexion à la base de données impossible. Vérifiez que MySQL est démarré dans XAMPP.';
    }

    private static function abortWithMessage(string $message): never
    {
        if (!headers_sent()) {
            http_response_code(500);
        }
        if (PHP_SAPI === 'cli') {
            exit($message . PHP_EOL);
        }
        $safe = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        exit(
            '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Connexion base de données</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#fbf6ef;color:#2c2416;display:grid;place-items:center;min-height:100vh;margin:0;padding:1.5rem}'
            . '.box{max-width:34rem;background:#fffdf8;border:1px solid #e6d9c8;border-radius:1rem;padding:1.75rem;box-shadow:0 10px 30px rgba(44,36,22,.08)}'
            . 'h1{margin:0 0 .75rem;font-size:1.35rem;color:#9f2d2d}p{margin:0;line-height:1.5}</style></head>'
            . '<body><div class="box"><h1>Base de données indisponible</h1><p>' . $safe . '</p></div></body></html>'
        );
    }
}

function db(): PDO
{
    return Database::getConnection();
}
