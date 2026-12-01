<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

/**
 * @phpstan-type TSetInfo array{name: string, total?: int, author: array{name: string, url?: string},
 *     license: array{title: string, spdx?: string, url?: string}, samples?: list<string>,
 *     height?: int|list<int>, displayHeight?: int, category?: string, tags?: list<string>,
 *     palette?: bool, hidden?: bool, version?: string}
 */
final readonly class SetData
{
    /**
     * Creates the data read from one set file.
     *
     * @param  TSetInfo  $info  The set's info block.
     * @param  list<IconEntry>  $entries  Every icon, then every alias, in source order.
     */
    public function __construct(
        public string $prefix,
        public array $info,
        public array $entries,
    ) {}
}
