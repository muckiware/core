<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Tests\Unit\System\SalesChannel;

use Doctrine\DBAL\Connection;
use Muckiware\Core\System\SalesChannel\UnusedSalesChannelMethodRemover;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(UnusedSalesChannelMethodRemover::class)]
final class UnusedSalesChannelMethodRemoverTest extends TestCase
{
    public function testRemovesUnusedPaymentMethodsAfterDetachingCustomers(): void
    {
        $statements = [];
        $connection = $this->recordingConnection($statements, 3);

        static::assertSame(3, new UnusedSalesChannelMethodRemover($connection)->removePaymentMethods());
        static::assertCount(2, $statements);
        static::assertStringContainsString('UPDATE `customer` SET `last_payment_method_id` = NULL', $statements[0]);
        static::assertStringContainsString('DELETE FROM `payment_method`', $statements[1]);

        foreach ($statements as $sql) {
            static::assertStringContainsString('`sales_channel`.`payment_method_id`', $sql);
            static::assertStringContainsString('`order_transaction`.`payment_method_id`', $sql);
            static::assertStringContainsString('`payment_method`.`plugin_id` IS NULL', $sql);
        }
    }

    public function testRemovesUnusedShippingMethods(): void
    {
        $statements = [];
        $connection = $this->recordingConnection($statements, 1);

        static::assertSame(1, new UnusedSalesChannelMethodRemover($connection)->removeShippingMethods());
        static::assertCount(1, $statements);
        static::assertStringContainsString('DELETE FROM `shipping_method`', $statements[0]);
        static::assertStringContainsString('`sales_channel`.`shipping_method_id`', $statements[0]);
        static::assertStringContainsString('`order_delivery`.`shipping_method_id`', $statements[0]);
    }

    /**
     * @param list<string> $statements
     */
    private function recordingConnection(array &$statements, int $result): Connection
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('executeStatement')
            ->willReturnCallback(static function (string $sql) use (&$statements, $result): int {
                $statements[] = $sql;

                return $result;
            });

        return $connection;
    }
}
