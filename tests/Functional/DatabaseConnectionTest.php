<?php

namespace App\Tests\Functional;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DatabaseConnectionTest extends KernelTestCase
{
    public function testTestsUseTheDedicatedTestDatabase(): void
    {
        $connection = self::getContainer()->get(Connection::class);

        self::assertSame('securehire_test', $connection->fetchOne('SELECT DATABASE()'));
    }
}
