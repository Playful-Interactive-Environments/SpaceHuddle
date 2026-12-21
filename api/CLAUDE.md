# API – Coding Guidelines

REST API on Slim 4 (PHP ≥ 8.2) with PHP-DI, CakePHP Database/Validation, Doctrine Migrations,
Casbin (authorisation), lcobucci/jwt, Monolog, Symfony Mailer and swagger-php. The general
guidelines of `../CLAUDE.md` (English only, secret files, no commits) apply here as well.
Setup: `../README.md`; migrations: `migrations/README.md`.

## Platform

- Runs on **Apache + PHP + MySQL/MariaDB** (tested with MariaDB 10.4). Code and migrations must
  work on MySQL/MariaDB; tests run against the MySQL database `spacehuddle_test`
  (`config/local.test.php`), which the tests empty and rebuild.
- No further services (no Redis, no message queue, no Node on the server).
- Install new Composer packages only after asking.

## Configuration

- Settings: `config/defaults.php` (defaults, in git) is overwritten by `config/env.php` (secrets
  and machine specific values, never read or edited, see `../CLAUDE.md`) and, if `APP_ENV` is
  set, by `config/local.<env>.php`.
- **All keys and secrets** (JWT keys, database and SMTP credentials, ...) belong in `env.php`
  or `resources/keys/`, never in code, `defaults.php` or git.
- **Everything that can differ between development and production** (base URL, frontend paths,
  sender address, application name, CORS origins, ...) is a setting with a default in
  `defaults.php`. New, changed or removed settings are entered in `config/env.example.php`
  (short comment, example value).

## Scope (keep the API lean)

- Implement **only what the frontend uses** (or what the user explicitly asks for). Remove
  endpoints, services and columns that are no longer used (and the matching frontend service
  functions, see `../frontend/CLAUDE.md`).
- The API is responsible for: database access, authentication and authorisation, the change
  feed (`public/sync.php`, `Sync` action), import, export, preparing statistics, sending
  e-mails, logging.
- The frontend is responsible for the module logic, rules, flows and static content (texts,
  images, module configuration). The API stores at most keys and parameters referencing them.
- **Translations**: the frontend translates everything it shows. The API returns **error
  codes / translation keys** (see "Errors"), never translated texts, and the database has no
  language columns for UI texts. Exception: texts that **only the API produces and delivers**
  (e-mails) are translated in the API in the user's language (`user.language`, de and en).
  Today the mail texts are English only; when a mail is added or changed, translate it.

## Architecture (Action – Domain – Repository)

- Routes in `config/routes.php`, all under `/api` (moderator, participant and unauthorised
  groups as today). JSON only.
- `src/Action/<Entity>/<Entity><Verb>Action.php` stay thin: read the request, call one domain
  service, render through the responder. No SQL and no business rules in actions.
- `src/Domain/<Entity>/`: `Data/` (data objects, read via `ArrayReader`), `Service/`
  (one use case per class: `<Entity>Creator`, `Reader`, `SingleReader`, `Updater`, `Deleter`,
  `Cloner`, `Validator`), `Repository/` (database access with the CakePHP query builder),
  `Type/` (enums). Reuse the traits in `src/Domain/Base/` instead of writing the same code again.
- Input is validated in the entity's `Validator` (CakePHP Validation); never trust raw request
  data in services or repositories.
- Classes `final` where possible, constructor injection, typed properties, `readonly` where
  possible.

## Errors

- Errors go through the error handlers in `src/Handler/`: an HTTP status, an error code /
  translation key and no internal details (stack traces, SQL, paths) to the outside.
  `display_error_details` is off in production.
- Validation errors list each violation with `field` and `message` (a translation key the
  frontend maps under `error.api.*`). A new error key needs its translation in the frontend
  locales (de and en).

## REST API documentation

- Every endpoint has swagger-php attributes/annotations (summary, parameters, request body, all
  responses incl. error codes). The documentation is generated from them at runtime
  (`/api/docs/v1`, `src/Action/OpenApi/Version1DocAction.php`); check it there after a change.
- **CORS** only for the configured frontend origins; never `*` for the API.

## Security

- Every endpoint requires a login (moderator JWT or participant token) unless it is part of
  logging in, registering, joining or resetting a password.
- **Authorisation with Casbin**: every new route gets its rules in `resources/auth/policy.csv`
  (model: `resources/auth/model.conf`); access to data is additionally checked in the
  repository (`AuthorisationTrait`, session roles) – users only reach their own sessions or
  sessions shared with them.
- Passwords: hashed with Argon2id (`sodium`), never stored or logged in plain text.
- Sensitive user content is encrypted at rest where needed (`EncryptTrait`); logs contain
  keys/ids, never content, and IP addresses only as hash.
- `resources/analysis/output/` may contain session content: never commit, share or quote it.
- **E-mails must pass spam filters**: all mails go through `MailTrait` (one layout, same
  headers); a neutral subject (no codes, capitals, `!`, "urgent", "free", ...), a calm factual
  tone, the reason why the recipient gets the mail and a sign-off. Links only where the mail
  needs them (confirm, invite, reset password) and as a single button plus the plain URL, no
  tracking, no external images, no attachments.

## Database

- **Structure changes only via Doctrine migrations** (`migrations/`), one migration per change,
  written for MySQL/MariaDB, following `migrations/README.md` (naming, `sql/` scripts, views).
  Never change a migration that has already been executed on a server.
- `doctrine:migrations:migrate` changes a database: run it only after asking, and never on the
  local development database without asking. Testing a migration: `--env=test` or
  `--env=migtest` (rebuilt by `resources/analysis/load_v1_testdata.php`).
- Table names: one English word where possible (`idea`, `vote`); otherwise words separated by
  `_` (`session_role`). Column names in `snake_case`; no language-specific columns.
- `resources/schema/schema.sql` is documentation only; regenerate it with
  `composer schema:dump` after a schema change.

## Code style

- Comments only where they add value (why, not what); PHPDoc only where it adds type
  information PHPStan needs (array shapes, generics) or explains something.
- PHPStan level 6 (`composer phpstan`), PHP-CS-Fixer (`composer cs:check`, `.cs.php`) and
  PHP_CodeSniffer (`composer sniffer:check`, `phpcs.xml`) must pass. Fix style with
  `composer cs:fix` / `composer sniffer:fix`.

## Tests

- **Every REST endpoint has a test** in `tests/TestCase/Action/Action<NN><Area>/`, covering
  success, missing login / foreign data (401/403) and validation errors. Use the traits in
  `tests/Traits/` (`ApiTestTrait`, `UserTestTrait`, `ParticipantTestTrait`, ...).
- Other logic worth testing (encryption, ordering, rules, statistics) gets unit tests.
- Tests are kept **up to date**: when the database or an endpoint changes, adapt and extend the
  tests in the same change.
- A task is only done when `composer test`, `composer phpstan`, `composer cs:check` and
  `composer sniffer:check` pass.
