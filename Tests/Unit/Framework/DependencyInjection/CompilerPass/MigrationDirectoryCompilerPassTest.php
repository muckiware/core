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

use Muckiware\Core\Framework\DependencyInjection\CompilerPass\MigrationDirectoryCompilerPass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Migration\MigrationSource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * @internal
 */
#[CoversClass(MigrationDirectoryCompilerPass::class)]
final class MigrationDirectoryCompilerPassTest extends TestCase
{
    private string $migrationPath;

    protected function setUp(): void
    {
        $this->migrationPath = sys_get_temp_dir() . '/muckiware-migration-pass-' . bin2hex(random_bytes(4));
        mkdir($this->migrationPath . '/V6_7', 0777, true);
    }

    protected function tearDown(): void
    {
        rmdir($this->migrationPath . '/V6_7');
        rmdir($this->migrationPath);
    }

    public function testAddsExistingMajorDirectoryToCoreMigrationSource(): void
    {
        $container = $this->createContainer();

        new MigrationDirectoryCompilerPass($this->migrationPath, 'Vendor\\Migration')->process($container);

        $calls = $container->getDefinition(MigrationSource::class . '.core.V6_7')->getMethodCalls();
        static::assertSame([
            ['addDirectory', [$this->migrationPath . '/V6_7', 'Vendor\\Migration\\V6_7']],
        ], $calls);
    }

    public function testSkipsMajorVersionsWithoutDirectory(): void
    {
        $container = $this->createContainer();

        new MigrationDirectoryCompilerPass($this->migrationPath, 'Vendor\\Migration')->process($container);

        static::assertSame([], $container->getDefinition(MigrationSource::class . '.core.V6_6')->getMethodCalls());
    }

    public function testSkipsMissingMigrationSourceDefinition(): void
    {
        $container = new ContainerBuilder();

        new MigrationDirectoryCompilerPass($this->migrationPath, 'Vendor\\Migration')->process($container);

        static::assertFalse($container->hasDefinition(MigrationSource::class . '.core.V6_7'));
    }

    private function createContainer(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        foreach (['V6_6', 'V6_7'] as $major) {
            $container->setDefinition(MigrationSource::class . '.core.' . $major, new Definition(MigrationSource::class));
        }

        return $container;
    }
}
