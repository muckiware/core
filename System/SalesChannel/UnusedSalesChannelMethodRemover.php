<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\System\SalesChannel;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Log\Package;

/**
 * Removes the payment and shipping methods of the shop context that are not needed, independent of the
 * IDs of an installation. Kept are methods that
 * - a sales channel uses as default (sales_channel.payment_method_id / shipping_method_id are required),
 * - are used by orders (order_transaction / order_delivery reference them, not nullable),
 * - belong to a plugin (payment methods only; the plugin manages them during its lifecycle).
 *
 * Sales channel assignments, translations, prices, tags and app links are removed via cascade; the last
 * used payment method of customers is set to NULL. It can run repeatedly.
 *
 * Meant for migrations.
 */
#[Package('framework')]
final readonly class UnusedSalesChannelMethodRemover
{
    private const UNUSED_PAYMENT_METHOD = '`payment_method`.`plugin_id` IS NULL
        AND NOT EXISTS (SELECT 1 FROM `sales_channel` WHERE `sales_channel`.`payment_method_id` = `payment_method`.`id`)
        AND NOT EXISTS (SELECT 1 FROM `order_transaction` WHERE `order_transaction`.`payment_method_id` = `payment_method`.`id`)';

    private const UNUSED_SHIPPING_METHOD = 'NOT EXISTS (SELECT 1 FROM `sales_channel` WHERE `sales_channel`.`shipping_method_id` = `shipping_method`.`id`)
        AND NOT EXISTS (SELECT 1 FROM `order_delivery` WHERE `order_delivery`.`shipping_method_id` = `shipping_method`.`id`)';

    public function __construct(private Connection $connection)
    {
    }

    /**
     * @return int number of removed payment methods
     */
    public function removePaymentMethods(): int
    {
        $this->connection->executeStatement(
            'UPDATE `customer` SET `last_payment_method_id` = NULL
             WHERE `last_payment_method_id` IN (SELECT `id` FROM `payment_method` WHERE ' . self::UNUSED_PAYMENT_METHOD . ')',
        );

        return (int) $this->connection->executeStatement(
            'DELETE FROM `payment_method` WHERE ' . self::UNUSED_PAYMENT_METHOD,
        );
    }

    /**
     * @return int number of removed shipping methods
     */
    public function removeShippingMethods(): int
    {
        return (int) $this->connection->executeStatement(
            'DELETE FROM `shipping_method` WHERE ' . self::UNUSED_SHIPPING_METHOD,
        );
    }
}
