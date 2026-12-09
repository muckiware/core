<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Tests\Unit\Framework\Event;

use Muckiware\Core\Framework\Event\BusinessEventRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Cart\Event\CheckoutOrderPlacedEvent;
use Shopware\Core\Checkout\Customer\Event\CustomerLoginEvent;
use Shopware\Core\Content\ContactForm\Event\ContactFormEvent;
use Shopware\Core\Content\Newsletter\Event\NewsletterRegisterEvent;

/**
 * @internal
 */
#[CoversClass(BusinessEventRegistry::class)]
final class BusinessEventRegistryTest extends TestCase
{
    public function testKeepsOnlySupportedShopwareCoreEvents(): void
    {
        static::assertEqualsCanonicalizing(
            BusinessEventRegistry::SUPPORTED_SW_EVENTS,
            new BusinessEventRegistry()->getClasses(),
        );
    }

    public function testRemovesShopEvents(): void
    {
        $classes = new BusinessEventRegistry()->getClasses();

        static::assertNotContains(CheckoutOrderPlacedEvent::class, $classes);
        static::assertNotContains(CustomerLoginEvent::class, $classes);
        static::assertNotContains(ContactFormEvent::class, $classes);
        static::assertNotContains(NewsletterRegisterEvent::class, $classes);
    }

    public function testKeepsEventsAddedByPluginsAndBundles(): void
    {
        $registry = new BusinessEventRegistry();
        $registry->addClasses(['MuckiFacilityPlugin\\Events\\BackupFailedEvent']);

        static::assertContains('MuckiFacilityPlugin\\Events\\BackupFailedEvent', $registry->getClasses());
    }

    public function testDropsShopEventsAddedLater(): void
    {
        $registry = new BusinessEventRegistry();
        $registry->addClasses([CheckoutOrderPlacedEvent::class]);

        static::assertNotContains(CheckoutOrderPlacedEvent::class, $registry->getClasses());
    }
}
