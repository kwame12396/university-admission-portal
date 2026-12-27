<?php

declare(strict_types=1);

/*
 * php bin/install.php                     create the database, tables and programme list
 * php bin/install.php --admin=you@x.com   also create an administrator (asks for their name)
 * php bin/install.php --demo              also add invented applicants (local only)
 * php bin/install.php --reset --demo      wipe the tables first (local only)
 */

use App\App;
use App\Core\Config;
use App\Core\Db;
use App\Core\PasswordPolicy;
use App\Core\Schema;
use App\Core\Session;
use App\Domain\User;
use App\Services\Setup;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require $root . '/src/autoload.php';
date_default_timezone_set('Africa/Gaborone');

$options = getopt('', ['demo', 'reset', 'admin:', 'name:']) ?: [];
// getopt returns a list when an option is given twice; only plain text is used.
$text = static fn (string $key): string => is_string($options[$key] ?? null) ? $options[$key] : '';
$config = Config::load($root . '/.env');
$fail = static function (string $message): never {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

if ((isset($options['demo']) || isset($options['reset'])) && $config->isProduction()) {
    $fail('--demo and --reset only work when APP_ENV=local.');
}

try {
    Schema::createDatabase($config);
    $db = Db::connect($config);
    $setup = new Setup($db);
    if (isset($options['reset'])) {
        Schema::drop($db);
    }
    if (Schema::tables($db) === []) {
        Schema::load($db, $root . '/database/schema.sql');
        $setup->addProgrammes();
        echo 'Tables and programmes created.' . PHP_EOL;
    } else {
        echo 'Tables already exist, so they were left as they are.' . PHP_EOL;
    }

    if (isset($options['demo'])) {
        if ($db->int('SELECT COUNT(*) FROM users') > 0) {
            $fail('Demo data needs an empty database. Add --reset to wipe this one.');
        }
        $password = getenv('DEMO_PASSWORD') ?: 'demo-' . bin2hex(random_bytes(5));
        $uploads = $config->get('STORAGE_PATH', $root . '/storage') . '/uploads';
        $setup->addDemo($password, static function (string $name, string $words) use ($uploads): array {
            $stored = bin2hex(random_bytes(20)) . '.pdf';
            $stream = "BT /F1 18 Tf 72 720 Td ({$words}) Tj ET";
            file_put_contents("{$uploads}/{$stored}", "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
                . "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n"
                . '4 0 obj<</Length ' . strlen($stream) . ">>stream\n{$stream}\nendstream endobj\n5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF");

            return ['stored_name' => $stored, 'original_name' => $name, 'mime' => 'application/pdf'];
        });
        echo 'Demo data added. Sign in as admin@, applicant@ or draft@example.com' . PHP_EOL;
        echo "Password for all of them: {$password}" . PHP_EOL;
    }

    if (isset($options['admin'])) {
        $email = mb_strtolower($text('admin'));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $fail('That is not a valid email address.');
        }
        $name = $text('name') ?: (string) readline('Full name: ');
        // The account starts with a password nobody knows. The link below sets the real one.
        $id = $db->insert('users', [
            'email' => $email, 'password_hash' => PasswordPolicy::hash(bin2hex(random_bytes(20))), 'role' => User::ADMIN, 'status' => 'active', 'full_name' => $name === '' ? 'Administrator' : $name,
        ]);
        $store = [];
        $app = new App($config, $db, new Session($store), $root);
        echo 'Open this link within an hour to choose a password:' . PHP_EOL . $app->auth->issueLink($id, 60) . PHP_EOL;
    }
} catch (PDOException $e) {
    $fail(Db::isDuplicate($e) ? 'That email already has an account.' : 'Database problem: ' . $e->getMessage());
} catch (RuntimeException $e) {
    $fail($e->getMessage());
}
