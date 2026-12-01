<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

use FilesystemIterator;
use Throwable;

final class SetFolder
{
    /**
     * Tells whether a directory is a set package this tool generated, judged by its composer.json type.
     *
     * An unreadable composer.json counts as not generated, so ownership is never assumed.
     */
    public static function isGenerated(string $directory): bool
    {
        $composerFile = "{$directory}/composer.json";

        if (is_link($directory) || ! is_file($composerFile)) {
            return false;
        }

        $contents = @file_get_contents($composerFile);

        if ($contents === false) {
            return false;
        }

        $composer = json_decode($contents, true);

        return is_array($composer) && ($composer['type'] ?? null) === 'iconify-set';
    }

    /**
     * Tells whether a set may be written to a path: one that is missing, an empty folder or an earlier generated set.
     *
     * A folder that cannot be inspected is never replaceable.
     */
    public static function isReplaceable(string $directory): bool
    {
        try {
            return self::inspectReplaceable($directory);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Applies the replaceable rules, letting an unreadable folder throw.
     */
    private static function inspectReplaceable(string $directory): bool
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
