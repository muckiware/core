<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Content\Flow;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Log\Package;

/**
 * Removes flow actions (flow_sequence rows) independent of the IDs of an installation and afterwards
 * the flows that are left without any action by that, even if conditions (rule sequences) remain, since
 * such a flow does nothing. Flows that had no action before are not touched. Child sequences of a
 * removed sequence and the sequences of a removed flow are removed via cascade.
 *
 * Meant for migrations. A migration that removed flow actions should register the "flow.indexer".
 */
#[Package('framework')]
final readonly class FlowSequenceRemover
{
    public const MAIL_SEND_ACTION = 'action.mail.send';

    public function __construct(private Connection $connection)
    {
    }

    /**
     * Removes all actions with one of the given action names, e.g. "action.grant.download.access".
     *
     * @param list<string> $actionNames
     *
     * @return int number of removed flow actions
     */
    public function removeActions(array $actionNames): int
    {
        if ($actionNames === []) {
            return 0;
        }

        return $this->removeWhere(
            '`action_name` IN (:actionNames)',
            ['actionNames' => $actionNames],
            ['actionNames' => ArrayParameterType::STRING],
        );
    }

    /**
     * Removes the "action.mail.send" actions that use one of the given mail templates.
     *
     * @param list<string> $mailTemplateIds hex IDs
     *
     * @return int number of removed flow actions
     */
    public function removeMailActions(array $mailTemplateIds): int
    {
        if ($mailTemplateIds === []) {
            return 0;
        }

        return $this->removeWhere(
            '`action_name` = :actionName
             AND LOWER(JSON_UNQUOTE(JSON_EXTRACT(`config`, \'$.mailTemplateId\'))) IN (:mailTemplateIds)',
            ['actionName' => self::MAIL_SEND_ACTION, 'mailTemplateIds' => array_map(strtolower(...), $mailTemplateIds)],
            ['mailTemplateIds' => ArrayParameterType::STRING],
        );
    }

    /**
     * Removes the conditions using one of the given rules, together with their child actions.
     *
     * @param list<string> $ruleIds binary IDs
     *
     * @return int number of removed condition sequences
     */
    public function removeConditions(array $ruleIds): int
    {
        if ($ruleIds === []) {
            return 0;
        }

        return $this->removeWhere(
            '`rule_id` IN (:ruleIds)',
            ['ruleIds' => $ruleIds],
            ['ruleIds' => ArrayParameterType::BINARY],
        );
    }

    /**
     * @param array<string, mixed> $params
     * @param array<string, ArrayParameterType> $types
     */
    private function removeWhere(string $condition, array $params, array $types): int
    {
        /** @var list<string> $flowIds */
        $flowIds = $this->connection->fetchFirstColumn(
            'SELECT DISTINCT `flow_id` FROM `flow_sequence` WHERE ' . $condition,
            $params,
            $types,
        );
        if ($flowIds === []) {
            return 0;
        }

        $removed = (int) $this->connection->executeStatement('DELETE FROM `flow_sequence` WHERE ' . $condition, $params, $types);

        $this->connection->executeStatement(
            'DELETE FROM `flow`
             WHERE `id` IN (:flowIds)
               AND NOT EXISTS (
                   SELECT 1 FROM `flow_sequence`
                   WHERE `flow_sequence`.`flow_id` = `flow`.`id` AND `flow_sequence`.`action_name` IS NOT NULL
               )',
            ['flowIds' => $flowIds],
            ['flowIds' => ArrayParameterType::BINARY],
        );

        return $removed;
    }
}
