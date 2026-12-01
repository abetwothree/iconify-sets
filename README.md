# Iconify sets

Splits the [`iconify/json`](https://github.com/iconify/icon-sets) collection into one Composer package per icon set,
published as [`iconify-set/*`](https://packagist.org/packages/iconify-set/) on Packagist. A daily workflow keeps them
current. The design is in [the spec](docs/superpowers/specs/2026-12-01-iconify-set-packages-design.md).

## What a set package contains

Each package holds a PHP enum of every icon name in the set and the set's Iconify JSON data. Install one with:

```bash
composer require iconify-set/mdi
```

Report problems with a set package in this repository's issues. Issues are off in the set repositories.

## Local commands

```bash
composer test
composer lint
vendor/bin/testbench iconify-sets:generate --sets=mdi,fluent-emoji
```

## How the sync works

`.github/workflows/sync.yml` runs `iconify-sets:sync` daily, and on manual dispatch with the inputs `dry_run` and `sets`.

- Compares the latest `iconify/json` on Packagist with the version recorded in `sets-manifest.json`. Nothing new means
  a no-op run.
- Updates `iconify/json` and generates every set.
- Skips sets whose content hash matches the manifest.
- Pushes each changed set to its `iconify-set/<prefix>` repository, tags it with the `iconify/json` version and
  notifies Packagist. A new prefix gets a new repository and Packagist package.
- Commits the manifest and `composer.lock` here when every set succeeded. Dry runs and runs filtered with `sets`
  commit nothing.

## One-time setup

- [ ] Make this repository public.
- [ ] Create the `iconify-set` organization.
- [ ] Create a GitHub App with Contents (write), Administration (write) and Metadata (read), and install it on the
      organization.
- [ ] Set the repository variable `ICONIFY_SETS_APP_CLIENT_ID` to the App's Client ID.
- [ ] Set the repository secrets `ICONIFY_SETS_APP_PRIVATE_KEY`, `PACKAGIST_USERNAME`, `PACKAGIST_TOKEN` (the main
      token) and `HEARTBEAT_URL`.
- [ ] Create a [healthchecks.io](https://healthchecks.io) check with a 1-day period and a 1-day grace period. Its ping
      URL is `HEARTBEAT_URL`.
- [ ] Create the `set-removed` label: `gh label create set-removed --color FBCA04`.

## First rollout

1. Run the workflow with `dry_run: true`.
2. Run it with `sets: academicons,mdi`.
3. Check both sets on Packagist, then run `composer require iconify-set/mdi` in a scratch project.
4. Run it for all sets. If rate limits cut it short, run it again. Runs are safe to repeat.

## Alerts

- **`sync-failure` issue.** A run failed or is more than 3 days behind Packagist. The issue links the run and lists the
  failed step and sets. Fix the cause and re-run the workflow. The next successful run closes the issue.
- **`set-removed` issue.** Iconify dropped a set. Its repository and versions stay. Abandon the package on Packagist
  by hand, then close the issue.
- **Heartbeat email.** healthchecks.io got no ping, or a failure ping. Check that Actions and the schedule are enabled,
  then look at the latest run.
