<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

final readonly class ManifestEntry
{
    /**
     * Creates the recorded release state of one set.
     */
    public function __construct(
        public string $hash,
        public string $version,
        public bool $removed = false,
    ) {}

    /**
     * Returns a copy marked as removed upstream.
     */
    public function withRemoved(): self
    {
        return new self($this->hash, $this->version, true);
    }
}
