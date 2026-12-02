<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Commands\Concerns;

use InvalidArgumentException;

trait ParsesSets
{
    /**
     * Reads the --sets option, turning a bare `--sets` into an empty filter so it fails instead of selecting every set.
     */
    protected function setsOption(): ?string
    {
        $sets = $this->option('sets');

        if (is_string($sets)) {
            return $sets;
        }

        return $this->input->hasParameterOption('--sets') ? '' : null;
    }

    /**
     * Splits a comma-separated --sets option into trimmed, valid prefixes; only an omitted option means every set.
     *
     * @return list<string>
     *
     * @throws InvalidArgumentException When an item is not a lowercase, hyphen-separated prefix, or a given option
     *                                  holds no prefix at all.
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

        // A filter that parses to nothing must not silently widen into a run over every set.
        if ($option !== null && $prefixes === []) {
            throw new InvalidArgumentException('No icon set prefixes given');
        }

        return $prefixes;
    }
}
