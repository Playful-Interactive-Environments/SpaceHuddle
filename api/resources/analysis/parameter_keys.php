<?php

/**
 * Analysis of all keys used in the JSON "parameter" columns (input for the v2 migration mapping).
 *
 * Usage:
 *   php resources/analysis/parameter_keys.php [database] [host] [user] [password] > keys.md
 *
 * Output: markdown table per source table, grouped by task type / module name,
 * with the number of rows in which each key path occurs and an example value.
 */

$database = $argv[1] ?? "spacehuddle";
$host = $argv[2] ?? "localhost";
$user = $argv[3] ?? "root";
$password = $argv[4] ?? "";

$pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// group expression per table: which feature does the row belong to?
$moduleOfTask = "(SELECT CONCAT(t.task_type, '/', COALESCE(GROUP_CONCAT(DISTINCT m.module_name ORDER BY m.module_name), '-'))
    FROM task t LEFT JOIN module m ON m.task_id = t.id WHERE t.id = %s)";
$sources = [
    "task" => sprintf($moduleOfTask, "x.id"),
    "module" => "(SELECT CONCAT(t.task_type, '/', x.module_name) FROM task t WHERE t.id = x.task_id)",
    "idea" => sprintf($moduleOfTask, "x.task_id"),
    "vote" => sprintf($moduleOfTask, "x.task_id"),
    "task_participant_state" => sprintf($moduleOfTask, "x.task_id"),
    "task_participant_iteration" => sprintf($moduleOfTask, "x.task_id"),
    "task_participant_iteration_step" => sprintf($moduleOfTask, "x.task_id"),
    "participant" => "'-'",
    "user" => "'-'",
    "session" => "'-'",
];

/**
 * Collect key paths of a decoded JSON value.
 * @param mixed $value
 * @param string $path
 * @param array<string, mixed> $result path => example value
 * @param int $depth
 */
function collectPaths(mixed $value, string $path, array &$result, int $depth = 0): void
{
    if (is_array($value) && $depth < 4) {
        $isList = array_is_list($value);
        if ($isList) {
            foreach (array_slice($value, 0, 20) as $item) {
                collectPaths($item, $path . "[]", $result, $depth + 1);
            }
            if (count($value) === 0) {
                $result[$path . "[]"] ??= "(empty)";
            }
            return;
        }
        foreach ($value as $key => $item) {
            // ids / dynamic keys (uuid or numeric) are summarised
            $name = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-/i', (string)$key) ? "{uuid}"
                : (is_numeric($key) ? "{n}" : (string)$key);
            collectPaths($item, $path === "" ? $name : "$path.$name", $result, $depth + 1);
        }
        return;
    }
    if (!array_key_exists($path, $result)) {
        $example = is_scalar($value) || $value === null ? json_encode($value) : "{" . "...}";
        $result[$path] = mb_strimwidth((string)$example, 0, 40, "…");
    }
}

echo "# Parameter keys in database `$database`\n\n";
echo "Generated " . date("Y-m-d H:i") . " by resources/analysis/parameter_keys.php\n";

foreach ($sources as $table => $groupExpr) {
    $columns = $pdo->query("SHOW COLUMNS FROM `$table` LIKE 'parameter'")->fetchAll();
    if (count($columns) === 0) {
        continue;
    }
    $rows = $pdo->query("SELECT $groupExpr AS grp, x.parameter FROM `$table` x WHERE x.parameter IS NOT NULL")->fetchAll();

    $stats = []; // group => path => [count, example]
    $rowCount = [];
    foreach ($rows as $row) {
        $group = $row["grp"] ?? "(orphan)";
        $rowCount[$group] = ($rowCount[$group] ?? 0) + 1;
        $decoded = json_decode((string)$row["parameter"], true);
        $paths = [];
        collectPaths($decoded, "", $paths);
        foreach ($paths as $path => $example) {
            $path = $path === "" ? "(scalar)" : $path;
            $stats[$group][$path][0] = ($stats[$group][$path][0] ?? 0) + 1;
            $stats[$group][$path][1] ??= $example;
        }
    }

    echo "\n## $table (" . count($rows) . " rows with parameter)\n";
    ksort($stats);
    foreach ($stats as $group => $paths) {
        ksort($paths);
        echo "\n### $group ({$rowCount[$group]} rows)\n\n| key path | rows | example |\n|---|---:|---|\n";
        foreach ($paths as $path => [$count, $example]) {
            $example = str_replace("|", "\\|", (string)$example);
            echo "| `$path` | $count | `$example` |\n";
        }
    }
}
