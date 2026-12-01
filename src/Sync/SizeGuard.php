<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class SizeGuard
{
    /**
     * Creates a guard for GitHub's per-file size limit.
     */
    public function __construct(
        private readonly int $limit,
        private readonly int $warning,
    ) {}

    /**
     * Finds files over the limit and files over the warning threshold but within the limit.
     */
    public function check(string $directory): SizeCheck
    {
        $root = rtrim($directory, '/');
        $oversized = [];
        $warnings = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $path = substr($file->getPathname(), strlen($root) + 1);
            $size = $file->getSize();

            if ($size > $this->limit) {
                $oversized[$path] = $size;
            } elseif ($size > $this->warning) {
                $warnings[$path] = $size;
            }
        }

        ksort($oversized, SORT_STRING);
        ksort($warnings, SORT_STRING);

        return new SizeCheck($oversized, $warnings);
    }
}
