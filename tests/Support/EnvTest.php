<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Env;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(Env::class)]
final class EnvTest extends TestCase
{
    private ?string $envFile = null;

    protected function tearDown(): void
    {
        if ($this->envFile !== null && is_file($this->envFile)) {
            unlink($this->envFile);
        }

        $this->envFile = null;
    }

    public function testParsesValuesCommentsQuotesAndEqualsSigns(): void
    {
        $this->loadEnv(<<<'ENV'
        # A comment is ignored
        APP_NAME="ShortnURL Test"
        APP_ENV='testing'
        EMPTY=
        NUMBER=42
        MISMATCHED="value'
        CONNECTION=mysql:host=localhost;dbname=shortnurl

        MALFORMED_LINE_WITHOUT_EQUALS
        ENV);

        self::assertSame('ShortnURL Test', Env::get('APP_NAME'));
        self::assertSame('testing', Env::get('APP_ENV'));
        self::assertSame('', Env::get('EMPTY'));
        self::assertSame('42', Env::get('NUMBER'));
        self::assertSame('"value\'', Env::get('MISMATCHED'));
        self::assertSame('mysql:host=localhost;dbname=shortnurl', Env::get('CONNECTION'));
        self::assertNull(Env::get('MALFORMED_LINE_WITHOUT_EQUALS'));
    }

    public function testGetReturnsDefaultForMissingKey(): void
    {
        $this->loadEnv("PRESENT=yes\n");

        self::assertSame('yes', Env::get('PRESENT'));
        self::assertSame('fallback', Env::get('MISSING', 'fallback'));
        self::assertNull(Env::get('MISSING'));
    }

    public function testBoolParsesBooleanLikeValues(): void
    {
        $this->loadEnv(<<<'ENV'
        FLAG_TRUE=true
        FLAG_ONE=1
        FLAG_YES=yes
        FLAG_ON=on
        FLAG_FALSE=false
        FLAG_ZERO=0
        FLAG_NO=no
        FLAG_OFF=off
        FLAG_UNKNOWN=maybe
        ENV);

        self::assertTrue(Env::bool('FLAG_TRUE'));
        self::assertTrue(Env::bool('FLAG_ONE'));
        self::assertTrue(Env::bool('FLAG_YES'));
        self::assertTrue(Env::bool('FLAG_ON'));
        self::assertFalse(Env::bool('FLAG_FALSE', true));
        self::assertFalse(Env::bool('FLAG_ZERO', true));
        self::assertFalse(Env::bool('FLAG_NO', true));
        self::assertFalse(Env::bool('FLAG_OFF', true));
        self::assertFalse(Env::bool('FLAG_UNKNOWN', true));
    }

    public function testBoolUsesDefaultForMissingKey(): void
    {
        $this->loadEnv("SOMETHING=value\n");

        self::assertTrue(Env::bool('MISSING_FLAG', true));
        self::assertFalse(Env::bool('MISSING_FLAG', false));
    }

    public function testLaterLoadOverridesPreviousValues(): void
    {
        $this->loadEnv("OVERRIDE_ME=first\n");
        self::assertSame('first', Env::get('OVERRIDE_ME'));

        $this->loadEnv("OVERRIDE_ME=second\n");
        self::assertSame('second', Env::get('OVERRIDE_ME'));
    }

    public function testLoadThrowsWhenFileDoesNotExist(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Environment file not found:');

        Env::load('/nonexistent/shortnurl.env');
    }

    #[RunInSeparateProcess]
    public function testGetThrowsBeforeEnvironmentIsLoaded(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Environment has not been loaded yet.');

        Env::get('APP_NAME');
    }

    private function loadEnv(string $contents): void
    {
        $path = tempnam(sys_get_temp_dir(), 'shortnurl_env_');
        self::assertNotFalse($path, 'Unable to create temporary env file.');
        self::assertNotFalse(file_put_contents($path, $contents));

        $this->envFile = $path;

        Env::load($path);
    }
}
