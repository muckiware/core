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
use Muckiware\Core\Content\Flow\FlowSequenceRemover;
use Muckiware\Core\Content\Mail\MailTemplateTypeRemover;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Removes the remaining mail templates of the shop context (customer password recovery and change,
 * storefront contact form, stock warning, SEPA authorization) plus the flows that only sent these
 * mails, and the "grant download access" flow actions of digital products (flow "Deliver ordered
 * product downloads"). Muckidrive has no checkout, customers or storefront.
 *
 * Runs in update() because system:update:finish does not run destructive migrations of the current major.
 *
 * @internal
 */
#[Package('framework')]
class Migration1796721595RemoveShopMailTemplatesPart3 extends MigrationStep
{
    /**
     * Technical names of the removed mail template types. The German names in brackets are the ones
     * shown in the administration.
     */
    public const TECHNICAL_NAMES = [
        'customer.recovery.request', // Benutzer Passwort Wiederherstellung (customer, not admin user)
        'password_change',           // Passwort Änderungsanfrage
        'contact_form',              // Kontaktformular
        'product_stock_warning',     // Lagerbestandshinweis
        'sepa_confirmation',         // SEPA-Autorisierung
    ];

    /**
     * Flow actions of the shop context that are removed independent of their flow.
     */
    public const FLOW_ACTIONS = [
        'action.grant.download.access', // Deliver ordered product downloads
    ];

    public function getCreationTimestamp(): int
    {
        return 1796721595;
    }

    public function update(Connection $connection): void
    {
        $removedFlowActions = new MailTemplateTypeRemover($connection)->remove(self::TECHNICAL_NAMES)
            + new FlowSequenceRemover($connection)->removeActions(self::FLOW_ACTIONS);

        if ($removedFlowActions > 0) {
            $this->registerIndexer($connection, 'flow.indexer');
        }
    }
}
