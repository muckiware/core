<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Tests\Unit\Content\Flow;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Muckiware\Core\Content\Flow\FlowTemplateRemover;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(FlowTemplateRemover::class)]
final class FlowTemplateRemoverTest extends TestCase
{
    public function testRemovesAllTemplatesExceptKeptEventNames(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())
            ->method('executeStatement')
            ->with(
                static::callback(static fn (string $sql): bool => str_contains($sql, 'DELETE FROM `flow_template`')
                    && str_contains($sql, '$.eventName')
                    && str_contains($sql, 'NOT IN (:eventNames)')),
                ['eventNames' => ['user.recovery.request']],
                ['eventNames' => ArrayParameterType::STRING],
            )
            ->willReturn(31);

        static::assertSame(31, new FlowTemplateRemover($connection)->removeAllExcept(['user.recovery.request']));
    }

    public function testRemovesTemplatesWithoutEventName(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())
            ->method('executeStatement')
            ->with(static::stringContains('COALESCE('))
            ->willReturn(0);

        new FlowTemplateRemover($connection)->removeAllExcept(['user.recovery.request']);
    }

    public function testRemovesAllTemplatesWithoutKeptEventNames(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())
            ->method('executeStatement')
            ->with('DELETE FROM `flow_template`')
            ->willReturn(32);

        static::assertSame(32, new FlowTemplateRemover($connection)->removeAllExcept([]));
    }
}
