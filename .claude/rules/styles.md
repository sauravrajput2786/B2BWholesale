---
paths:
  - "app/design/**/*.less"
  - "app/code/**/*.less"
  - "app/design/**/*.css"
---
# Style rules

- The theme is a Luma child. Styles go in `app/design/frontend/B2B/retail/web/css/source/_extend.less`; `B2B/wholesale` inherits from it.
- Put phone styles only inside `@media (max-width: 767px)`, and desktop styles inside `@media (min-width: 768px)`, as the file already does. A phone fix must not change the desktop look.
- Reuse theme variables and mixins; no hardcoded colours or breakpoints where a variable exists.
- Avoid `!important` and IDs as selectors.
- Never edit `pub/static/`.
