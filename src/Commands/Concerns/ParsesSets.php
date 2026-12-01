<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Commands\Concerns;

use InvalidArgumentException;

trait ParsesSets
{
    /**
     * Splits a comma-separated --sets option into trimmed, valid prefixes.
     *
     * @return list<string>
     *
     * @throws InvalidArgumentException When an item is not a lowercase, hyphen-separated prefix.
     */
    protected function parseSets(?string $option): array
    {
        $prefixes = [];

        foreach (explode(',', $option ?? '') as $item) {
            $item = trim($item);

            if ($item === '') {
                continue;
            }

            if (preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $item) !== 1) {
                throw new InvalidArgumentException("Invalid icon set prefix: {$item}");
            }

            $prefixes[] = $item;
        }

        return $prefixes;
    }
}
