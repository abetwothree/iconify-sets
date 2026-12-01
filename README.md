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

- Updates `iconify/json` to its latest release, then compares the installed version with the one recorded in
  `sets-manifest.json`. A version already synced means a no-op run.
- Generates every set and skips sets whose content hash matches the manifest.
- Pushes each changed set to its `iconify-set/<prefix>` repository, tags it with the `iconify/json` version and
  notifies Packagist. A new prefix gets a new repository and Packagist package.
- Commits the manifest and `composer.lock` here when every set succeeded. Dry runs and runs filtered with `sets`
  commit nothing.

## One-time setup

- [ ] Make this repository public.
- [ ] Create the `iconify-set` organization.
- [ ] Create a GitHub App with Contents (write), Administration (write) and Metadata (read). Install it on the
      `iconify-set` organization with access to "All repositories", so it reaches the repositories it creates.
- [ ] Set the repository variable `ICONIFY_SETS_APP_CLIENT_ID` to the App's Client ID.
- [ ] Set the repository secrets `ICONIFY_SETS_APP_PRIVATE_KEY`, `PACKAGIST_USERNAME`, `PACKAGIST_TOKEN` (the main
      token) and `HEARTBEAT_URL`.
- [ ] Create a [healthchecks.io](https://healthchecks.io) check with a 1-day period and a 1-day grace period. Its ping
      URL is `HEARTBEAT_URL`.
- [ ] Create the `set-removed` label: `gh label create set-removed --color FBCA04`.
- [ ] If `main` is protected, allow GitHub Actions to push to it, so the workflow can commit the manifest.

## First rollout

1. Run the workflow with `dry_run: true`.
2. Run it with `sets: academicons,mdi`.
3. Check both sets on Packagist, then run `composer require iconify-set/mdi` in a scratch project.
4. Create the other sets in batches with the `sets` input, for example 50 prefixes per run. GitHub App installation
   tokens last 60 minutes, and GitHub limits repository creation (about 500 content-creating requests per hour), so
   one run cannot create every set. A run cut off partway finishes on the next run. Runs are safe to repeat.
5. Run it for all sets to record the manifest.

## Alerts

- **`sync-failure` issue.** A run failed or is more than 3 days behind Packagist. The issue links the run and lists the
  failed step and sets. Fix the cause and re-run the workflow. The next successful full run closes the issue.
- **`set-removed` issue.** Iconify dropped a set. Its repository and versions stay. Abandon the package on Packagist
  by hand, then close the issue.
- **Size warnings.** The run summary lists files over 95 MiB, close to GitHub's 100 MiB file limit. `fluent-emoji` is
  already over it, so its warning appears on every run and is not news.
- **Heartbeat email.** healthchecks.io got no ping, or a failure ping. Check that Actions and the schedule are enabled,
  then look at the latest run.
