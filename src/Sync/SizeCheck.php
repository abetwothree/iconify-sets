<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

final readonly class SizeCheck
{
    /**
     * Creates the result of a size scan.
     *
     * @param  array<string, int>  $oversized  Relative path to bytes, for files over the limit.
     * @param  array<string, int>  $warnings  Relative path to bytes, for files near the limit.
     */
    public function __construct(
        public array $oversized,
        public array $warnings,
    ) {}
}
