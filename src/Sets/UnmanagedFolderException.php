<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

use RuntimeException;

final class UnmanagedFolderException extends RuntimeException
{
    /**
     * Creates the error for a set output path that holds something this tool did not generate.
     */
    public static function at(string $directory): self
    {
        return new self("Refusing to replace {$directory}: it is not a generated icon set package.");
    }
}
