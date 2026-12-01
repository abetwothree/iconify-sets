<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

final readonly class GeneratedSet
{
    /**
     * Creates the summary of one generated set package.
     */
    public function __construct(
        public string $prefix,
        public string $name,
        public string $className,
        public string $path,
        public int $caseCount,
        public int $deprecatedCount,
    ) {}
}
