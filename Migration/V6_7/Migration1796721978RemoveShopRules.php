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
use Muckiware\Core\Content\Rule\RuleRemover;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Removes the rules of the shop context created by Shopware. Their cart conditions belong to the
 * Checkout bundle, which Muckidrive does not load. Shipping methods using them lose their
 * availability rule.
 *
 * Runs in update() because system:update:finish does not run destructive migrations of the current major.
 *
 * @internal
 */
#[Package('framework')]
class Migration1796721978RemoveShopRules extends MigrationStep
{
    /**
     * Rule name => condition type the rule must contain (protects renamed or own rules).
     */
    public const RULES = [
        'Cart >= 0' => 'cartCartAmount',
        'Shopping cart / Order with digital products' => 'cartLineItemProductType',
    ];

    public function getCreationTimestamp(): int
    {
        return 1796721978;
    }

    public function update(Connection $connection): void
    {
        $removedFlowSequences = new RuleRemover($connection)->remove(self::RULES);

        if ($removedFlowSequences > 0) {
            $this->registerIndexer($connection, 'flow.indexer');
        }
    }
}
