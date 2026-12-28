# DevOps Plan: Git, Docker, Claude, CI/CD

Started: 2026-12-25. Host: GitHub (public repository). The developer runs all Git commands.

## Daily flow
new branch → code → commit → push → open PR → CI checks + Claude review → approve → merge to `main` → deploy

Decided 2026-12-28: one branch per module, kept until the module is complete, then merged to `main`. No work directly on `main`. DevOps uses `docs_devops_step1`.

## Step 1: Git
- [x] Add `.gitignore` (no passwords, no generated files, no media)
  Done — 2026-12-25: created.
- [x] `git init`, check `git status`, first commit
  Done — 2026-12-25: committed; secrets check clean.
- [x] Create a GitHub repository and push
  Done — 2026-12-25: pushed to `sauravrajput2786/B2BWholesale`, branch `main`.
- [x] Practise: branch → commit → push → PR → merge
  Done — 2026-12-28: PR #1 (`docs_devops_step1`) merged into `main`; local `main` updated.
- Not saved by Git: database (CMS pages, banners, settings) and `pub/media`. Back them up separately.

## Step 2: Docker
- [x] Install Docker and Docker Compose
  Done — 2026-12-28: Docker 29.1.3 and Compose 2.40.3 installed; `hello-world` runs without `sudo`.
- [x] Back up the database and `pub/media`
  Done — 2026-12-28: `db.sql.gz`, `media.tar.gz` and `env.php` in `~/b2b-backup` (outside Git).
- [x] Set up `docker-magento` (Mark Shust), import the backup
  Changed — 2026-12-28: own Docker files in `~/Magento/b2b-docker` instead, matched to local versions.
  Done — 2026-12-28: code in `b2b-docker/src`, database imported; user confirmed the site works.
  Changed — 2026-12-28: Docker files moved into the repo (`b2b-docker/src`), with `.env.example`; real `.env` stays out of Git.
- [x] Set the retail and wholesale domains
  Done — 2026-12-28: `localhost:8002` (Retail) and `wholesale.localhost:8002` (Wholesale).
- [x] Keep the current Apache setup until Docker works (watch for port clashes)
  Done — 2026-12-28: Docker uses port 8002. The code has moved, so the Apache site on 8001 no longer runs.
- [x] Magento cron in Docker
  Done — 2026-12-28: `cron` container (`docker/php/cron.sh`); renews wholesale rule prices once a day and on start.
- [ ] Setup script and README, so another person can run the project
  Written 2026-12-28: `setup.sh`, `README.md`; merged into `main`. `setup.sh` is NOT tested yet; the first developer who pulls the project will test it.
  Decided 2026-12-28: each developer uses their own free Magento keys (`composer install` runs inside `setup.sh`). The owner privately sends only `db.sql.gz` and `media.tar.gz`.

## Step 3: Claude setup
- [x] `.claude/rules/` for PHP, LESS and templates
  Done — 2026-12-28: also rules for JavaScript, API and database.
- [x] `.claude/skills/`: `module-check`, `create-pr`
  Done — 2026-12-28: both used once.
- [x] `.claude/settings.json`: permissions and hooks (e.g. PHP syntax check after edits)
  Done — 2026-12-28: permissions only. The PHP hook was skipped (user decision).

## Step 4: CI (GitHub Actions)
- [x] On each PR: PHP syntax, XML syntax and Magento coding standard
  Done — 2026-12-28: `.github/workflows/ci.yml` checks changed files in `app/code` and `app/design`; warnings do not fail it. Merged in PR #4. A PR with a deliberate PHP error turned red (PR #5, closed).
  When PHP changes, update `.env`, `.env.example`, `docker/php/Dockerfile` and `ci.yml` together (now 8.2).
- [ ] Protect `main` on GitHub: require a PR and a green "PHP and XML checks" before merging
- [ ] Static analysis on `app/code` (needs Magento keys in GitHub Secrets)
- [ ] Claude PR review (needs an API key or an eligible Claude plan; keys go in GitHub Secrets)

## Step 5: CD (later)
- [ ] Needs a test server first
