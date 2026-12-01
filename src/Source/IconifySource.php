<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Source;

use Composer\InstalledVersions;
use InvalidArgumentException;
use RuntimeException;

final class IconifySource
{
    /**
     * Creates a source over an iconify/json package directory.
     */
    public function __construct(
        private readonly string $path,
        private readonly string $version,
    ) {}

    /**
     * Locates the installed iconify/json package.
     */
    public static function installed(): self
    {
        $installPath = InstalledVersions::isInstalled('iconify/json')
            ? InstalledVersions::getInstallPath('iconify/json')
            : null;
        $real = $installPath === null ? false : realpath($installPath);
        $version = InstalledVersions::getPrettyVersion('iconify/json');

        if ($real === false || $version === null) {
            throw new RuntimeException('The iconify/json package is not installed.');
        }

        return new self($real, $version);
    }

    /**
     * Returns the package version, used verbatim as the release tag.
     */
    public function version(): string
    {
        return $this->version;
    }

    /**
     * Lists every set prefix that has a file under json/, in byte order.
     *
     * @return list<string>
     *
     * @throws RuntimeException When the json/ folder cannot be read.
     */
    public function prefixes(): array
    {
        // scandir, not glob, so brackets or asterisks in the install path are not read as a pattern.
        $files = @scandir($this->path.'/json');

        // An unreadable folder must not look like every set was removed.
        if ($files === false) {
            throw new RuntimeException("Could not read the set files in {$this->path}/json.");
        }

        $prefixes = [];

        foreach ($files as $file) {
            if (! str_starts_with($file, '.') && str_ends_with($file, '.json') && is_file($this->path.'/json/'.$file)) {
                $prefixes[] = substr($file, 0, -5);
            }
        }

        sort($prefixes, SORT_STRING);

        return $prefixes;
    }

    /**
     * Lists the prefixes that collections.json advertises.
     *
     * @return list<string>
     */
    public function listedPrefixes(): array
    {
        $contents = file_get_contents($this->path.'/collections.json');
        $decoded = $contents === false ? null : json_decode($contents, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('Unable to read collections.json in '.$this->path);
        }

        return array_map(strval(...), array_keys($decoded));
    }

    /**
     * Returns the path of a set's JSON file.
     */
    public function setPath(string $prefix): string
    {
        if (! in_array($prefix, $this->prefixes(), true)) {
            throw new InvalidArgumentException("Unknown icon set prefix: {$prefix}");
        }

        return $this->path.'/json/'.$prefix.'.json';
    }
}
