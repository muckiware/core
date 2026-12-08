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
use Muckiware\Core\Content\Mail\MailTemplateTypeRemover;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Removes the mail templates of the shop context (order confirmation, double opt-in for guest orders and
 * registrations, order and delivery state mails) plus the flows that only sent these mails. Muckidrive
 * has no checkout, so they are never sent.
 *
 * Runs in update() because system:update:finish does not run destructive migrations of the current major.
 *
 * @internal
 */
#[Package('framework')]
class Migration1796720399RemoveShopMailTemplates extends MigrationStep
{
    /**
     * Technical names of the removed mail template types. The German names in brackets are the ones
     * shown in the administration.
     */
    public const TECHNICAL_NAMES = [
        'order_confirmation_mail',                 // Bestellbestätigung
        'guest_order.double_opt_in',               // Double-Opt-In-Gast-Bestellung
        'customer_register.double_opt_in',         // Double-Opt-In-Registrierung
        'order.state.cancelled',                   // Eintritt Bestellstatus: Abgebrochen
        'order.state.completed',                   // Eintritt Bestellstatus: Abgeschlossen
        'order.state.in_progress',                 // Eintritt Bestellstatus: In Bearbeitung
        'order.state.open',                        // Eintritt Bestellstatus: Offen
        'order_delivery.state.cancelled',          // Eintritt Lieferstatus: Abgebrochen
        'order_delivery.state.returned_partially', // Eintritt Lieferstatus: Offen (Shopware's German label)
        'order_delivery.state.returned',           // Eintritt Lieferstatus: Retour
        'order_delivery.state.shipped_partially',  // Eintritt Lieferstatus: Teilweise versandt
        'order_delivery.state.shipped',            // Eintritt Lieferstatus: Versandt
    ];

    public function getCreationTimestamp(): int
    {
        return 1796720399;
    }

    public function update(Connection $connection): void
    {
        $removedFlowActions = new MailTemplateTypeRemover($connection)->remove(self::TECHNICAL_NAMES);

        if ($removedFlowActions > 0) {
            $this->registerIndexer($connection, 'flow.indexer');
        }
    }
}
