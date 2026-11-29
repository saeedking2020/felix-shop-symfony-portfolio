<?php

namespace App\Tests\Unit;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use DoctrineMigrations\Version20261020112915;
use DoctrineMigrations\Version20261121000000;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

require_once __DIR__.'/../../migrations/Version20261020112915.php';
require_once __DIR__.'/../../migrations/Version20261121000000.php';

final class MigrationTest extends TestCase
{
    public function testInitialMigrationPlansCreationAndRemovalOfTheShopTables(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $up = new Version20261020112915($connection, new NullLogger());
        $down = new Version20261020112915($connection, new NullLogger());
        self::assertSame('', $up->getDescription());
        $up->up(new Schema());
        $down->down(new Schema());
        foreach (['cart_history', 'category', '`order`', 'product', 'user', 'messenger_messages'] as $table) {
            self::assertStringContainsString("CREATE TABLE $table (", implode("\n", $up->getSql()));
            self::assertStringContainsString("DROP TABLE $table", implode("\n", $down->getSql()));
        }
    }

    public function testOrderDateMigrationPlansANullableColumnForExistingOrders(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $up = new Version20261121000000($connection, new NullLogger());
        $down = new Version20261121000000($connection, new NullLogger());
        self::assertStringContainsString('order date', $up->getDescription());
        $up->up(new Schema());
        $down->down(new Schema());
        self::assertSame('ALTER TABLE `order` ADD order_date DATETIME DEFAULT NULL', (string) $up->getSql()[0]);
        self::assertSame('ALTER TABLE `order` DROP order_date', (string) $down->getSql()[0]);
    }
}
