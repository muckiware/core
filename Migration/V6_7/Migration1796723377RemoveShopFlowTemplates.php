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
use Muckiware\Core\Content\Flow\FlowTemplateRemover;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Removes the flow templates of the flow builder except "User recovery request sent" (admin user
 * password recovery). The others belong to the shop context (orders, payments, shipments, customers,
 * newsletter, contact form), whose events and mail templates Muckidrive does not have.
 *
 * Runs in update() because system:update:finish does not run destructive migrations of the current major.
 *
 * @internal
 */
#[Package('framework')]
class Migration1796723377RemoveShopFlowTemplates extends MigrationStep
{
    /**
     * Event names of the flow templates that are kept.
     */
    public const KEPT_EVENT_NAMES = [
        'user.recovery.request', // User recovery request sent
    ];

    public function getCreationTimestamp(): int
    {
        return 1796723377;
    }

    public function update(Connection $connection): void
    {
        new FlowTemplateRemover($connection)->removeAllExcept(self::KEPT_EVENT_NAMES);
    }
}
