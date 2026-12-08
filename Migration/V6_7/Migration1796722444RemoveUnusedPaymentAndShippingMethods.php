<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Migration\V6_7;

use Doctrine\DBAL\Connection;
use Muckiware\Core\System\SalesChannel\UnusedSalesChannelMethodRemover;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Removes the payment and shipping methods of the shop context. The defaults of the sales channels stay
 * as technical placeholders, since Shopware requires them (and the deployment helper requires a sales
 * channel). Methods used by orders or owned by plugins are kept as well.
 *
 * Runs in update() because system:update:finish does not run destructive migrations of the current major.
 *
 * @internal
 */
#[Package('framework')]
class Migration1796722444RemoveUnusedPaymentAndShippingMethods extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1796722444;
    }

    public function update(Connection $connection): void
    {
        $remover = new UnusedSalesChannelMethodRemover($connection);
        $remover->removePaymentMethods();
        $remover->removeShippingMethods();
    }
}
