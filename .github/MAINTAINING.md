# Maintaining

Setup, rollout and alert handling for the sync workflow. See the [README](../README.md) for how the sync works.

## One-time setup

- [x] Make this repository public.
- [x] Create the `iconify-set` organization.
- [x] Create a GitHub App with Contents (write), Administration (write) and Metadata (read). Install it on the
      `iconify-set` organization with access to "All repositories", so it reaches the repositories it creates.
- [x] Set the repository variable `ICONIFY_SETS_APP_CLIENT_ID` to the App's Client ID.
- [x] Set the repository secrets `ICONIFY_SETS_APP_PRIVATE_KEY`, `PACKAGIST_USERNAME`, `PACKAGIST_TOKEN` (the main
      token) and `HEARTBEAT_URL`.
- [x] Create a [healthchecks.io](https://healthchecks.io) check with a 1-day period and a 1-day grace period. Its ping
      URL is `HEARTBEAT_URL`.
- [x] Create the `set-removed` label: `gh label create set-removed --color FBCA04`.
- [x] If `main` is protected, allow GitHub Actions to push to it, so the workflow can commit the manifest.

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
  over 95 MiB, so its warning appears on every run and is not news.
- **Heartbeat email.** healthchecks.io got no ping, or a failure ping. Check that Actions and the schedule are enabled,
  then look at the latest run.
