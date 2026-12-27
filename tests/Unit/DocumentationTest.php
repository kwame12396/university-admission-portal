<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Router;
use App\Domain\User;
use App\Routes;
use PHPUnit\Framework\TestCase;

/** Compares the pages in docs with the code, so that a change to one without the other is noticed. */
final class DocumentationTest extends TestCase
{
    public function testEveryRouteIsDescribedWithTheRightRoles(): void
    {
        $inCode = [];
        /** @var list<array{method: string, regex: string, roles: list<string>|null}> $routes */
        $routes = (new \ReflectionProperty(Router::class, 'routes'))->getValue(Routes::build());
        foreach ($routes as $route) {
            $path = preg_replace('/\(\?P<([a-z]+)>.*?\)/', '{$1}', trim($route['regex'], '#^$D'));
            $who = match ($route['roles']) {
                null => 'Anyone',
                [] => 'Signed in',
                default => implode(', ', array_map(static fn (string $role): string => [User::APPLICANT => 'Applicant', User::ADMIN => 'Administrator'][$role], $route['roles'])),
            };
            $inCode[] = "{$route['method']} {$path}: {$who}";
        }
        preg_match_all('/^\| (GET|POST) \| `([^`]+)` \| ([^|]+) \|/m', self::read('docs/ROUTES.md'), $rows, PREG_SET_ORDER);
        $inDocs = array_map(static fn (array $row): string => "{$row[1]} {$row[2]}: {$row[3]}", $rows);

        self::assertEqualsCanonicalizing($inCode, $inDocs);
    }

    public function testEveryTableAndColumnIsDescribed(): void
    {
        $inCode = [];
        preg_match_all('/CREATE TABLE (\w+) \((.*?)\n\) ENGINE/s', self::read('database/schema.sql'), $tables, PREG_SET_ORDER);
        foreach ($tables as [, $table, $body]) {
            preg_match_all('/^    ([a-z_]+) ([A-Z]+)/m', $body, $columns, PREG_SET_ORDER);
            foreach ($columns as [, $column, $type]) {
                $inCode[] = "{$table}.{$column} {$type}";
            }
        }

        $inDocs = [];
        foreach (array_slice(explode("\n### `", self::read('docs/DATABASE.md')), 1) as $section) {
            $table = strstr($section, '`', true);
            preg_match_all('/^\| `([a-z_]+)` \| ([A-Z]+)/m', $section, $columns, PREG_SET_ORDER);
            foreach ($columns as [, $column, $type]) {
                $inDocs[] = "{$table}.{$column} {$type}";
            }
        }

        self::assertNotEmpty($inCode);
        self::assertEqualsCanonicalizing($inCode, $inDocs);
    }

    public function testEverySettingIsDescribed(): void
    {
        preg_match_all('/^([A-Z_]+)=/m', self::read('.env.example'), $example);
        $settings = $example[1];
        foreach ([...self::files('src/*.php'), ...self::files('src/*/*.php'), 'bin/install.php'] as $file) {
            preg_match_all("/onfig->(?:get|int|require)\('([A-Z_]+)'/", self::read($file), $used);
            $settings = [...$settings, ...$used[1]];
        }

        self::assertContains('STORAGE_PATH', $settings);
        foreach (array_unique($settings) as $setting) {
            self::assertStringContainsString("| `{$setting}` |", self::read('docs/SETUP.md'), "{$setting} is missing from docs/SETUP.md.");
        }
    }

    public function testLinksPicturesAndNamedTestsExist(): void
    {
        $tests = implode('', array_map(self::read(...), self::files('tests/*/*.php')));
        foreach ([...self::files('*.md'), ...self::files('docs/*.md')] as $file) {
            $text = self::read($file);
            preg_match_all('/\]\((?!https?:)([^)#\s]*)(?:#([^)\s]+))?\)/', $text, $links, PREG_SET_ORDER);
            foreach ($links as $link) {
                $target = $link[1] === '' ? $file : dirname($file) . '/' . $link[1];
                self::assertFileExists(self::root() . '/' . $target, "Broken link in {$file}.");
                if (isset($link[2])) {
                    self::assertContains($link[2], self::anchors(self::read($target)), "Broken link in {$file}: {$link[0]}");
                }
            }
            preg_match_all('/`(test[A-Z]\w+)`/', $text, $named);
            foreach ($named[1] as $name) {
                self::assertStringContainsString("function {$name}(", $tests, "{$file} names a test that does not exist.");
            }
        }
    }

    /** @return list<string> the way GitHub makes them */
    private static function anchors(string $markdown): array
    {
        preg_match_all('/^#+ (.+)$/m', $markdown, $headings);

        return array_map(static fn (string $heading): string => str_replace(' ', '-', (string) preg_replace('/[^\w -]/u', '', mb_strtolower(trim($heading)))), $headings[1]);
    }

    /** @return list<string> */
    private static function files(string $pattern): array
    {
        return array_map(static fn (string $path): string => substr($path, strlen(self::root()) + 1), glob(self::root() . '/' . $pattern) ?: []);
    }

    private static function read(string $file): string
    {
        return str_replace("\r\n", "\n", (string) file_get_contents(self::root() . '/' . $file));
    }

    private static function root(): string
    {
        return dirname(__DIR__, 2);
    }
}
