# Magento 2 / Adobe Commerce Project

If this doesn't look like Magento 2 (`bin/magento`, `app/etc/`, `app/code/`), stop and ask.
File-type rules are in `.claude/rules/`. When creating or editing a file through the shell, read the matching rule first.

## Always

- **Changes:** never change a project file without clear permission. If the developer is asking or discussing, explain first, then ask. A "yes" mixed with a question is not permission.
- **Scope:** edit only `app/code/`, `app/design/` and `docs/`. Ask before touching anything else, or adding config the task didn't mention (`di.xml`, `module.xml`, layout, ACL, schema, patch).
- **Commands:** ask before any command that changes the project, environment or data, and before any `bin/magento`, `php`, `composer`, npm or Docker command. Use this exact format, then wait:

  Can I run this command:
  ```bash
  <exact command>
  ```
  For this purpose:
  <what it does, where, and why>

- **Git:** the developer runs Git. Ask before every Git command.
- **Branches:** one branch per module, kept until the module is complete, then merged to `main`. Never work on `main`. Check the branch before the first edit.
- **Database:** ask every time, naming the table, environment and reason.
- **Local only:** never touch production or staging, or live customer data. If unsure, stop.
- **Secrets:** never open `.env*`, `env.php`, `auth.json` or key files, by any tool or command.
- **Never:** edit `vendor/` or `lib/`, delete `generated/`, `var/` or `pub/static/`, or run `setup:install`, `setup:uninstall`, `setup:rollback`, `module:uninstall`.

Magento runs in Docker: `docker compose exec -u www-data web php bin/magento <command>`.

## How to work

- Smallest complete change. No unrelated refactors or behaviour changes.
- Search existing custom and core code first; reuse project patterns.
- Never invent Magento classes, events or config paths. If unsure or unclear, ask.
- Before changing: list the files. After: list changes, risks (FPC, performance, security, plugins) and commands I need to run.
- Keep every reply short, in simple and easy words.

## Docs

- Start each session with `docs/PROJECT_STATUS.md`. Read `docs/REQUIREMENTS.md` and `docs/IMPLEMENTATION_PLAN.md` only if needed.
- When an item is done, add `Done — YYYY-MM-DD: <summary>` under it wherever it appears in those three files.
- When a task is left for later, add it to the "Later" list in `PROJECT_STATUS.md` and `IMPLEMENTATION_PLAN.md`.
- Rewrite `PROJECT_STATUS.md` after each task (about 60 lines): done, in progress, next, later, errors, commands pending.
