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
 * Removes flow templates (table flow_template, shown in the flow builder under "Flow templates") by the
 * event name in their config, independent of the IDs of an installation. Templates are only blueprints:
 * flows created from them are not touched.
 *
 * Meant for migrations.
 */
#[Package('framework')]
final readonly class FlowTemplateRemover
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * Removes all flow templates except the ones for the given event names, e.g. "user.recovery.request".
     * Templates without an event name are removed as well.
     *
     * @param list<string> $keptEventNames
     *
     * @return int number of removed flow templates
     */
    public function removeAllExcept(array $keptEventNames): int
    {
        if ($keptEventNames === []) {
            return (int) $this->connection->executeStatement('DELETE FROM `flow_template`');
        }

        return (int) $this->connection->executeStatement(
            'DELETE FROM `flow_template`
             WHERE COALESCE(JSON_UNQUOTE(JSON_EXTRACT(`config`, \'$.eventName\')), \'\') NOT IN (:eventNames)',
            ['eventNames' => $keptEventNames],
            ['eventNames' => ArrayParameterType::STRING],
        );
    }
}
