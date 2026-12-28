---
name: module-check
description: Check a Magento module for mistakes before pushing
argument-hint: "[Vendor/Module]"
disable-model-invocation: true
---
Check `app/code/$ARGUMENTS`. If no module was given, ask which one. Do not change files.

1. Read the rules in `.claude/rules/` that match the module's files.
2. Check structure: `registration.php`, `etc/module.xml`, `composer.json`, dependencies.
3. Check for unescaped output, `ObjectManager`, queries in loops, raw SQL, missing ACL or form key, hardcoded values, debug code.
4. PHP runs inside Docker. Ask before running these:
   - `docker compose exec -T -u www-data web php -l <file>` for each PHP and PHTML file
   - `docker compose exec -T -u www-data web vendor/bin/phpcs --standard=Magento2 app/code/$ARGUMENTS`
5. Report problems by severity with file and line, and a suggested fix. Say what you could not check.
