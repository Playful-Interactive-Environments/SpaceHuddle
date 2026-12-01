<?php

// Test environment (phpunit, APP_ENV=test) and migration tests (php bin/console --env=test ...)

// Error reporting
$settings["error"]["display_error_details"] = true;
error_reporting(E_ALL);
ini_set("display_errors", "1");

// Separate database for tests - it will be emptied and rebuilt by the tests.
$settings["db"]["database"] = "spacehuddle_test";
$settings["db"]["host"] = $settings["db"]["host"] ?? "localhost";
$settings["db"]["username"] = $settings["db"]["username"] ?? "root";
$settings["db"]["password"] = $settings["db"]["password"] ?? "";

// Never send real mails from tests (Symfony null transport)
$settings["smtp"] = [
    "type" => "null",
    "host" => "null",
    "port" => "0",
    "username" => "test",
    "password" => "test",
];
