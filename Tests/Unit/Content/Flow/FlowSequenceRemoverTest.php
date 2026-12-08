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

use Doctrine\DBAL\Connection;
use Muckiware\Core\Content\Flow\FlowSequenceRemover;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(FlowSequenceRemover::class)]
final class FlowSequenceRemoverTest extends TestCase
{
    public function testDoesNothingWithoutInput(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->never())->method('fetchFirstColumn');
        $connection->expects($this->never())->method('executeStatement');

        $remover = new FlowSequenceRemover($connection);

        static::assertSame(0, $remover->removeActions([]));
        static::assertSame(0, $remover->removeMailActions([]));
    }

    public function testDoesNothingWithoutMatchingSequences(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchFirstColumn')->willReturn([]);
        $connection->expects($this->never())->method('executeStatement');

        static::assertSame(0, new FlowSequenceRemover($connection)->removeActions(['action.grant.download.access']));
    }

    public function testRemovesActionsAndOnlyAffectedEmptyFlows(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchFirstColumn')->willReturn(['binary-flow-id']);

        $statements = [];
        $params = [];
        $connection->expects($this->exactly(2))
            ->method('executeStatement')
            ->willReturnCallback(static function (string $sql, array $sqlParams) use (&$statements, &$params): int {
                $statements[] = $sql;
                $params[] = $sqlParams;

                return 3;
            });

        static::assertSame(3, new FlowSequenceRemover($connection)->removeActions(['action.grant.download.access']));
        static::assertStringContainsString('DELETE FROM `flow_sequence`', $statements[0]);
        static::assertStringContainsString('DELETE FROM `flow`', $statements[1]);
        static::assertStringContainsString('NOT EXISTS', $statements[1]);
        static::assertSame(['flowIds' => ['binary-flow-id']], $params[1]);
    }

    public function testMailActionsMatchLowercaseTemplateIds(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())
            ->method('fetchFirstColumn')
            ->with(
                static::stringContains('$.mailTemplateId'),
                static::callback(static fn (array $params): bool => $params['mailTemplateIds'] === ['0193abcd']
                    && $params['actionName'] === FlowSequenceRemover::MAIL_SEND_ACTION),
            )
            ->willReturn([]);

        static::assertSame(0, new FlowSequenceRemover($connection)->removeMailActions(['0193ABCD']));
    }
}
