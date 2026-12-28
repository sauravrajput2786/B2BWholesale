---
paths:
  - "app/**/*.phtml"
  - "app/**/layout/*.xml"
---
# Template and layout rules

- Escape all output with `$escaper` (`escapeHtml`, `escapeHtmlAttr`, `escapeUrl`, `escapeJs`, `escapeCss`).
- No business logic in templates; use a View Model.
- Translate strings with `__()`; add to `i18n/*.csv` if used.
- Prefer layout instructions (`referenceBlock`, `move`, `remove`) over copying files. Keep overrides minimal.
- Avoid `cacheable="false"`. Use customer-data or AJAX for personal content.
- Blocks showing entity data need `IdentityInterface` cache tags.
- Respect CSP; ask before adding to `csp_whitelist.xml`.
