<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Framework\Event;

use Shopware\Core\Content\MailTemplate\Service\Event\MailBeforeSentEvent;
use Shopware\Core\Content\MailTemplate\Service\Event\MailBeforeValidateEvent;
use Shopware\Core\Content\MailTemplate\Service\Event\MailSentEvent;
use Shopware\Core\Framework\Event\BusinessEventRegistry as ShopwareBusinessEventRegistry;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\User\Recovery\UserRecoveryRequestEvent;

/**
 * Business events are the triggers offered in the flow builder (and the hookable webhook events).
 *
 * Shopware registers its shop events (customer, order, newsletter, contact form, ...) hard-coded in
 * the registry. Muckidrive has no Checkout/Storefront, so only the listed Shopware Core events are kept.
 * Events registered by plugins and bundles (outside the Shopware Core namespace) are always kept.
 */
#[Package('framework')]
class BusinessEventRegistry extends ShopwareBusinessEventRegistry
{
    private const SHOPWARE_CORE_NAMESPACE = 'Shopware\\Core\\';

    /**
     * Shopware Core events that are supported on Muckidrive.
     */
    public const SUPPORTED_SW_EVENTS = [
        UserRecoveryRequestEvent::class,
        MailBeforeSentEvent::class,
        MailBeforeValidateEvent::class,
        MailSentEvent::class,
    ];

    public function getClasses(): array
    {
        return array_values(array_filter(
            parent::getClasses(),
            static fn (string $class): bool => !str_starts_with($class, self::SHOPWARE_CORE_NAMESPACE)
                || \in_array($class, self::SUPPORTED_SW_EVENTS, true),
        ));
    }
}
