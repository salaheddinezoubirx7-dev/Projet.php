<?php

declare(strict_types=1);


/**

 * Database credentials and environment.

 * XAMPP defaults: root with an empty password on port 3306.

 * BASE_URL is the path after the host, without a trailing slash.

 */

const DB_HOST = 'localhost';

const DB_PORT = '3306';

const DB_NAME = 'mundiafood';

const DB_USER = 'root';

const DB_PASS = '';

const DB_CHARSET = 'utf8mb4';

 

const BASE_URL = '/mundiafood';

const APP_ENV = 'production';

const APP_DEBUG = false;

 

date_default_timezone_set('Africa/Casablanca');

 

if (APP_DEBUG) {

    ini_set('display_errors', '1');

    error_reporting(E_ALL);

} else {

    ini_set('display_errors', '0');

    error_reporting(E_ALL);

    ini_set('log_errors', '1');

}

 

set_exception_handler(static function (Throwable $e): void {

    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    if (!headers_sent()) {

        http_response_code(500);

    }

    if (APP_DEBUG) {

        echo '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';

        return;

    }

    echo 'Une erreur est survenue. Veuillez réessayer plus tard.';

});

 

require_once __DIR__ . '/variables.php';

require_once __DIR__ . '/db.php';

require_once __DIR__ . '/functions.php';

require_once __DIR__ . '/requetes.php';

require_once __DIR__ . '/auth.php';