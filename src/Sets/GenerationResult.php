<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

final readonly class GenerationResult
{
    /**
     * Creates the outcome of a generation run.
     *
     * @param  array<string, GeneratedSet>  $generated  Generated sets keyed by prefix, sorted by prefix.
     * @param  list<string>  $skippedEmpty  Prefixes of sets with no icons, which get no package.
     * @param  array<string, string>  $failed  Prefix to error message of each set that failed, sorted by prefix.
     */
    public function __construct(
        public array $generated,
        public array $skippedEmpty,
        public array $failed,
    ) {}
}
