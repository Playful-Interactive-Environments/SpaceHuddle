<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The add-on modules gallery and card_shuffle_animation were replaced by visualisation_master
 * (display "gallery" resp. "cardShuffle"). The frontend skips the old modules, so their tasks lost the
 * visualisation. This migration turns them into visualisation_master modules; parameter.visModule is the entry
 * of frontend/src/modules/common/visualisation_master/data/moduleConfig.json.
 *
 * v1 data is converted by Version20260102000200_V2Data (step 0.1b). The old modules have no settings
 * (parameter []). A task that already has a visualisation_master keeps the old module.
 * The converted modules are marked with parameter.convertedFrom, so down() can restore them.
 */
final class Version20261221000100_VisualisationModules extends AbstractMigration
{
    /** old module name => display of visualisation_master (id, icon) */
    private const MODULES = [
        "gallery" => ["gallery", "image"],
        "card_shuffle_animation" => ["cardShuffle", "layer-group"],
    ];

    /**
     * Description of the migration.
     *
     * @return string The description
     */
    public function getDescription(): string
    {
        return "gallery / card_shuffle_animation modules become visualisation_master modules";
    }

    /**
     * Convert the old visualisation modules.
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function up(Schema $schema): void
    {
        foreach (self::MODULES as $name => [$id, $icon]) {
            $this->addSql(
                "UPDATE module
                 SET name = 'visualisation_master',
                     parameter = JSON_MERGE_PATCH(
                         JSON_OBJECT(
                             'visModule', JSON_OBJECT('id', '$id', 'image', '$id/path', 'icon', '$icon',
                                 'type', JSON_ARRAY('INFORMATION', 'BRAINSTORMING', 'SELECTION'),
                                 'allowTimeMod', JSON_EXTRACT('true', '$')),
                             'voteUseAverage', JSON_EXTRACT('false', '$'),
                             'convertedFrom', '$name'),
                         CASE WHEN JSON_TYPE(COALESCE(parameter, '{}')) = 'OBJECT' THEN COALESCE(parameter, '{}')
                              WHEN JSON_LENGTH(parameter) = 0 THEN '{}'
                              ELSE JSON_OBJECT('v1Parameter', JSON_EXTRACT(parameter, '$')) END)
                 WHERE name = '$name'
                   AND task_id NOT IN (SELECT task_id FROM (SELECT task_id FROM module
                                                           WHERE name = 'visualisation_master') vis)"
            );
        }
    }

    /**
     * Restore the converted modules (with an empty parameter, as before).
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function down(Schema $schema): void
    {
        foreach (array_keys(self::MODULES) as $name) {
            $this->addSql(
                "UPDATE module SET name = '$name', parameter = '[]'
                 WHERE name = 'visualisation_master' AND JSON_VALUE(parameter, '$.convertedFrom') = '$name'"
            );
        }
    }
}
