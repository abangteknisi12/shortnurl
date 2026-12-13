<?php

declare(strict_types=1);

namespace Tests;

use App\Database;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(Database::class)]
final class DatabaseTest extends TestCase
{
    public function testDsnTargetsMysqlWithUtf8mb4Charset(): void
    {
        $dsn = Database::dsn([
            'host' => 'db.internal',
            'port' => 3307,
            'database' => 'shortnurl',
            'username' => 'shortnurl',
            'password' => 'secret',
        ]);

        self::assertSame(
            'mysql:host=db.internal;port=3307;dbname=shortnurl;charset=utf8mb4',
            $dsn,
        );
    }

    public function testDsnCastsPortToInteger(): void
    {
        /** @phpstan-ignore-next-line intentionally passing a numeric string */
        $dsn = Database::dsn([
            'host' => '127.0.0.1',
            'port' => '3306',
            'database' => 'shortnurl',
            'username' => 'shortnurl',
            'password' => '',
        ]);

        self::assertStringContainsString(';port=3306;', $dsn);
    }

    public function testConnectWrapsPdoExceptionInRuntimeException(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Database connection failed:');

        Database::connect([
            'host' => '127.0.0.1',
            'port' => 1,
            'database' => 'shortnurl',
            'username' => 'shortnurl',
            'password' => 'invalid',
        ]);
    }
}
