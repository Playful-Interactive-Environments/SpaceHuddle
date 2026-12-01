<?php

declare(strict_types=1);

namespace App\Migrations;

use App\Database\Migration\SqlScriptTrait;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Baseline: database schema v1 (state of resources/schema/schema.sql before the v2.0 refactoring).
 *
 * Existing databases already contain this schema. In that case the migration is skipped
 * and only registered as executed. Empty databases get the complete v1 schema,
 * so that all following v2 migrations can be applied in the same way everywhere.
 */
final class Version20260101000000_Baseline extends AbstractMigration
{
    use SqlScriptTrait;

    public function getDescription(): string
    {
        return "Baseline: SpaceHuddle database schema v1";
    }

    public function up(Schema $schema): void
    {
        // Note: skipIf() would not register the version as executed, so an empty up() is used instead.
        if ($schema->hasTable("session") && $schema->hasTable("task") && $schema->hasTable("idea")) {
            $this->write("Schema v1 already exists - baseline is only registered as executed.");
            return;
        }

        $this->addSqlFile(__DIR__ . "/sql/Version20260101000000_Baseline.sql");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException("The baseline schema can not be removed by a migration.");
    }
}
