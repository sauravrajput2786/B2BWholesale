---
paths:
  - "app/code/**/etc/db_schema*"
  - "app/code/**/Setup/**/*.php"
---
# Database rules

- Declarative schema and Data/Schema Patches; no Install/Upgrade scripts.
- Patches are idempotent and declare `getDependencies()`.
- Bound parameters or the `Select` builder; never concatenated SQL.
- Transactions for multi-step writes; indexes and foreign keys on new tables.
- Never drop or rename tables or columns without permission.
- After schema changes, say the whitelist needs regenerating and ask before running it.
