# SpaceHuddle

Game assisted brainstorming. `api/` is the REST API (Slim 4, PHP ≥ 8.2, MySQL/MariaDB),
`frontend/` the Vue 3 + Vite client for moderators, participants and the public screen.
Area rules: `api/CLAUDE.md`, `frontend/CLAUDE.md`.

## General coding guidelines (whole repo)

- **Language: English.** All code (identifiers, comments, log and error messages for developers,
  commit messages) and all Markdown files (READMEs, CLAUDE.md, docs) are written in English.
  Only texts shown to users are translated (via the locale / translation files).
- **Plans are personal.** Working plans Claude writes for the user (e.g.
  `frontend/docs/FRONTEND_PLAN.md`) are named `<TOPIC>_PLAN.md`, may be written in German and
  are never committed (`*_PLAN.md` in `.gitignore`). Rules and documentation for the team do
  not go into plans but into CLAUDE.md or `docs/`.
- **File and folder names in English** too (code, docs, images, ...). Language suffixes of
  translation files (`de.json`) are fine.
- **Comments only where they add value** (the why, a domain rule, something not obvious),
  not where the code explains itself.
- **Immediate feedback on every backend call.** The user must never wonder whether a click
  worked while the frontend waits for the server (details in `frontend/CLAUDE.md`).
- **Help and tutorials follow the features.** When a feature is added or changed, the texts
  that explain it are updated in the same change, in all languages (details in
  `frontend/CLAUDE.md`, section "Help and tutorials").
- **"Everywhere" requests become rules.** When the user asks for something to be done
  everywhere (in all views, components, files, ...), do it and then ask whether it should also
  apply to all future work and be added to the matching CLAUDE.md as a rule.
- **No commits.** Never run `git commit` (or amend, rebase, push); the user commits. Suggest a
  commit message when a change is done.
- Install new packages (Composer, npm) only after asking.

## Secret and environment files (whole repo)

These files hold secrets or machine specific settings. They must **never be read, edited,
created or deleted**, not even through the shell (`cat`, `type`, `Get-Content`, `sed`, `rm`,
`git show`, ...). They are maintained by hand only:

- frontend: `.env`, `.env.local`, `.env.production`, `.env.*` (all except `.env.example`)
- api: `config/env.php` (also `../env.php` outside the project), `config/local.dev.php`,
  `config/local.all.php`, `config/local.prod*.php`, `public/.env`
- keys: `api/resources/keys/*` (`private.pem`, `public.pem`) and any `*.pem`, `*.key`, `*.p12`

Templates are the exception and may be read and edited: `frontend/.env.example` and
`api/config/env.example.php`. New, changed or removed settings are entered there (with a short
description and default value); a human copies them into the real files.
`api/config/local.test.php` and `api/config/local.migtest.php` are in git, contain no secrets
and may be read.

The lock is enforced by `.claude/settings.json` (deny rules) and the hook
`.claude/hooks/protect-env.mjs`. Do not work around it. All secret files are listed in the
`.gitignore` files.
