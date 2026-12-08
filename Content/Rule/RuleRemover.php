<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Content\Rule;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Muckiware\Core\Content\Flow\FlowSequenceRemover;
use Shopware\Core\Framework\Log\Package;

/**
 * Removes rules independent of the IDs of an installation. A rule is identified by its name together with
 * a condition type it must contain, so renamed rules or own rules with the same name but other conditions
 * are kept. Conditions and tags are removed via cascade.
 *
 * References are handled before: nullable availability/price rule references (payment and shipping
 * methods, shipping prices, tax providers) are set to NULL, flow conditions using the rule are removed
 * (incl. their child actions) together with the flows left without any action. Rules still used by
 * product prices (not nullable) are kept. Unknown rules are ignored, so it can run repeatedly.
 *
 * Meant for migrations. A migration that removed flow actions should register the "flow.indexer".
 */
#[Package('framework')]
final readonly class RuleRemover
{
    /**
     * Nullable columns referencing rule.id.
     */
    private const NULLABLE_REFERENCES = [
        'payment_method' => 'availability_rule_id',
        'shipping_method' => 'availability_rule_id',
        'shipping_method_price' => ['rule_id', 'calculation_rule_id'],
        'tax_provider' => 'availability_rule_id',
    ];

    private FlowSequenceRemover $flowSequenceRemover;

    public function __construct(private Connection $connection)
    {
        $this->flowSequenceRemover = new FlowSequenceRemover($connection);
    }

    /**
     * @param array<string, string> $rules rule name => condition type the rule must contain
     *
     * @return int number of removed flow condition sequences
     */
    public function remove(array $rules): int
    {
        $ruleIds = $this->fetchRuleIds($rules);
        if ($ruleIds === []) {
            return 0;
        }

        $this->detachNullableReferences($ruleIds);
        $removedFlowActions = $this->flowSequenceRemover->removeConditions($ruleIds);

        $this->connection->executeStatement(
            'DELETE FROM `rule` WHERE `id` IN (:ruleIds)',
            ['ruleIds' => $ruleIds],
            ['ruleIds' => ArrayParameterType::BINARY],
        );

        return $removedFlowActions;
    }

    /**
     * @param array<string, string> $rules
     *
     * @return list<string> binary IDs
     */
    private function fetchRuleIds(array $rules): array
    {
        $ruleIds = [];
        foreach ($rules as $name => $conditionType) {
            /** @var list<string> $ids */
            $ids = $this->connection->fetchFirstColumn(
                'SELECT `rule`.`id` FROM `rule`
                 WHERE `rule`.`name` = :name
                   AND EXISTS (SELECT 1 FROM `rule_condition` WHERE `rule_condition`.`rule_id` = `rule`.`id` AND `rule_condition`.`type` = :type)
                   AND NOT EXISTS (SELECT 1 FROM `product_price` WHERE `product_price`.`rule_id` = `rule`.`id`)',
                ['name' => $name, 'type' => $conditionType],
            );
            array_push($ruleIds, ...$ids);
        }

        return $ruleIds;
    }

    /**
     * @param list<string> $ruleIds binary IDs
     */
    private function detachNullableReferences(array $ruleIds): void
    {
        foreach (self::NULLABLE_REFERENCES as $table => $columns) {
            foreach ((array) $columns as $column) {
                $this->connection->executeStatement(
                    \sprintf('UPDATE `%1$s` SET `%2$s` = NULL WHERE `%2$s` IN (:ruleIds)', $table, $column),
                    ['ruleIds' => $ruleIds],
                    ['ruleIds' => ArrayParameterType::BINARY],
                );
            }
        }
    }
}
