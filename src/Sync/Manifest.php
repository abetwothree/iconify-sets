<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

use RuntimeException;

final readonly class Manifest
{
    /**
     * Creates a manifest of released sets.
     *
     * @param  array<string, ManifestEntry>  $sets  Set prefix to its recorded entry.
     */
    public function __construct(
        public ?string $iconifyJson,
        public array $sets,
    ) {}

    /**
     * Reads a manifest file, or returns an empty manifest when the file is missing.
     *
     * @throws RuntimeException When the file is not a valid manifest.
     */
    public static function load(string $path): self
    {
        if (! is_file($path)) {
            return new self(null, []);
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            throw self::malformed($path);
        }

        $iconifyJson = $data['iconify_json'] ?? null;
        $rawSets = $data['sets'] ?? [];

        if (($iconifyJson !== null && ! is_string($iconifyJson)) || ! is_array($rawSets)) {
            throw self::malformed($path);
        }

        $sets = [];

        foreach ($rawSets as $prefix => $raw) {
            if (! is_array($raw) || ! is_string($raw['hash'] ?? null) || ! is_string($raw['version'] ?? null)) {
                throw self::malformed($path);
            }

            $sets[(string) $prefix] = new ManifestEntry($raw['hash'], $raw['version'], ($raw['removed'] ?? false) === true);
        }

        return new self($iconifyJson, $sets);
    }

    /**
     * Writes the manifest as pretty JSON with sorted set keys.
     *
     * @throws RuntimeException When the file cannot be written.
     */
    public function save(string $path): void
    {
        $sets = [];

        foreach ($this->sets as $prefix => $entry) {
            $sets[$prefix] = ['hash' => $entry->hash, 'version' => $entry->version];

            if ($entry->removed) {
                $sets[$prefix]['removed'] = true;
            }
        }

        ksort($sets, SORT_STRING);

        $json = json_encode(['iconify_json' => $this->iconifyJson, 'sets' => $sets], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        // A temp file renamed over the destination, so an interrupted write never leaves a truncated manifest.
        // `@` keeps Laravel from turning the warning into an ErrorException that does not name the path.
        $temp = dirname($path).'/.'.basename($path).'.'.bin2hex(random_bytes(6)).'.tmp';

        if (@file_put_contents($temp, $json."\n") === false || ! @rename($temp, $path)) {
            @unlink($temp);

            throw new RuntimeException("Unable to write the manifest [{$path}].");
        }
    }

    /**
     * Returns a copy with one set's entry added or replaced.
     */
    public function withSet(string $prefix, ManifestEntry $entry): self
    {
        // Spreading would renumber an integer key such as a numeric prefix.
        $sets = $this->sets;
        $sets[$prefix] = $entry;

        return new self($this->iconifyJson, $sets);
    }

    /**
     * Returns a copy recording the iconify/json version of the last run.
     */
    public function withIconifyJson(string $version): self
    {
        return new self($version, $this->sets);
    }

    /**
     * Returns one set's entry, or null when the set was never released.
     */
    public function entry(string $prefix): ?ManifestEntry
    {
        return $this->sets[$prefix] ?? null;
    }

    /**
     * Builds the exception for an unreadable manifest.
     */
    private static function malformed(string $path): RuntimeException
    {
        return new RuntimeException("Manifest [{$path}] is malformed.");
    }
}
