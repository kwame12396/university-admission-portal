<?php

declare(strict_types=1);

/** Escape for HTML. Every value printed in a template goes through this. */
function e(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** App-relative path to a URL path, including the subfolder when there is one. */
function url(string $path): string
{
    return App\Core\Url::$base . '/' . ltrim($path, '/');
}

function show_date(mixed $value, string $format = 'j M Y'): string
{
    $time = is_string($value) ? strtotime($value) : false;

    return $time === false ? 'Not set' : date($format, $time);
}
