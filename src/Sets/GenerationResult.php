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
     */
    public function __construct(
        public array $generated,
        public array $skippedEmpty,
    ) {}
}
