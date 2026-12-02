<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

use pcrov\JsonReader\JsonReader;
use RuntimeException;

/**
 * @phpstan-import-type TSetInfo from SetData
 */
final class SetReader
{
    private const METADATA_KEYS = ['categories', 'themes', 'prefixes', 'suffixes'];

    private const SEPARATE_KEYS = ['info', 'chars', ...self::METADATA_KEYS];

    private const PRETTY = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR;

    /**
     * Streams a set file once into npm-style icons.json, info.json, metadata.json and chars.json files.
     *
     * @throws RuntimeException When the file's prefix differs from its name, its info lacks a required field,
     *                          or an output file cannot be written.
     */
    public function read(string $setFile, string $outputDir): SetData
    {
        $icons = $this->openIcons($outputDir);
        $reader = new JsonReader(JsonReader::FLOATS_AS_STRINGS);
        $fragments = [];
        $entries = [];

        try {
            $reader->open($setFile);
            $reader->read();
            self::write($icons, '{');
            $separator = '';

            while ($reader->read() && $reader->depth() === 1) {
                $key = (string) $reader->name();

                if (in_array($key, self::SEPARATE_KEYS, true)) {
                    $fragments[$key] = JsonFragment::encode($reader);

                    continue;
                }

                self::write($icons, $separator.JsonFragment::encodeString($key).':');
                $separator = ',';

                if ($key === 'icons' || $key === 'aliases') {
                    $entries = [...$entries, ...$this->writeEntries($reader, $icons)];
                } else {
                    $fragments[$key] = JsonFragment::encode($reader);
                    self::write($icons, $fragments[$key]);
                }
            }

            self::write($icons, "}\n");
        } finally {
            fclose($icons);
            $reader->close();
        }

        $prefix = json_decode($fragments['prefix'] ?? 'null');
        $expected = basename($setFile, '.json');

        if ($prefix !== $expected) {
            throw new RuntimeException("Set file [{$setFile}] does not declare the prefix [{$expected}].");
        }

        $info = $this->parseInfo($fragments['info'] ?? 'null', $setFile);
        $this->writeSeparateFiles($outputDir, $prefix, $fragments);

        return new SetData($prefix, $info, $entries);
    }

    /**
     * Returns the value when it is an array, otherwise an empty one.
     *
     * @return array<mixed>
     */
    private static function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * Returns the value when it is a string.
     */
    private static function string(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * Returns the value when it is an integer.
     */
    private static function int(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
    }

    /**
     * Returns the value when it is a boolean.
     */
    private static function bool(mixed $value): ?bool
    {
        return is_bool($value) ? $value : null;
    }

    /**
     * Returns the strings of a JSON array, or null when the value is not one.
     *
     * @return list<string>|null
     */
    private static function strings(mixed $value): ?array
    {
        return is_array($value) && array_is_list($value) ? array_values(array_filter($value, is_string(...))) : null;
    }

    /**
     * Returns the integers of a JSON array, or null when the value is not one.
     *
     * @return list<int>|null
     */
    private static function ints(mixed $value): ?array
    {
        return is_array($value) && array_is_list($value) ? array_values(array_filter($value, is_int(...))) : null;
    }

    /**
     * Writes to an open output file, failing instead of leaving a truncated file behind.
     *
     * @param  resource  $handle
     *
     * @throws RuntimeException When the write fails or is cut short.
     */
    private static function write($handle, string $data): void
    {
        if (@fwrite($handle, $data) !== strlen($data)) {
            throw new RuntimeException('Unable to write '.(stream_get_meta_data($handle)['uri'] ?? 'icons.json').'.');
        }
    }

    /**
     * Opens icons.json for writing, creating the output directory first.
     *
     * @return resource
     *
     * @throws RuntimeException When the directory or the file cannot be created.
     */
    private function openIcons(string $outputDir)
    {
        // `@` keeps Laravel from turning the warning into an ErrorException that does not name the path.
        if (! is_dir($outputDir) && ! @mkdir($outputDir, 0777, true) && ! is_dir($outputDir)) {
            throw new RuntimeException("Unable to create {$outputDir}.");
        }

        $handle = @fopen("{$outputDir}/icons.json", 'wb');

        if ($handle === false) {
            throw new RuntimeException("Unable to write {$outputDir}/icons.json.");
        }

        return $handle;
    }

    /**
     * Writes the icons or aliases object with one entry per line, and returns its entries.
     *
     * @param  resource  $handle
     * @return list<IconEntry>
     */
    private function writeEntries(JsonReader $reader, $handle): array
    {
        if ($reader->type() !== JsonReader::OBJECT) {
            throw new RuntimeException("Set key [{$reader->name()}] is not a JSON object.");
        }

        $depth = $reader->depth();
        $entries = [];
        self::write($handle, '{');

        while ($reader->read() && $reader->depth() > $depth) {
            $name = (string) $reader->name();
            $fragment = JsonFragment::encode($reader);
            $value = json_decode($fragment, true);

            self::write($handle, ($entries === [] ? "\n" : ",\n").JsonFragment::encodeString($name).':'.$fragment);
            $entries[] = new IconEntry($name, is_array($value) && ($value['hidden'] ?? false) === true);
        }

        self::write($handle, "\n}");

        return $entries;
    }

    /**
     * Narrows the info fragment to TSetInfo, keeping only well-typed fields, in Iconify's key order.
     *
     * @return TSetInfo
     *
     * @throws RuntimeException When info lacks name, author.name or license.title.
     */
    private function parseInfo(string $fragment, string $setFile): array
    {
        $info = self::map(json_decode($fragment, true));
        $author = self::map($info['author'] ?? null);
        $license = self::map($info['license'] ?? null);
        $name = self::string($info['name'] ?? null);
        $authorName = self::string($author['name'] ?? null);
        $licenseTitle = self::string($license['title'] ?? null);

        if ($name === null || $authorName === null || $licenseTitle === null) {
            throw new RuntimeException("Set file [{$setFile}] info lacks name, author.name or license.title.");
        }

        $height = $info['height'] ?? null;

        return array_filter([
            'name' => $name,
            'total' => self::int($info['total'] ?? null),
            'version' => self::string($info['version'] ?? null),
            'author' => array_filter([
                'name' => $authorName,
                'url' => self::string($author['url'] ?? null),
            ], static fn (mixed $value): bool => $value !== null),
            'license' => array_filter([
                'title' => $licenseTitle,
                'spdx' => self::string($license['spdx'] ?? null),
                'url' => self::string($license['url'] ?? null),
            ], static fn (mixed $value): bool => $value !== null),
            'samples' => self::strings($info['samples'] ?? null),
            'height' => self::int($height) ?? self::ints($height),
            'displayHeight' => self::int($info['displayHeight'] ?? null),
            'category' => self::string($info['category'] ?? null),
            'tags' => self::strings($info['tags'] ?? null),
            'palette' => self::bool($info['palette'] ?? null),
            'hidden' => self::bool($info['hidden'] ?? null),
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Writes info.json, plus metadata.json and chars.json when the set has their keys.
     *
     * @param  array<string, string>  $fragments  Compact JSON of each root key except icons and aliases.
     */
    private function writeSeparateFiles(string $outputDir, string $prefix, array $fragments): void
    {
        $this->writePretty(
            "{$outputDir}/info.json",
            '{"prefix":'.JsonFragment::encodeString($prefix).','.substr($fragments['info'], 1),
        );

        $metadata = array_intersect_key($fragments, array_flip(self::METADATA_KEYS));

        if ($metadata !== []) {
            $members = array_map(
                fn (string $key, string $fragment): string => JsonFragment::encodeString($key).':'.$fragment,
                array_keys($metadata),
                $metadata,
            );
            $this->writePretty("{$outputDir}/metadata.json", '{'.implode(',', $members).'}');
        }

        if (isset($fragments['chars'])) {
            $this->writePretty("{$outputDir}/chars.json", $fragments['chars']);
        }
    }

    /**
     * Pretty-prints compact JSON to a file, decoding objects as stdClass so empty ones stay objects.
     *
     * @throws RuntimeException When the file cannot be written.
     */
    private function writePretty(string $path, string $compact): void
    {
        $json = json_encode(json_decode($compact, flags: JSON_THROW_ON_ERROR), self::PRETTY)."\n";

        if (@file_put_contents($path, $json) === false) {
            throw new RuntimeException("Unable to write {$path}.");
        }
    }
}
