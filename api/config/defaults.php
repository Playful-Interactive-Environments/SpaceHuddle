<?php

// Configure defaults for the whole application.

// Error reporting
error_reporting(0);
ini_set("display_errors", "0");

// Timezone
date_default_timezone_set("Europe/Berlin");

// Settings
$settings = [];

// Path settings
$settings["root"] = dirname(__DIR__);
$settings["temp"] = $settings["root"] . "/tmp";
$settings["public"] = $settings["root"] . "/public";
$settings["template"] = $settings["root"] . "/templates";

// Error handler
$settings["error"] = [
    // Should be set to false in production
    "display_error_details" => true,
    // Should be set to false for unit tests
    "log_errors" => true,
    // Display error details in error log
    "log_error_details" => true,
];

// Logger settings
$settings["logger"] = [
    "name" => "app",
    "path" => $settings["root"] . "/logs",
    "filename" => "app.log",
    "level" => \Monolog\Logger::DEBUG,
    "file_permission" => 0775,
];

// Database settings
$settings["db"] = [
    "driver" => \Cake\Database\Driver\Mysql::class,
    "host" => "localhost",
    "encoding" => "utf8mb4",
    "collation" => "utf8mb4_unicode_ci",
    // Enable identifier quoting
    "quoteIdentifiers" => true,
    // Set to null to use MySQL servers timezone
    "timezone" => null,
    // Disable meta data cache
    "cacheMetadata" => false,
    // Disable query logging
    "log" => false,
    // PDO options
    "flags" => [
        // Turn off persistent connections
        PDO::ATTR_PERSISTENT => false,
        // Enable exceptions
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        // Emulate prepared statements
        PDO::ATTR_EMULATE_PREPARES => true,
        // Set default fetch mode to array
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Convert numeric values to strings when fetching.
        // Since PHP 8.1 integers and floats in result sets will be returned using native PHP types.
        // This option restores the previous behavior.
        PDO::ATTR_STRINGIFY_FETCHES => true,
    ],
];

// Doctrine migrations settings
// Usage: php bin/console doctrine:migrations:migrate
// The database connection is taken from $settings["db"].
$settings["migrations"] = [
    "table_storage" => [
        "table_name" => "doctrine_migration_versions",
        "version_column_name" => "version",
        "version_column_length" => 191,
        "executed_at_column_name" => "executed_at",
        "execution_time_column_name" => "execution_time",
    ],
    "migrations_paths" => [
        "App\\Migrations" => __DIR__ . "/../migrations",
    ],
    "all_or_nothing" => false,
    "transactional" => false,
    "check_database_platform" => true,
    "organize_migrations" => "none",
];

// JWT settings
$settings["jwt"] = [
    // The issuer name
    "issuer" => "localhost",
    // Max lifetime in seconds
    "lifetime" => 86400
];

// Console commands
$settings["commands"] = [
    \App\Console\SchemaDumpCommand::class,
];

return $settings;
