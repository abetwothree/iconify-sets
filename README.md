# Iconify sets

Splits the [`iconify/json`](https://github.com/iconify/icon-sets) collection into one Composer package per icon set,
published as [`iconify-set/*`](https://packagist.org/packages/iconify-set/) on Packagist. A daily workflow keeps them
current.

## What a set package contains

Each package holds a PHP enum of every icon name in the set and the set's Iconify JSON data. Install one with:

```bash
composer require iconify-set/mdi
```

These icon composer PHP packages are _mainly_ meant for projects using [Laravel Iconify API](https://github.com/abetwothree/laravel-iconify-api) to use their Laravel application as the source of Iconify icons SVGs.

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

## Maintaining

One-time setup, the first rollout and alert handling live in [`.github/MAINTAINING.md`](.github/MAINTAINING.md).
