# DevOps Plan: Git, Docker, Claude, CI/CD

Started: 2026-12-25. Host: GitHub (public repository). The developer runs all Git commands.

## Daily flow
new branch → code → commit → push → open PR → CI checks + Claude review → approve → merge to `main` → deploy

## Step 1: Git
- [x] Add `.gitignore` (no passwords, no generated files, no media)
  Done — 2026-12-25: created.
- [x] `git init`, check `git status`, first commit
  Done — 2026-12-25: committed; secrets check clean.
- [x] Create a GitHub repository and push
  Done — 2026-12-25: pushed to `sauravrajput2786/B2BWholesale`, branch `main`.
- [ ] Practise: branch → commit → push → PR → merge
- Not saved by Git: database (CMS pages, banners, settings) and `pub/media`. Back them up separately.

## Step 2: Docker
- [ ] Install Docker and Docker Compose
- [ ] Back up the database and `pub/media`
- [ ] Set up `docker-magento` (Mark Shust), import the backup
- [ ] Set the retail and wholesale domains
- [ ] Keep the current Apache setup until Docker works (watch for port clashes)

## Step 3: Claude setup
- [ ] `.claude/rules/` for PHP, LESS and templates
- [ ] `.claude/skills/`: `module-check`, `create-pr`
- [ ] `.claude/settings.json`: permissions and hooks (e.g. PHP syntax check after edits)

## Step 4: CI (GitHub Actions)
- [ ] On each PR: PHP syntax check, Magento coding standard, static analysis on `app/code`
- [ ] Claude PR review (needs an API key or an eligible Claude plan; keys go in GitHub Secrets)

## Step 5: CD (later)
- [ ] Needs a test server first
