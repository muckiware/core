<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Tests\Unit\Framework\DependencyInjection\CompilerPass;

use Muckiware\Core\Framework\DependencyInjection\CompilerPass\RemoveCheckoutDependentServicesPass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @internal
 */
#[CoversClass(RemoveCheckoutDependentServicesPass::class)]
final class RemoveCheckoutDependentServicesPassTest extends TestCase
{
    public function testRemovesServiceWithMissingRequiredReferenceAndLogsWarning(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('consumer', new Definition(\stdClass::class, [new Reference('never.registered')]));

        new RemoveCheckoutDependentServicesPass()->process($container);

        static::assertFalse($container->hasDefinition('consumer'));
        static::assertStringContainsString(
            'Removing service "consumer": WARNING: required dependency "never.registered" was never registered',
            implode("\n", $container->getCompiler()->getLog())
        );
    }

    public function testKeepsServiceWithMissingNullOnInvalidReference(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('consumer', new Definition(\stdClass::class, [
            new Reference('never.registered', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            new Reference('also.never.registered', ContainerInterface::IGNORE_ON_INVALID_REFERENCE),
        ]));

        new RemoveCheckoutDependentServicesPass()->process($container);

        static::assertTrue($container->hasDefinition('consumer'));
    }

    public function testCascadingRemovalOfDisabledBundleServiceIsLoggedAsExpected(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('first', new Definition(\stdClass::class, [new Reference('Shopware\\Core\\Checkout\\Cart\\CartService')]));
        $container->setDefinition('second', new Definition(\stdClass::class, [new Reference('first')]));

        new RemoveCheckoutDependentServicesPass()->process($container);

        $log = implode("\n", $container->getCompiler()->getLog());
        static::assertFalse($container->hasDefinition('first'));
        static::assertFalse($container->hasDefinition('second'));
        static::assertStringNotContainsString('WARNING', $log);
        static::assertStringContainsString('Removing service "second": required dependency "first" is not available', $log);
    }
}
