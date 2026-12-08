<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Framework\DependencyInjection\CompilerPass;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Migration\MigrationSource;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Adds the versioned migration directories of a Muckiware component (<migrationPath>/V6_x) to the
 * Shopware core migration sources (core.V6_x). system:update:finish and database:migrate core --all
 * then run them together with the Shopware core migrations.
 */
#[Package('framework')]
final readonly class MigrationDirectoryCompilerPass implements CompilerPassInterface
{
    public const MAJOR_VERSIONS = ['V6_3', 'V6_4', 'V6_5', 'V6_6', 'V6_7', 'V6_8'];

    public function __construct(
        private string $migrationPath,
        private string $namespacePrefix,
    ) {
    }

    public function process(ContainerBuilder $container): void
    {
        foreach (self::MAJOR_VERSIONS as $major) {
            $directory = $this->migrationPath . '/' . $major;
            $sourceId = MigrationSource::class . '.core.' . $major;

            if (!\is_dir($directory) || !$container->hasDefinition($sourceId)) {
                continue;
            }

            $container->getDefinition($sourceId)->addMethodCall('addDirectory', [
                $directory,
                $this->namespacePrefix . '\\' . $major,
            ]);
        }
    }
}
