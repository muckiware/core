<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Tests\Unit\Content\Rule;

use Doctrine\DBAL\Connection;
use Muckiware\Core\Content\Flow\FlowSequenceRemover;
use Muckiware\Core\Content\Rule\RuleRemover;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(RuleRemover::class)]
#[UsesClass(FlowSequenceRemover::class)]
final class RuleRemoverTest extends TestCase
{
    public function testDoesNothingForUnknownRules(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchFirstColumn')->willReturn([]);
        $connection->expects($this->never())->method('executeStatement');

        static::assertSame(0, new RuleRemover($connection)->remove(['Cart >= 0' => 'cartCartAmount']));
    }

    public function testMatchesNameTogetherWithConditionType(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())
            ->method('fetchFirstColumn')
            ->with(
                static::stringContains('`rule_condition`.`type` = :type'),
                ['name' => 'Cart >= 0', 'type' => 'cartCartAmount'],
            )
            ->willReturn([]);

        new RuleRemover($connection)->remove(['Cart >= 0' => 'cartCartAmount']);
    }

    public function testDetachesReferencesRemovesFlowConditionsAndRule(): void
    {
        $connection = $this->createMock(Connection::class);
        // rule IDs, then the flows of the matching condition sequences
        $connection->method('fetchFirstColumn')->willReturnOnConsecutiveCalls(['binary-rule-id'], ['binary-flow-id']);

        $statements = [];
        $connection->expects($this->exactly(8))
            ->method('executeStatement')
            ->willReturnCallback(static function (string $sql) use (&$statements): int {
                $statements[] = $sql;

                return 1;
            });

        static::assertSame(1, new RuleRemover($connection)->remove(['Cart >= 0' => 'cartCartAmount']));
        static::assertStringContainsString('UPDATE `payment_method` SET `availability_rule_id` = NULL', $statements[0]);
        static::assertStringContainsString('UPDATE `shipping_method` SET `availability_rule_id` = NULL', $statements[1]);
        static::assertStringContainsString('UPDATE `shipping_method_price` SET `rule_id` = NULL', $statements[2]);
        static::assertStringContainsString('UPDATE `shipping_method_price` SET `calculation_rule_id` = NULL', $statements[3]);
        static::assertStringContainsString('UPDATE `tax_provider` SET `availability_rule_id` = NULL', $statements[4]);
        static::assertStringContainsString('DELETE FROM `flow_sequence` WHERE `rule_id` IN', $statements[5]);
        static::assertStringContainsString('DELETE FROM `flow`', $statements[6]);
        static::assertStringContainsString('DELETE FROM `rule` WHERE', $statements[7]);
    }
}
