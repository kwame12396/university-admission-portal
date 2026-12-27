<?php

declare(strict_types=1);

// The app has no runtime packages, so it runs without Composer. Composer is only needed for the tests.
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require_once __DIR__ . '/Core/helpers.php';
