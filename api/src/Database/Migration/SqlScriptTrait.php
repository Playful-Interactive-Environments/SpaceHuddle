<?php

namespace App\Database\Migration;

use RuntimeException;

/**
 * Helper for Doctrine migrations that execute plain SQL scripts
 * (e.g. phpMyAdmin dumps with CREATE TABLE / CREATE VIEW statements).
 * Must be used in a class derived from Doctrine\Migrations\AbstractMigration.
 */
trait SqlScriptTrait
{
    /**
     * Queue all statements of an SQL file for execution.
     * @param string $fileName Path of the SQL file.
     * @return void
     */
    protected function addSqlFile(string $fileName): void
    {
        if (!is_file($fileName)) {
            throw new RuntimeException("SQL script not found: $fileName");
        }
        foreach (self::splitSql((string)file_get_contents($fileName)) as $statement) {
            $this->addSql($statement);
        }
    }

    /**
     * Split an SQL script into single statements.
     * Respects quoted strings, identifiers and comments. DELIMITER is not supported.
     * @param string $sql SQL script.
     * @return string[] Statements without trailing semicolon.
     */
    public static function splitSql(string $sql): array
    {
        $statements = [];
        $current = "";
        $length = strlen($sql);
        $quote = null;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : "";

            if ($quote !== null) {
                $current .= $char;
                if ($char === "\\" && $quote !== "`") {
                    $current .= $next;
                    $i++;
                } elseif ($char === $quote) {
                    if ($next === $quote) {
                        $current .= $next;
                        $i++;
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }

            // line comments: "-- " and "#"
            if (($char === "-" && $next === "-") || $char === "#") {
                $end = strpos($sql, "\n", $i);
                $i = $end === false ? $length : $end;
                $current .= "\n";
                continue;
            }

            // block comments (executable /*! ... */ comments are skipped as well)
            if ($char === "/" && $next === "*") {
                $end = strpos($sql, "*/", $i + 2);
                $i = $end === false ? $length : $end + 1;
                continue;
            }

            if ($char === "'" || $char === '"' || $char === "`") {
                $quote = $char;
                $current .= $char;
                continue;
            }

            if ($char === ";") {
                if (trim($current) !== "") {
                    $statements[] = trim($current);
                }
                $current = "";
                continue;
            }

            $current .= $char;
        }

        if (trim($current) !== "") {
            $statements[] = trim($current);
        }

        return $statements;
    }
}
