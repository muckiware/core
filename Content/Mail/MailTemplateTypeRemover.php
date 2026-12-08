<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace Muckiware\Core\Content\Mail;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Muckiware\Core\Content\Flow\FlowSequenceRemover;
use Shopware\Core\Framework\Log\Package;

/**
 * Removes mail template types by their technical name, independent of the IDs of an installation:
 * all mail templates of these types (incl. translations and media via cascade), the
 * "action.mail.send" flow actions that use one of these templates, the flows left empty by that and
 * the types themselves (incl. translations via cascade). Unknown technical names are ignored, so it
 * can run repeatedly.
 *
 * Meant for migrations. A migration that removed flow actions should register the "flow.indexer".
 */
#[Package('framework')]
final readonly class MailTemplateTypeRemover
{
    private FlowSequenceRemover $flowSequenceRemover;

    public function __construct(private Connection $connection)
    {
        $this->flowSequenceRemover = new FlowSequenceRemover($connection);
    }

    /**
     * @param list<string> $technicalNames
     *
     * @return int number of removed flow actions
     */
    public function remove(array $technicalNames): int
    {
        $typeIds = $this->fetchTypeIds($technicalNames);
        if ($typeIds === []) {
            return 0;
        }

        $removedFlowActions = $this->flowSequenceRemover->removeMailActions($this->fetchTemplateIds($typeIds));

        $this->connection->executeStatement(
            'DELETE FROM `mail_template` WHERE `mail_template_type_id` IN (:typeIds)',
            ['typeIds' => $typeIds],
            ['typeIds' => ArrayParameterType::BINARY],
        );
        $this->connection->executeStatement(
            'DELETE FROM `mail_template_type` WHERE `id` IN (:typeIds)',
            ['typeIds' => $typeIds],
            ['typeIds' => ArrayParameterType::BINARY],
        );

        return $removedFlowActions;
    }

    /**
     * @param list<string> $technicalNames
     *
     * @return list<string> binary IDs
     */
    private function fetchTypeIds(array $technicalNames): array
    {
        if ($technicalNames === []) {
            return [];
        }

        /** @var list<string> $ids */
        $ids = $this->connection->fetchFirstColumn(
            'SELECT `id` FROM `mail_template_type` WHERE `technical_name` IN (:technicalNames)',
            ['technicalNames' => $technicalNames],
            ['technicalNames' => ArrayParameterType::STRING],
        );

        return $ids;
    }

    /**
     * @param list<string> $typeIds binary IDs
     *
     * @return list<string> hex IDs
     */
    private function fetchTemplateIds(array $typeIds): array
    {
        /** @var list<string> $ids */
        $ids = $this->connection->fetchFirstColumn(
            'SELECT LOWER(HEX(`id`)) FROM `mail_template` WHERE `mail_template_type_id` IN (:typeIds)',
            ['typeIds' => $typeIds],
            ['typeIds' => ArrayParameterType::BINARY],
        );

        return $ids;
    }
}
