<?php

use DI\ContainerBuilder;
use Slim\App;

require_once __DIR__ . "/../vendor/autoload.php";

$containerBuilder = new ContainerBuilder();

// Add container definitions
$containerBuilder->addDefinitions(__DIR__ . "/container.php");

// Build PHP-DI Container instance
$container = $containerBuilder->build();

// Create App instance
$app = $container->get(App::class);

// Register routes
(require __DIR__ . "/routes.php")($app);

// Register middleware
(require __DIR__ . "/middleware.php")($app);

// Never echo PHP notices, warnings or deprecations into HTTP responses, as this would corrupt
// the JSON payload. Write them to the PHP error log in the logs directory instead.
// (Applied after the settings were loaded, because environment files may enable display_errors.)
if (PHP_SAPI !== "cli") {
    $loggerSettings = $container->get("settings")["logger"] ?? [];
    ini_set("display_errors", "0");
    ini_set("log_errors", "1");
    if (isset($loggerSettings["path"]) && is_dir($loggerSettings["path"])) {
        ini_set("error_log", $loggerSettings["path"] . "/php_error.log");
    }
}

return $app;
