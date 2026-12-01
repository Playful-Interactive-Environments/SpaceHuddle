# Database migrations (Doctrine Migrations)

All database changes are stored as migrations in this folder and applied with:

```
php bin/console doctrine:migrations:migrate
```

Other useful commands:

| Command | Purpose |
|---|---|
| `php bin/console doctrine:migrations:status` | Shows the current version and pending migrations |
| `php bin/console doctrine:migrations:list` | Lists all migrations and whether they were executed |
| `php bin/console doctrine:migrations:generate` | Creates an empty migration class |
| `php bin/console --env=test doctrine:migrations:migrate` | Migrates the test database (`config/local.test.php`) |

The connection is taken from `$settings["db"]` (`config/env.php`, or `config/local.<env>.php` with `--env=<env>`).
Executed versions are stored in the table `doctrine_migration_versions`.

## Conventions

- **Every schema change is a new migration.** That includes views (`CREATE OR REPLACE VIEW`).
  Never change a migration that has already been executed on a server.
- Class name `VersionYYYYMMDDHHMMSS_ShortName`, namespace `App\Migrations`.
- Larger SQL scripts go to `sql/<ClassName>.sql` and are loaded with `App\Database\Migration\SqlScriptTrait::addSqlFile()`.
- MariaDB does not roll back DDL statements. **Always back up the database (`mysqldump`) before migrating a production system.**
- `resources/schema/schema.sql` is only documentation. It can be regenerated with `php bin/console schema-dump`.

## Baseline

`Version20260101000000_Baseline` represents the v1 schema (state before the v2.0 refactoring).

- On an **existing** database it executes nothing and is only registered as executed.
- On an **empty** database it creates the complete v1 schema.

## v2.0 migration (schema v1 → v2)

| Migration | What it does |
|---|---|
| `Version20260102000000_V2Rename` | drops the v1 views, renames all v1 tables to `v1_*` |
| `Version20260102000100_V2Schema` | creates schema v2 (`sql/Version20260102000100_V2Schema.sql`) |
| `Version20260102000200_V2Data` | migrates all data (`sql/Version20260102000200_V2Data.sql`), mapping in `MAPPING.md` |

- `V2Data` checks after the run that every v1 row has a target (v2 table or `migration_leftover`) and aborts
  otherwise. An aborted run can simply be started again.
- The `v1_*` tables stay as archive. They are removed by a later migration (`V2DropLegacy`) after the migration
  was accepted on the production system.
- `V2Data` drops the foreign keys of the `v1_*` tables and converts them to `utf8mb4_unicode_ci`.
  A rollback with `doctrine:migrations:migrate <Baseline>` restores the v1 tables and views (without foreign keys).
  **The intended rollback on a server is the database dump.**

Test with the local copy of v1 data:

```
php resources/analysis/load_v1_testdata.php spacehuddle_v1data
php bin/console --env=migtest doctrine:migrations:migrate
```

## Tests

`composer test` (or `vendor/bin/phpunit`) rebuilds the test database `spacehuddle_test` (`config/local.test.php`)
with these migrations before every run (`tests/bootstrap.php`). Mails are not sent in tests (null transport).

- `SKIP_DB_REBUILD=1 vendor/bin/phpunit ...` keeps the existing test database (e.g. to look at the data of a run).
- `tests/Debug/RequestDebugTest.php` is a developer helper outside the suite that executes requests from a JSON file
  and prints the responses (see the comment in the file).
- The migration test with v1 data uses its own database `spacehuddle_migtest` (`config/local.migtest.php`).
