<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Db;
use App\Core\Schema;

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('Africa/Gaborone');
putenv('APP_ENV=testing');

// Tests wipe their database, so they only ever use one whose name ends in _test.
$name = getenv('TEST_DB_NAME') ?: 'admission_portal_test';
if (!str_ends_with($name, '_test')) {
    fwrite(STDERR, "TEST_DB_NAME must end in _test.\n");
    exit(1);
}

$config = new Config([
    'APP_ENV' => 'testing', 'APP_URL' => 'http://localhost', 'DB_NAME' => $name,
    'DB_HOST' => getenv('TEST_DB_HOST') ?: '127.0.0.1', 'DB_PORT' => getenv('TEST_DB_PORT') ?: '3306',
    'DB_USER' => getenv('TEST_DB_USER') ?: 'root', 'DB_PASS' => getenv('TEST_DB_PASS') ?: '',
    'STORAGE_PATH' => sys_get_temp_dir() . '/admission-test-' . getmypid(),
]);
foreach (['uploads', 'mail'] as $folder) {
    @mkdir($config->get('STORAGE_PATH') . '/' . $folder, 0700, true);
}
Schema::createDatabase($config);
$db = Db::connect($config);
Schema::drop($db);
Schema::load($db, dirname(__DIR__) . '/database/schema.sql');

(new App\Services\Setup($db))->addProgrammes();

$GLOBALS['test_config'] = $config;
$GLOBALS['test_db'] = $db;
