<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Tests\Unit\Content\Mail;

use Doctrine\DBAL\Connection;
use Muckiware\Core\Content\Flow\FlowSequenceRemover;
use Muckiware\Core\Content\Mail\MailTemplateTypeRemover;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(MailTemplateTypeRemover::class)]
#[UsesClass(FlowSequenceRemover::class)]
final class MailTemplateTypeRemoverTest extends TestCase
{
    public function testDoesNothingWithoutTechnicalNames(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->never())->method('fetchFirstColumn');
        $connection->expects($this->never())->method('executeStatement');

        static::assertSame(0, new MailTemplateTypeRemover($connection)->remove([]));
    }

    public function testDoesNothingForUnknownTechnicalNames(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchFirstColumn')->willReturn([]);
        $connection->expects($this->never())->method('executeStatement');

        static::assertSame(0, new MailTemplateTypeRemover($connection)->remove(['unknown_type']));
    }

    public function testRemovesFlowActionsEmptyFlowsTemplatesAndTypes(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchFirstColumn')
            ->willReturnOnConsecutiveCalls(['binary-type-id'], ['0193abcd'], ['binary-flow-id']);

        $statements = [];
        $this->recordStatements($connection, 4, 2, $statements);

        static::assertSame(2, new MailTemplateTypeRemover($connection)->remove(['order_confirmation_mail']));
        static::assertStringContainsString('DELETE FROM `flow_sequence`', $statements[0]);
        static::assertStringContainsString('DELETE FROM `flow`', $statements[1]);
        static::assertStringContainsString('DELETE FROM `mail_template` ', $statements[2]);
        static::assertStringContainsString('DELETE FROM `mail_template_type`', $statements[3]);
    }

    public function testRemovesTypesWithoutTemplates(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchFirstColumn')->willReturnOnConsecutiveCalls(['binary-type-id'], []);

        $statements = [];
        $this->recordStatements($connection, 2, 0, $statements);

        static::assertSame(0, new MailTemplateTypeRemover($connection)->remove(['sepa_confirmation']));
        static::assertStringContainsString('DELETE FROM `mail_template` ', $statements[0]);
        static::assertStringContainsString('DELETE FROM `mail_template_type`', $statements[1]);
    }

    /**
     * @param \PHPUnit\Framework\MockObject\MockObject&Connection $connection
     * @param list<string> $statements
     */
    private function recordStatements(Connection $connection, int $count, int $firstResult, array &$statements): void
    {
        $connection->expects($this->exactly($count))
            ->method('executeStatement')
            ->willReturnCallback(static function (string $sql) use (&$statements, $firstResult): int {
                $statements[] = $sql;

                return \count($statements) === 1 ? $firstResult : 1;
            });
    }
}
