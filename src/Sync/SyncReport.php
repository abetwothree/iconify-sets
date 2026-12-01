<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

final class SyncReport
{
    public private(set) bool $noop = false;

    /** @var array<string, PublishOutcome> */
    public private(set) array $outcomes = [];

    /** @var array<string, string> */
    public private(set) array $failures = [];

    /** @var array<string, int> `{prefix}/{file}` to bytes. */
    public private(set) array $sizeWarnings = [];

    /** @var list<string> */
    public private(set) array $skippedEmpty = [];

    /** @var list<string> */
    public private(set) array $removed = [];

    public private(set) ?string $lag = null;

    /**
     * Creates an empty report for a run over the given iconify/json version.
     */
    public function __construct(public readonly string $version) {}

    /**
     * Records that the installed version was already synced, so the run did nothing.
     */
    public function markNoop(): void
    {
        $this->noop = true;
    }

    /**
     * Records what publishing did to one set.
     */
    public function record(string $prefix, PublishOutcome $outcome): void
    {
        $this->outcomes[$prefix] = $outcome;
    }

    /**
     * Records why one set failed.
     */
    public function fail(string $prefix, string $message): void
    {
        $this->failures[$prefix] = $message;
    }

    /**
     * Records a generated file close to GitHub's file size limit.
     */
    public function warnSize(string $path, int $bytes): void
    {
        $this->sizeWarnings[$path] = $bytes;
    }

    /**
     * Records sets that have no icons and so get no package.
     *
     * @param  list<string>  $prefixes
     */
    public function skipEmpty(array $prefixes): void
    {
        $this->skippedEmpty = [...$this->skippedEmpty, ...$prefixes];
    }

    /**
     * Records a set that Iconify removed.
     */
    public function markRemoved(string $prefix): void
    {
        $this->removed[] = $prefix;
    }

    /**
     * Records that the installed version lags a Packagist release.
     */
    public function behind(string $message): void
    {
        $this->lag = $message;
    }

    /**
     * Tells whether the run should fail: a set failed or the installed version lags Packagist.
     */
    public function failed(): bool
    {
        return $this->failures !== [] || $this->lag !== null;
    }

    /**
     * Renders the report as Markdown for the job summary, leaving out empty groups and sections.
     */
    public function toMarkdown(): string
    {
        $unchanged = count($this->prefixesWith(PublishOutcome::Unchanged));
        $groups = array_filter([
            'Released' => $this->codeList($this->prefixesWith(PublishOutcome::Released)),
            'Created' => $this->codeList($this->prefixesWith(PublishOutcome::Created)),
            'Deferred' => $this->codeList($this->prefixesWith(PublishOutcome::Deferred)),
            'Unchanged' => $unchanged === 0 ? '' : (string) $unchanged,
            'Would release' => $this->codeList($this->prefixesWith(PublishOutcome::WouldRelease)),
            'Would create' => $this->codeList($this->prefixesWith(PublishOutcome::WouldCreate)),
            'Skipped (empty)' => $this->codeList($this->skippedEmpty),
            'Removed upstream' => $this->codeList($this->removed),
        ], static fn (string $value): bool => $value !== '');

        $sizeWarnings = [];

        foreach ($this->sizeWarnings as $path => $bytes) {
            $sizeWarnings[] = "- `{$path}`: ".number_format($bytes).' bytes';
        }

        $failures = [];

        foreach ($this->failures as $prefix => $message) {
            $failures[] = "- `{$prefix}`: {$message}";
        }

        $blocks = ["## iconify/json {$this->version}"];

        if ($groups !== []) {
            $blocks[] = implode("\n", array_map(
                static fn (string $label, string $value): string => "- {$label}: {$value}",
                array_keys($groups),
                $groups,
            ));
        }

        $sections = [
            'Size warnings' => $sizeWarnings,
            'Failures' => $failures,
            'Behind Packagist' => $this->lag === null ? [] : [$this->lag],
        ];

        foreach ($sections as $title => $lines) {
            if ($lines !== []) {
                $blocks[] = "### {$title}\n\n".implode("\n", $lines);
            }
        }

        return implode("\n\n", $blocks)."\n";
    }

    /**
     * Lists the prefixes recorded with one outcome, in the order they were recorded.
     *
     * @return list<string>
     */
    private function prefixesWith(PublishOutcome $outcome): array
    {
        return array_map(strval(...), array_keys($this->outcomes, $outcome, true));
    }

    /**
     * Joins prefixes as inline code, or returns an empty string when there are none.
     *
     * @param  list<string>  $prefixes
     */
    private function codeList(array $prefixes): string
    {
        return implode(', ', array_map(static fn (string $prefix): string => "`{$prefix}`", $prefixes));
    }
}
