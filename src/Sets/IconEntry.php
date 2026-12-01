<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

final readonly class IconEntry
{
    /**
     * Creates an icon or alias entry; hidden entries are ones Iconify still serves but no longer lists.
     */
    public function __construct(
        public string $name,
        public bool $hidden,
    ) {}
}
