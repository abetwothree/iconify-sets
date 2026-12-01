<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class ContentHasher
{
    /**
     * Hashes a directory's relative file paths and contents into one SHA-256.
     *
     * Lets the sync skip a set whose generated output is unchanged without cloning its repository.
     */
    public function hash(string $directory): string
    {
        $root = rtrim($directory, '/');
        $files = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $files[substr($file->getPathname(), strlen($root) + 1)] = $file->getPathname();
            }
        }

        ksort($files, SORT_STRING);

        $context = hash_init('sha256');

        foreach ($files as $path => $absolute) {
            hash_update($context, $path."\0".hash_file('sha256', $absolute)."\n");
        }

        return hash_final($context);
    }
}
