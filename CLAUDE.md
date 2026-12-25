# AI Assistant Instructions — Magento 2

This project is a **Magento 2 / Adobe Commerce** project (PHP, modules, DI, layout XML, PHTML, RequireJS/Knockout or Hyvä, GraphQL/REST).

If the current folder does not look like a Magento 2 project (no `bin/magento`, `app/etc/`, `app/code/`, `app/design/`, `registration.php`), stop and ask.

---

## Project Docs (read in this order, only what the task needs)

1. `CLAUDE.md` — rules (this file).
2. `docs/REQUIREMENTS.md` — business requirements.
3. `docs/IMPLEMENTATION_PLAN.md` — phases, module order, pending tasks.
4. `docs/PROJECT_STATUS.md` — current state. Read this first at the start of every session.

### Keep the docs updated

When a requirement, step, or task is completed:

* Add a short note **directly below that item** in the relevant file: `Done — <YYYY-MM-DD>: <one-line summary>`.
* Do this in `docs/REQUIREMENTS.md`, `docs/IMPLEMENTATION_PLAN.md`, and `docs/PROJECT_STATUS.md` wherever the item appears.
* `docs/PROJECT_STATUS.md` must always show: completed, in progress, next task, open errors, and commands the user still needs to run. Rewrite it at the end of each task; keep it under about 60 lines.
* Update only the item that changed. Do not rewrite or reformat the rest of the file.

---

## Target Files

<paths>

Only modify files explicitly included in the provided target scope.

Do not modify unrelated files.

If an additional file is required to correctly implement the task (for example `di.xml`, `module.xml`, `events.xml`, `routes.xml`, `acl.xml`, `system.xml`, `webapi.xml`, `db_schema.xml`, layout XML, or a patch), stop and ask for permission before editing or creating it.

---

## General Rules

* Keep code clean, fast, scalable, and maintainable.
* Preserve existing functionality.
* Do not introduce breaking changes unless explicitly requested.
* Avoid duplicate code.
* Avoid unnecessary abstractions.
* Reuse existing project patterns and functionality where appropriate.
* Do not introduce a new architecture when an existing project or core Magento pattern already solves the problem.
* Do not refactor unrelated code.
* Do not change existing behaviour outside the requested task.
* Keep the implementation as small as possible while fully satisfying the task.
* Consider race conditions where concurrent requests can affect data integrity (stock, orders, quotes, counters).
* Implement `try-catch` only where a real failure can reasonably occur (repository save/load, external API calls, file I/O) and handling it provides value.
* Do not wrap normal code in unnecessary `try-catch` blocks.
* Never silently swallow exceptions; log with `Psr\Log\LoggerInterface` and context.
* Omit comments when the code is self-explanatory.
* Add comments only when they explain genuinely non-obvious business logic or technical reasoning.
* Validate user-controlled input at system boundaries.
* Use strict types (`declare(strict_types=1);`) and type hints where the project does so.
* Follow PSR-12 and Magento Coding Standard.
* Never hardcode store IDs, website IDs, URLs, credentials, or environment-specific values; use system configuration (`ScopeConfigInterface`).
* Do not invent Magento classes, interfaces, events, or configuration paths. If unsure something exists, say so and ask.

Before creating a new module, class, plugin, observer, helper, service, repository, block, view model, or UI component:

1. Search the relevant existing code (custom modules and core).
2. Determine whether the required functionality already exists.
3. Reuse existing functionality where appropriate.
4. Create something new only when necessary.

---

## Architecture & Extensibility

* **Never** modify core files in `vendor/` or `lib/`.
* Put custom code in `app/code/<Vendor>/<Module>/` following the existing vendor namespace and module structure.
* Customise behaviour in this order of preference: **Plugins (interceptors) → Observers (events) → Preferences**. Use preferences only when there is no alternative.
* Prefer `before` / `after` plugins over `around` plugins.
* Plugins cannot be used on `final` classes/methods, `__construct`, static or non-public methods — choose another approach.
* Use **constructor Dependency Injection**. Never use `ObjectManager` directly in application code.
* Inject interfaces, not concrete classes, where an interface exists.
* Use Service Contracts / Repositories (`*RepositoryInterface`, `SearchCriteriaBuilder`) instead of deprecated `Model::load()` / `Model::save()` where the project follows that pattern.
* Use Factories for creating non-injectable objects; use Proxies for heavy dependencies that are not always used.
* Use View Models instead of logic-heavy Blocks or Helpers for templates.
* Do not create new `Helper\Data` classes for general logic; use dedicated service classes.
* Use `di.xml` virtual types and arguments instead of duplicating classes.
* Declare module dependencies in `module.xml` (`<sequence>`) and `composer.json` — ask before editing either.

---

## Performance

* Prevent N+1 queries: never load models or call repositories inside loops over collections.
* Use collections with `addFieldToSelect` / `addAttributeToSelect`, `addFieldToFilter`, `setPageSize`, and joins instead of per-record loads.
* Select only required attributes for EAV entities. Never use `addAttributeToSelect('*')` without need.
* Avoid `count()` on unloaded large collections; use `getSize()`.
* Avoid heavy logic in plugins/observers on frequently-called methods or events (e.g. product getters, price calculation, `controller_action_predispatch`).
* Respect Full Page Cache:
  * Do not add `cacheable="false"` to layout XML unless strictly necessary — it disables FPC for the whole page.
  * Use customer-data sections / private content or AJAX for personalised data.
  * Add proper cache tags (`IdentityInterface`) to blocks that render entity data.
* Use message queues, cron jobs, or indexers for heavy or long-running operations.
* Cache expensive computed data using the cache framework where appropriate.

---

## Database

* Use declarative schema (`etc/db_schema.xml` + `etc/db_schema_whitelist.json`) for schema changes.
* Use Data Patches / Schema Patches (`Setup/Patch/Data`, `Setup/Patch/Schema`) instead of legacy `InstallSchema` / `UpgradeSchema` / `InstallData` / `UpgradeData` scripts.
* Make patches idempotent and declare dependencies (`getDependencies()`).
* Never write raw SQL with concatenated input. Use `ResourceConnection` with bound parameters or the `Select` query builder.
* Wrap multi-step writes in transactions (`beginTransaction` / `commit` / `rollBack`) where data integrity requires it.
* Add proper indexes and foreign keys in `db_schema.xml` for new tables.
* Never drop or rename existing columns/tables without explicit permission.

---

## Security

* Escape all output in templates using `$escaper->escapeHtml()`, `escapeHtmlAttr()`, `escapeUrl()`, `escapeJs()`, `escapeCss()`.
* Do not use `$block->escapeHtml()` in new code if the project already uses `$escaper`.
* Validate the form key on all POST actions (CSRF). Implement `HttpPostActionInterface` / `HttpGetActionInterface` on controllers.
* Protect admin controllers with ACL (`const ADMIN_RESOURCE` + `etc/acl.xml`).
* Protect Web API routes with proper ACL resources in `webapi.xml`. Never use `anonymous` unless required.
* Check customer ownership when accessing customer-specific data (orders, addresses, quotes) — prevent IDOR.
* Validate and sanitise all request parameters; cast IDs to `int`.
* Prevent mass assignment: never pass raw request arrays directly into `setData()` / `addData()` on models.
* Never log or expose customer personal data, payment data, or credentials.
* Store secrets in configuration with `backend_model` `Magento\Config\Model\Config\Backend\Encrypted`.
* Respect Content Security Policy (`csp_whitelist.xml`) — ask before adding entries.

---

## Frontend

* Follow the existing theme structure and fallback; override templates/layouts in the custom theme or a custom module, never in `vendor/`.
* Use layout XML (`referenceBlock`, `referenceContainer`, `move`, `remove`) instead of copying whole layout files.
* Copy and override a core template only when necessary; keep overrides minimal.
* Use RequireJS modules, mixins, UI components, and Knockout following existing patterns — or Alpine.js / Tailwind if the project uses **Hyvä**. Do not mix Luma JS into Hyvä themes.
* Use JS mixins instead of overriding entire core JS files.
* Use LESS within the theme's existing structure (`_extend.less`, `_module.less`), or Tailwind for Hyvä.
* Use translatable strings: `__('Text')` in PHP/PHTML, `$t()` in JS, and add entries to `i18n/*.csv` where the project does so.

---

## GraphQL & REST

* Define GraphQL schema in `etc/schema.graphqls` and resolvers implementing `ResolverInterface` / `BatchResolverInterface`.
* Use batch resolvers or data loaders to avoid N+1 queries in GraphQL.
* Validate authorization in resolvers (customer context, `GraphQlAuthorizationException`).
* Define REST APIs through service contract interfaces and `webapi.xml`.

---

## Magento Commands

Never automatically run any `bin/magento` command, including:

```bash
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
bin/magento setup:db:status
bin/magento setup:db-schema:upgrade
bin/magento setup:db-data:upgrade
bin/magento setup:db-declaration:generate-whitelist
bin/magento cache:clean
bin/magento cache:flush
bin/magento cache:enable / cache:disable
bin/magento indexer:reindex
bin/magento indexer:set-mode
bin/magento module:enable / module:disable
bin/magento deploy:mode:set
bin/magento maintenance:enable / maintenance:disable
bin/magento cron:run
bin/magento config:set
bin/magento admin:user:create
bin/magento queue:consumers:start
```

Never run:

```bash
bin/magento setup:uninstall
bin/magento setup:rollback
bin/magento setup:install
bin/magento module:uninstall
```

Never delete `generated/`, `var/`, or `pub/static/` contents automatically.

---

## Safety

### Git

Never execute:

* `git add`
* `git commit`
* `git push`
* `git reset`
* `git clean`
* `git checkout` / `git switch`
* Any other Git command

Do not modify Git state.

If a Git command is required, ask for permission first using the required command-approval format.

---

### Sensitive Files

Never modify the following without explicit permission:

* `app/etc/env.php`
* `app/etc/config.php`
* `composer.json`, `composer.lock`
* `auth.json`
* `.env`, `.env.*`
* `.htaccess`, `pub/.htaccess`
* `nginx.conf`, `nginx.conf.sample`
* `.gitignore`
* `package.json`, `package-lock.json`, `yarn.lock`, `Gruntfile.js`
* `tailwind.config.js` (Hyvä)
* `csp_whitelist.xml`
* `.magento.app.yaml`, `.magento.env.yaml`, `.magento/` (Adobe Commerce Cloud)
* Docker / Warden / DDEV / server configuration
* CI/CD configuration
* Anything in `vendor/`, `lib/`, `generated/`, `pub/static/`, `var/`
* Files containing credentials, tokens, API keys, certificates, or secrets

If one of these files is required, stop and ask for permission before editing it.

---

## Commands and Execution

### Strict Rule

Do not execute any command automatically.

This includes, but is not limited to:

* `bin/magento ...`
* `php ...`
* `composer ...`
* `npm ...`, `npx ...`, `yarn ...`, `grunt ...`
* `git ...`
* `vendor/bin/phpunit`, `vendor/bin/phpcs`, `vendor/bin/phpstan`
* MySQL commands / SQL commands
* `redis-cli`, Elasticsearch / OpenSearch commands
* `warden ...`, `ddev ...`, `docker ...`
* Shell commands that modify the project
* Any database-related command
* Any command that changes project state

Before executing any command, ask for explicit permission.

Use this exact format:

Can I run this command:

```bash
<exact command>
```

For this purpose:

<short description of what the command will do, which environment it targets, and why it is required>

Wait for explicit permission before running it.

### Examples

Can I run this command:

```bash
php -l app/code/Vendor/Module/Model/Example.php
```

For this purpose:

Check the PHP syntax of the modified model without changing application data.

---

Can I run this command:

```bash
vendor/bin/phpcs --standard=Magento2 app/code/Vendor/Module
```

For this purpose:

Check the modified module against the Magento Coding Standard. Read-only.

---

Can I run this command:

```bash
bin/magento setup:upgrade
```

For this purpose:

Register the new module and apply the new `db_schema.xml` / patch changes on the local Magento instance.

---

## Database Access

Never automatically:

* Connect to the database
* Query the database
* Inspect database records
* Run SQL
* Run patches, schema upgrades, or reindexing
* Modify, insert, update, or delete records
* Truncate or drop tables
* Change database schema

Database access requires explicit permission every time, using the command-approval format above, stating the affected table, the environment, and the reason.

Do not perform database operations based on assumptions.

---

## Schema & Patch Rules

* Create or modify `db_schema.xml`, `db_schema_whitelist.json`, and patches only within the approved scope.
* Never run `setup:upgrade`, `setup:db-schema:upgrade`, or `setup:db-data:upgrade` automatically. Ask first.
* Never run `setup:rollback`, `setup:uninstall`, or `module:uninstall`.
* After schema changes, mention that the whitelist must be regenerated and ask before running the command.

---

## Production Environment

All development work is local only.

Never connect to or operate against:

* Production servers (including Adobe Commerce Cloud production/staging)
* Production database
* Production `env.php` / `.env`
* Production credentials
* Live customer or order data

Never generate commands targeting production.

If a host, database name, or environment looks like production, stop and ask.

---

## Git Workflow

* Never execute Git commands.
* Never commit.
* Never push.
* Never add files to staging.
* Never create or switch branches.
* Never merge branches.
* Never force-push.
* Never modify Git configuration.

The developer manages all Git operations manually.

---

## Response Expectations

* State which files you plan to change before changing them.
* After changes, list every file modified and summarise what changed in each.
* Mention any performance, caching (FPC), security, plugin-conflict, or deployment risk introduced by the change.
* Mention which commands will be needed afterwards (e.g. `setup:upgrade`, `setup:di:compile`, `cache:flush`, static content deploy) — but do not run them.
* Mention any `di.xml`, layout, ACL, schema, or patch file that will also be needed, and ask before creating it.
* If the requirement is ambiguous, ask a short clarifying question instead of guessing.

Read CLAUDE.md and PROJECT_STATUS.md.
Understand the current project status and continue from the next pending task.
Keep your response short.