<?php

/**
 * PHPUnit bootstrap: rebuilds the test database (config/local.test.php) with the Doctrine migrations,
 * so that every test run starts with an empty database in the current schema.
 * Set SKIP_DB_REBUILD=1 to keep the existing test database.
 */

require_once __DIR__ . "/../vendor/autoload.php";

\App\Test\TestDatabase::rebuildOnce();
