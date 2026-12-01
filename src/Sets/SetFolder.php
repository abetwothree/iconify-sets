<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

use FilesystemIterator;

final class SetFolder
{
    /**
     * Tells whether a directory is a set package this tool generated, judged by its composer.json type.
     */
    public static function isGenerated(string $directory): bool
    {
        $composerFile = "{$directory}/composer.json";

        if (is_link($directory) || ! is_file($composerFile)) {
            return false;
        }

        $composer = json_decode((string) file_get_contents($composerFile), true);

        return is_array($composer) && ($composer['type'] ?? null) === 'iconify-set';
    }

    /**
     * Tells whether a set may be written to a path: one that is missing, an empty folder or an earlier generated set.
     */
    public static function isReplaceable(string $directory): bool
    {
        if (is_link($directory)) {
            return false;
        }

        if (! file_exists($directory)) {
            return true;
        }

        return is_dir($directory)
            && (! (new FilesystemIterator($directory))->valid() || self::isGenerated($directory));
    }
}
