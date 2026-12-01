<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

use AbeTwoThree\IconifySets\Sets\GeneratedSet;
use AbeTwoThree\IconifySets\Sets\Generator;
use AbeTwoThree\IconifySets\Source\IconifySource;
use Illuminate\Support\Carbon;
use RuntimeException;
use Throwable;

final class SyncRunner
{
    /**
     * Creates a runner that syncs the installed iconify/json with every set repository and Packagist package.
     */
    public function __construct(
        private readonly IconifySource $source,
        private readonly Generator $generator,
        private readonly ContentHasher $hasher,
        private readonly SizeGuard $sizes,
        private readonly SetPublisher $publisher,
        private readonly PackagistClient $packagist,
        private readonly GitHubClient $github,
        private readonly string $outputPath,
        private readonly string $manifestPath,
        private readonly string $repository,
        private readonly int $lagDays,
    ) {}

    /**
     * Generates the sets, publishes the changed ones and reports what happened to each.
     *
     * Only a full run with no failed set saves the manifest, so any other run leaves its work to the next full run.
     * An error in one set fails only that set, and a failed lag check fails the run but keeps its report; any other
     * error propagates.
     */
    public function run(SyncOptions $options): SyncReport
    {
        $version = $this->source->version();
        $manifest = Manifest::load($this->manifestPath);
        $report = new SyncReport($version);

        if ($options->isFull() && $manifest->iconifyJson === $version) {
            $report->markNoop();
            $this->checkLag($report, $version);

            return $report;
        }

        $result = $this->generator->generate($this->source, $this->outputPath, $options->sets);
        $report->skipEmpty($result->skippedEmpty);

        foreach ($result->failed as $prefix => $message) {
            // PHP turns a numeric prefix key into an int.
            $report->fail((string) $prefix, $message);
        }

        if ($options->isFull()) {
            $manifest = $this->markRemovedSets($manifest, $report);
        }

        foreach ($result->generated as $set) {
            try {
                $manifest = $this->syncSet($set, $version, $options->dryRun, $manifest, $report);
            } catch (Throwable $e) {
                $report->fail($set->prefix, $e->getMessage());
            }
        }

        if ($options->isFull() && $report->failures === []) {
            $manifest->withIconifyJson($version)->save($this->manifestPath);
            $report->markManifestSaved();
        }

        $this->checkLag($report, $version);

        return $report;
    }

    /**
     * Opens one issue for each set Iconify removed and marks it removed, so it alerts only once.
     *
     * A set whose issue cannot be opened is reported as failed and the other sets carry on.
     */
    private function markRemovedSets(Manifest $manifest, SyncReport $report): Manifest
    {
        $prefixes = $this->source->prefixes();

        foreach ($manifest->sets as $prefix => $entry) {
            // PHP turns a numeric prefix key into an int.
            $prefix = (string) $prefix;

            if ($entry->removed || in_array($prefix, $prefixes, true)) {
                continue;
            }

            try {
                $this->github->ensureIssue(
                    $this->repository,
                    "Icon set removed: {$prefix}",
                    $this->removedIssueBody($prefix, $entry->version),
                    'set-removed',
                );
            } catch (Throwable $e) {
                // Left unmarked, so the next run retries the issue.
                $report->fail($prefix, $e->getMessage());

                continue;
            }

            $manifest = $manifest->withSet($prefix, $entry->withRemoved());
            $report->markRemoved($prefix);
        }

        return $manifest;
    }

    /**
     * Size-checks one set, then publishes it unless its hash matches the manifest, and returns the updated manifest.
     *
     * @throws RuntimeException When a file is over GitHub's file size limit.
     */
    private function syncSet(
        GeneratedSet $set,
        string $version,
        bool $dryRun,
        Manifest $manifest,
        SyncReport $report,
    ): Manifest {
        $prefix = $set->prefix;
        $sizes = $this->sizes->check($set->path);

        foreach ($sizes->warnings as $file => $bytes) {
            $report->warnSize("{$prefix}/{$file}", $bytes);
        }

        $oversized = array_key_first($sizes->oversized);

        if ($oversized !== null) {
            throw new RuntimeException(sprintf(
                "%s is %s bytes, over GitHub's %s-byte file limit",
                $oversized,
                number_format($sizes->oversized[$oversized]),
                number_format($this->sizes->limit),
            ));
        }

        $hash = $this->hasher->hash($set->path);

        $entry = $manifest->entry($prefix);

        if ($entry?->hash === $hash) {
            $report->record($prefix, PublishOutcome::Unchanged);

            // A set Iconify brought back unchanged is active again, so a later removal alerts anew.
            return $entry->removed ? $manifest->withSet($prefix, new ManifestEntry($entry->hash, $entry->version)) : $manifest;
        }

        $outcome = $this->publisher->publish($set, $version, $dryRun);
        $report->record($prefix, $outcome);

        return in_array($outcome, [PublishOutcome::Released, PublishOutcome::Created, PublishOutcome::Unchanged], true)
            ? $manifest->withSet($prefix, new ManifestEntry($hash, $version))
            : $manifest;
    }

    /**
     * Reports the run as behind when the first iconify/json release newer than the installed one is older than the
     * lag threshold, so a constraint that blocks every newer release alerts even while upstream keeps releasing.
     *
     * A Packagist error fails the run without discarding it, so the published sets and saved manifest are kept.
     */
    private function checkLag(SyncReport $report, string $version): void
    {
        try {
            $releases = $this->packagist->stableReleases('iconify/json');
        } catch (Throwable $e) {
            $report->fail('lag-check', "Could not check Packagist for newer iconify/json releases: {$e->getMessage()}");

            return;
        }

        // Newest first, so the last newer release is the first one published after the installed version.
        $newer = array_values(array_filter(
            $releases,
            static fn (Release $release): bool => version_compare($release->version, $version, '>'),
        ));
        $first = $newer[count($newer) - 1] ?? null;

        if ($first === null || $first->releasedAt->greaterThan(Carbon::now()->subDays($this->lagDays))) {
            return;
        }

        $message = "iconify/json {$first->version} was released {$first->releasedAt->toDateString()}, "
            ."but {$version} is installed";

        $report->behind($first === $newer[0] ? $message : "{$message}; the newest is {$newer[0]->version}");
    }

    /**
     * Builds the body of the issue that asks the owner to abandon a removed set's package.
     */
    private function removedIssueBody(string $prefix, string $lastVersion): string
    {
        return implode("\n\n", [
            "Iconify no longer ships the `{$prefix}` icon set in iconify/json {$this->source->version()}.",
            "The last released version of `iconify-set/{$prefix}` is {$lastVersion}. "
                .'Its repository and released versions were left in place, so existing installs keep working.',
            "Please mark `iconify-set/{$prefix}` as abandoned on Packagist: https://packagist.org/packages/iconify-set/{$prefix}",
        ]);
    }
}
