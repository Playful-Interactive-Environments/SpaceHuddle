<?php

// Migration tests with v1 data (php bin/console --env=migtest doctrine:migrations:migrate)
// The database is rebuilt by resources/analysis/load_v1_testdata.php.

$settings["error"]["display_error_details"] = true;
error_reporting(E_ALL);
ini_set("display_errors", "1");

$settings["db"]["database"] = "spacehuddle_migtest";
$settings["db"]["host"] = $settings["db"]["host"] ?? "localhost";
$settings["db"]["username"] = $settings["db"]["username"] ?? "root";
$settings["db"]["password"] = $settings["db"]["password"] ?? "";
