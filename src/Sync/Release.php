<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

use Carbon\CarbonImmutable;

final readonly class Release
{
    /**
     * Creates a published release of a Composer package.
     */
    public function __construct(
        public string $version,
        public CarbonImmutable $releasedAt,
    ) {}
}
