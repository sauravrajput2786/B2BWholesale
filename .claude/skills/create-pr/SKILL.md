---
name: create-pr
description: Write a Pull Request title and description
argument-hint: "[base-branch]"
disable-model-invocation: true
---
Write a PR title and description for the current branch against `$ARGUMENTS`. If no base branch was given, ask.

1. Ask before running Git, then read the log and diff against the base branch.
2. Title: one line, under 70 characters.
3. Description: what changed, why, how to test, commands needed after deploy, risks.
4. Only write the text. Do not commit, push or open the PR.
