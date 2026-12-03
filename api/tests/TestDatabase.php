<?php

namespace App\Test;

/**
 * Rebuilds the test database (config/local.test.php) with the Doctrine migrations.
 */
final class TestDatabase
{
    private static bool $rebuilt = false;

    /**
     * Rebuild the database unless this already happened in the current test run.
     */
    public static function rebuildOnce(): void
    {
        if (!self::$rebuilt && !getenv("SKIP_DB_REBUILD")) {
            self::rebuild();
        }
    }

    /**
     * Drop and recreate the test database and run all migrations.
     *
     * @return void
     */
    public static function rebuild(): void
    {
        self::$rebuilt = true;
        $previousEnv = $_ENV["APP_ENV"] ?? null;
        $_ENV["APP_ENV"] = "test";
        $settings = require __DIR__ . "/../config/settings.php";
        if ($previousEnv !== null) {
            $_ENV["APP_ENV"] = $previousEnv;
        }
        $db = $settings["db"];

        if ($db["database"] === "spacehuddle" || !str_contains($db["database"], "test")) {
            throw new \RuntimeException("Refusing to rebuild database '{$db["database"]}' for tests.");
        }

        $pdo = new \PDO("mysql:host={$db["host"]};charset=utf8mb4", $db["username"], $db["password"] ?? "", [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec("DROP DATABASE IF EXISTS `{$db["database"]}`");
        $pdo->exec("CREATE DATABASE `{$db["database"]}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $console = escapeshellarg(PHP_BINARY) . " " . escapeshellarg(__DIR__ . "/../bin/console");
        exec("$console --env=test doctrine:migrations:migrate --no-interaction 2>&1", $output, $exitCode);
        if ($exitCode !== 0) {
            throw new \RuntimeException("Test database migration failed:\n" . implode("\n", $output));
        }
    }
}
