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
 * Removes further mail templates of the shop context (payment state mails, documents, customer,
 * customer group, newsletter, review, digital delivery, revocation and payment method mails) plus the
 * flows that only sent these mails. Muckidrive has no checkout or customers, so they are never sent.
 *
 * Runs in update() because system:update:finish does not run destructive migrations of the current major.
 *
 * @internal
 */
#[Package('framework')]
class Migration1796721514RemoveShopMailTemplatesPart2 extends MigrationStep
{
    /**
     * Technical names of the removed mail template types. The German names in brackets are the ones
     * shown in the administration.
     */
    public const TECHNICAL_NAMES = [
        'order_transaction.state.cancelled',          // Eintritt Zahlungsstatus: Abgebrochen
        'order_transaction.state.authorized',         // Eintritt Zahlungsstatus: Autorisiert
        'order_transaction.state.paid',               // Eintritt Zahlungsstatus: Bezahlt
        'order_transaction.state.reminded',           // Eintritt Zahlungsstatus: Erinnert
        'order_transaction.state.refunded',           // Eintritt Zahlungsstatus: Erstattet
        'order_transaction.state.failed',             // Eintritt Zahlungsstatus: Fehlgeschlagen
        'order_transaction.state.open',               // Eintritt Zahlungsstatus: Offen
        'order_transaction.state.chargeback',         // Eintritt Zahlungsstatus: Rückbuchung
        'order_transaction.state.paid_partially',     // Eintritt Zahlungsstatus: Teilweise bezahlt
        'order_transaction.state.refunded_partially', // Eintritt Zahlungsstatus: Teilweise erstattet
        'order_transaction.state.unconfirmed',        // Eintritt Zahlungsstatus: Unbestätigt
        'credit_note_mail',                           // Gutschrift
        'customer.group.registration.declined',       // Kunden Gruppen Registrierung Abgelehnt
        'customer.group.registration.accepted',       // Kunden Gruppen Registrierung Akzeptiert
        'customer.password.changed',                  // Kunden-Passwort geändert
        'customer_register',                          // Kunden-Registrierung
        'customer_group_change_reject',               // Kundengruppenwechsel abgelehnt
        'customer_group_change_accept',               // Kundengruppenwechsel akzeptiert
        'newsletterDoubleOptIn',                      // Newsletter Double-Opt-In
        'newsletterRegister',                         // Newsletter-Registrierung
        'review_form',                                // Produktbewertung
        'invoice_mail',                               // Rechnung
        'cancellation_mail',                          // Stornorechnung
        'downloads_delivery',                         // Versand digitaler Produkte
        'delivery_mail',                              // Versandbenachrichtigung
        'revocation_request.merchant',                // Widerrufsantrag erhalten
        'revocation_request.customer',                // Widerrufsantrag gestellt
        'order.payment_method.changed',               // Zahlungsart geändert
    ];

    public function getCreationTimestamp(): int
    {
        return 1796721514;
    }

    public function update(Connection $connection): void
    {
        $removedFlowActions = new MailTemplateTypeRemover($connection)->remove(self::TECHNICAL_NAMES);

        if ($removedFlowActions > 0) {
            $this->registerIndexer($connection, 'flow.indexer');
        }
    }
}
