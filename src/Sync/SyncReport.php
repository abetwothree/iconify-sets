<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

final class SyncReport
{
    private const EXCERPT_LENGTH = 300;

    public private(set) bool $noop = false;

    public private(set) bool $manifestSaved = false;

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
     * Records that the run saved the manifest, so the workflow commits it even if the run then fails on lag.
     */
    public function markManifestSaved(): void
    {
        $this->manifestSaved = true;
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
     *
     * Failures and the lag show as one-line excerpts, keeping the failure issue a valid list under GitHub's size cap.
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
            $failures[] = "- `{$prefix}`: ".self::excerpt($message);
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
            'Behind Packagist' => $this->lag === null ? [] : [self::excerpt($this->lag)],
        ];

        foreach ($sections as $title => $lines) {
            if ($lines !== []) {
                $blocks[] = "### {$title}\n\n".implode("\n", $lines);
            }
        }

        return implode("\n\n", $blocks)."\n";
    }

    /**
     * Shortens a message to its first non-empty line, cut to the excerpt length with an ellipsis.
     */
    private static function excerpt(string $message): string
    {
        foreach (preg_split('/\r\n|\n|\r/', $message) ?: [] as $line) {
            $line = trim($line);

            if ($line !== '') {
                return mb_strlen($line) > self::EXCERPT_LENGTH
                    ? mb_substr($line, 0, self::EXCERPT_LENGTH - 1).'…'
                    : $line;
            }
        }

        return '';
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
