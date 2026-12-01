<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

final readonly class SyncOptions
{
    /**
     * Creates the options of one sync run.
     *
     * @param  list<string>  $sets  Prefixes to sync; empty means every set.
     */
    public function __construct(
        public bool $dryRun = false,
        public array $sets = [],
    ) {}

    /**
     * Tells whether the run covers every set for real, which is when it may write the manifest and open issues.
     */
    public function isFull(): bool
    {
        return ! $this->dryRun && $this->sets === [];
    }
}
