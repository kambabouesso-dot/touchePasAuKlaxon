<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Core\Database;
use PDO;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

/** Vérifie le contrat Singleton de la connexion à la base de données. */
final class DatabaseTest extends TestCase
{
    public function testConstructorIsPrivate(): void
    {
        $constructor = (new ReflectionClass(Database::class))->getConstructor();

        self::assertNotNull($constructor);
        self::assertTrue($constructor->isPrivate());
    }

    public function testConnectReturnsTheCachedPdoInstance(): void
    {
        $connectionProperty = new ReflectionProperty(Database::class, 'connection');
        $connection = $this->createMock(PDO::class);
        $connectionProperty->setValue(null, $connection);

        try {
            self::assertSame($connection, Database::connect());
        } finally {
            $connectionProperty->setValue(null, null);
        }
    }
}
