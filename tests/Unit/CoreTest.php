<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Core\HttpException;
use App\Core\PasswordPolicy;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\Uploads;
use App\Core\UserError;
use App\Core\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CoreTest extends TestCase
{
    /** @return iterable<array{string, bool}> */
    public static function passwords(): iterable
    {
        yield ['short', false];
        yield ['Password123!', false];
        yield ['aaaaaaaaaaaa', false];
        yield [str_repeat('long phrase ', 7), false];
        yield ['quiet river stone', true];
    }

    #[DataProvider('passwords')]
    public function testPasswordPolicy(string $password, bool $accepted): void
    {
        self::assertSame($accepted, PasswordPolicy::check($password) === null);
    }

    public function testCsvCellsCannotRunAsFormulas(): void
    {
        $csv = Response::csv('x.csv', ['Name', 'Score'], [['=HYPERLINK("http://evil")', -5], ['@cmd', 12]])->body;

        self::assertStringContainsString("'=HYPERLINK", $csv);
        self::assertStringContainsString("'@cmd", $csv);
        self::assertStringContainsString(',-5', $csv);
    }

    public function testDownloadNamesCannotBreakTheHeader(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'dl');
        $header = Response::download($file, "a\"\r\nSet-Cookie: x.pdf", 'application/pdf')->headers['Content-Disposition'];

        self::assertStringNotContainsString("\r", $header);
        self::assertStringNotContainsString("\n", $header);
    }

    public function testUploadsCheckContentNotTheName(): void
    {
        $directory = sys_get_temp_dir() . '/uploads-' . bin2hex(random_bytes(4));
        mkdir($directory);
        $uploads = new Uploads($directory, ['application/pdf' => 'pdf'], 1024 * 1024);
        $file = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($file, '<?php echo 1;');

        $this->expectException(UserError::class);
        $uploads->store(['name' => 'report.pdf', 'tmp_name' => $file, 'size' => 13, 'error' => UPLOAD_ERR_OK]);
    }

    public function testUploadPathsStayInsideTheFolder(): void
    {
        $this->expectException(HttpException::class);
        (new Uploads(__DIR__, [], 1))->path('../bootstrap.php');
    }

    public function testRouterSeparatesUnknownPagesFromWrongMethods(): void
    {
        $router = new Router();
        $router->add('POST', '/things/{id}', [self::class, 'x'], null);
        self::assertSame([12], $router->match('POST', '/things/12')['params']);

        foreach ([['GET', '/things/12', 405], ['GET', '/nothing', 404], ['POST', '/things/abc', 404]] as [$method, $path, $status]) {
            try {
                $router->match($method, $path);
                self::fail('Expected an error');
            } catch (HttpException $e) {
                self::assertSame($status, $e->status);
            }
        }
    }

    public function testArraysInFormFieldsAreTreatedAsMissing(): void
    {
        $request = new Request('POST', '/', [], ['email' => ['a' => 'b']]);
        $validator = new Validator($request);
        $validator->email();

        self::assertSame('', $request->text('email'));
        self::assertArrayHasKey('email', $validator->errors);
    }

    public function testImpossibleDatesAreRefused(): void
    {
        $validator = new Validator(new Request('POST', '/', [], ['day' => '2027-02-30']));
        $validator->date('day', 'a day');

        self::assertFalse($validator->ok());
    }

    public function testIdleSessionsEnd(): void
    {
        $data = ['user_id' => 5, '_seen' => time() - 7200];
        self::assertNull((new Session($data))->get('user_id'));
    }

    public function testUnknownEnvironmentsCountAsProduction(): void
    {
        self::assertTrue((new Config([]))->isProduction());
        self::assertTrue((new Config(['APP_ENV' => 'staging']))->isProduction());
        self::assertFalse((new Config(['APP_ENV' => 'local']))->isProduction());
        self::assertSame('/iams', (new Config(['APP_URL' => 'http://localhost/iams/']))->basePath());
    }
}
