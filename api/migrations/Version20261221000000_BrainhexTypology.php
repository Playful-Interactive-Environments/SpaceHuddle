<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Brainhex is part of the personality test: brainhex modules become personalityTest modules with the test
 * "brainhex". Questions and calculation are the same, only the brainhex specific keys get the names of the
 * personality test (playerType -> resultType, playerTypes / playerTypeExceptions / playerTypeValues ->
 * resultTypes / resultTypeExceptions / resultTypeValues).
 *
 * v1 data is converted by Version20260102000200_V2Data (step 0.1a). This migration converts brainhex tasks
 * that were created in a database which already uses schema v2. Without brainhex modules it changes nothing.
 * The converted modules are marked with parameter.convertedFrom = "brainhex", so down() can restore them.
 */
final class Version20261221000000_BrainhexTypology extends AbstractMigration
{
    /** Tasks with a brainhex module (before up) resp. a converted module (before down). */
    private const BRAINHEX_TASKS = "SELECT task_id FROM module WHERE name = 'brainhex'";
    private const CONVERTED_TASKS = "SELECT task_id FROM module
        WHERE name = 'personalityTest' AND JSON_VALUE(parameter, '$.convertedFrom') = 'brainhex'";

    /** Renamed keys of the participant results (task_state and level_trace). */
    private const RESULT_KEYS = [
        "playerTypes" => "resultTypes",
        "playerTypeExceptions" => "resultTypeExceptions",
        "playerTypeValues" => "resultTypeValues",
    ];

    /**
     * Description of the migration.
     *
     * @return string The description
     */
    public function getDescription(): string
    {
        return "brainhex modules become personalityTest modules (test brainhex)";
    }

    /**
     * Convert the brainhex modules and their data.
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function up(Schema $schema): void
    {
        $this->renameKeys(self::BRAINHEX_TASKS, ["playerType" => "resultType"], self::RESULT_KEYS);
        $this->addSql(
            "UPDATE module
             SET name = 'personalityTest',
                 parameter = JSON_SET(COALESCE(parameter, '{}'), '$.test', 'brainhex', '$.convertedFrom', 'brainhex')
             WHERE name = 'brainhex'"
        );
    }

    /**
     * Restore the converted brainhex modules.
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function down(Schema $schema): void
    {
        $this->renameKeys(
            self::CONVERTED_TASKS,
            ["resultType" => "playerType"],
            array_flip(self::RESULT_KEYS)
        );
        $this->addSql(
            "UPDATE module
             SET name = 'brainhex', parameter = JSON_REMOVE(parameter, '$.test', '$.convertedFrom')
             WHERE name = 'personalityTest' AND JSON_VALUE(parameter, '$.convertedFrom') = 'brainhex'"
        );
    }

    /**
     * Renames JSON keys in the parameter of the questions / answer options and of the participant results
     * of the given tasks. Must run before the module is renamed, because the tasks are selected by the module.
     *
     * @param string $taskQuery Query for the task IDs
     * @param array<string, string> $questionKeys Keys of question.parameter and answer.parameter (old => new)
     * @param array<string, string> $resultKeys Keys of task_state.parameter and level_trace.parameter (old => new)
     * @return void
     */
    private function renameKeys(string $taskQuery, array $questionKeys, array $resultKeys): void
    {
        foreach ($questionKeys as $old => $new) {
            $this->addSql(
                "UPDATE question SET parameter = {$this->rename($old, $new)}
                 WHERE task_id IN ($taskQuery) AND JSON_EXISTS(parameter, '$.$old')"
            );
            $this->addSql(
                "UPDATE answer SET parameter = {$this->rename($old, $new)}
                 WHERE question_id IN (SELECT id FROM question WHERE task_id IN ($taskQuery))
                   AND JSON_EXISTS(parameter, '$.$old')"
            );
        }
        foreach ($resultKeys as $old => $new) {
            $this->addSql(
                "UPDATE task_state SET parameter = {$this->rename($old, $new)}
                 WHERE task_id IN ($taskQuery) AND JSON_EXISTS(parameter, '$.$old')"
            );
            $this->addSql(
                "UPDATE level_trace SET parameter = {$this->rename($old, $new)}
                 WHERE level_id IN (SELECT id FROM level WHERE task_id IN ($taskQuery))
                   AND JSON_EXISTS(parameter, '$.$old')"
            );
        }
    }

    /**
     * SQL expression that renames a top level key of the column parameter.
     *
     * @param string $old Old key
     * @param string $new New key
     * @return string The SQL expression
     */
    private function rename(string $old, string $new): string
    {
        return "JSON_INSERT(JSON_REMOVE(parameter, '$.$old'), '$.$new', JSON_EXTRACT(parameter, '$.$old'))";
    }
}
