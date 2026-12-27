<?php

declare(strict_types=1);

use App\App;
use App\Core\Config;
use App\Core\Db;
use App\Core\Request;
use App\Core\Session;

// PHP's built-in server: let it serve real files such as the stylesheet.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$root = dirname(__DIR__);
require $root . '/src/autoload.php';

date_default_timezone_set('Africa/Gaborone');
ini_set('display_errors', '0');
header_remove('X-Powered-By');

try {
    $config = Config::load($root . '/.env');
    $session = Session::start('admission_session', $config->basePath(), str_starts_with($config->get('APP_URL'), 'https://'));
    $app = new App($config, Db::connect($config), $session, $root);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('The system is not available. If you are setting it up, check the .env file and run: php bin/install.php');
}

$app->handle(Request::fromGlobals($config->basePath()))->send();
