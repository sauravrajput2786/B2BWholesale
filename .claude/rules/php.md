---
paths:
  - "app/**/*.php"
  - "app/**/etc/**/*.xml"
---
# PHP and module rules

- PSR-12 and Magento Coding Standard; `strict_types` and type hints as the project does.
- Constructor DI only, never `ObjectManager`. Inject interfaces; Factories for non-injectables; Proxies for heavy, rarely used ones.
- Plugin → Observer → Preference (last resort). Prefer `before`/`after`. No plugins on `final`, static, non-public or `__construct`.
- Repositories and `SearchCriteriaBuilder` over `Model::load()/save()` where the project does.
- Services, not new `Helper\Data`; View Models over logic-heavy Blocks; virtual types over duplicate classes.
- No loads or repository calls in loops. Select only needed fields; `getSize()` over `count()`.
- No heavy logic in hot plugins/observers. Use queues, cron or indexers for long work; cache expensive results.
- Guard races on stock, orders, quotes and counters.
- `try-catch` only for real failures; log with `LoggerInterface` and context, never swallow.
- No hardcoded IDs, URLs or credentials; use `ScopeConfigInterface`.
- Validate input, cast IDs to `int`, check customer ownership, no raw request arrays into `setData()`.
- Controllers implement `HttpGet/PostActionInterface`; POSTs validate the form key; admin ones set `ADMIN_RESOURCE` with ACL.
- Never log personal or payment data. Secrets use the `Encrypted` config backend.
- Comment only non-obvious logic.
