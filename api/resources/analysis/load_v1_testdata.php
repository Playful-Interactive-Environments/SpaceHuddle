<?php

/**
 * Rebuilds a v1 test database for migration tests from an existing v1 data source.
 *
 * - drops and recreates the target database
 * - creates the v1 baseline schema (migrations/sql/Version20260101000000_Baseline.sql)
 *   and registers the baseline as executed
 * - copies all rows of the source database, matched by column name
 *   (so older data states, e.g. from 2024, can be used as well; missing columns get their default)
 *
 * Usage:
 *   php resources/analysis/load_v1_testdata.php <sourceDb> [targetDb=spacehuddle_migtest] [host] [user] [password]
 * Then:
 *   php bin/console --env=migtest doctrine:migrations:migrate
 */

require __DIR__ . "/../../vendor/autoload.php";

use App\Database\Migration\SqlScriptTrait;

$force = in_array("--force", $argv, true);
$argv = array_values(array_filter($argv, fn($a) => $a !== "--force"));
$source = $argv[1] ?? null;
$target = $argv[2] ?? "spacehuddle_migtest";
$host = $argv[3] ?? "localhost";
$user = $argv[4] ?? "root";
$password = $argv[5] ?? "";

if (!$source || $source === $target || !preg_match('/^\w+$/', $source . $target)) {
    fwrite(STDERR, "Usage: php resources/analysis/load_v1_testdata.php <sourceDb> [targetDb]\n");
    exit(1);
}
if (!$force && in_array($target, ["spacehuddle"], true)) {
    fwrite(STDERR, "Refusing to overwrite database '$target' (use --force).\n");
    exit(1);
}

$pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

echo "Recreating database $target ...\n";
$pdo->exec("DROP DATABASE IF EXISTS `$target`");
$pdo->exec("CREATE DATABASE `$target` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$target`");

$helper = new class {
    use SqlScriptTrait;

    private function addSql(string $sql): void
    {
    }
};
$statements = $helper::splitSql((string)file_get_contents(__DIR__ . "/../../migrations/sql/Version20260101000000_Baseline.sql"));
foreach ($statements as $statement) {
    $pdo->exec($statement);
}
echo count($statements) . " baseline statements executed.\n";

$pdo->exec("CREATE TABLE doctrine_migration_versions (version VARCHAR(191) NOT NULL PRIMARY KEY,
    executed_at DATETIME DEFAULT NULL, execution_time INT DEFAULT NULL)");
$pdo->exec("INSERT INTO doctrine_migration_versions VALUES ('App\\\\Migrations\\\\Version20260101000000_Baseline', NOW(), 0)");

$tables = $pdo->query("SELECT s.table_name AS name,
        GROUP_CONCAT(CONCAT('`', s.column_name, '`') ORDER BY s.ordinal_position) AS cols
    FROM information_schema.columns s
    JOIN information_schema.tables ts ON ts.table_schema = s.table_schema AND ts.table_name = s.table_name
        AND ts.table_type = 'BASE TABLE'
    JOIN information_schema.columns d ON d.table_schema = " . $pdo->quote($target) . "
        AND d.table_name = s.table_name AND d.column_name = s.column_name
    WHERE s.table_schema = " . $pdo->quote($source) . "
    GROUP BY s.table_name")->fetchAll();

$pdo->exec("SET foreign_key_checks = 0");
foreach ($tables as $table) {
    $count = $pdo->exec("INSERT INTO `$target`.`{$table["name"]}` ({$table["cols"]})
        SELECT {$table["cols"]} FROM `$source`.`{$table["name"]}`");
    printf("  %-35s %7d rows\n", $table["name"], $count);
}
$pdo->exec("SET foreign_key_checks = 1");
echo "Done. Next: php bin/console --env=migtest doctrine:migrations:migrate\n";
