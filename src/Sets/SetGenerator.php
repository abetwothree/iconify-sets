<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Throwable;

/**
 * @phpstan-import-type TSetInfo from SetData
 *
 * @phpstan-type TCase array{case: string, name: string, hidden: bool}
 */
final class SetGenerator
{
    private const HOMEPAGE = 'https://github.com/abetwothree/iconify-sets';

    private const ORGANIZATION_URL = 'https://github.com/iconify-set';

    private const COMPOSER_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        | JSON_THROW_ON_ERROR;

    /**
     * Creates a generator that reads sets with the given reader and renders files with the given views.
     */
    public function __construct(
        private readonly SetReader $reader,
        private readonly ViewFactory $views,
    ) {}

    /**
     * Generates a set's package folder, or returns null and leaves no folder when the set has no icons.
     *
     * @throws UnmanagedFolderException When the output path holds something other than an earlier generated set.
     * @throws RuntimeException When two icon names map to the same enum case name, or a file cannot be written.
     */
    public function generate(string $setFile, string $outputDir, bool $listed): ?GeneratedSet
    {
        if (! SetFolder::isReplaceable($outputDir)) {
            throw UnmanagedFolderException::at($outputDir);
        }

        $files = new Filesystem;
        $files->deleteDirectory($outputDir);

        try {
            $this->claim($outputDir);

            return $this->build($setFile, $outputDir, $listed, $files);
        } catch (Throwable $e) {
            // Ownership was accepted above, so the partial output is ours to remove.
            $files->deleteDirectory($outputDir);

            throw $e;
        }
    }

    /**
     * Writes a generated file, failing with its path instead of Laravel's pathless warning exception.
     *
     * @throws RuntimeException When the file cannot be written.
     */
    private static function put(string $path, string $contents): void
    {
        if (@file_put_contents($path, $contents) === false) {
            throw new RuntimeException("Unable to write {$path}.");
        }
    }

    /**
     * Escapes the characters that break a Markdown table cell, heading or link text.
     */
    private static function escape(string $text): string
    {
        return str_replace('|', '\|', $text);
    }

    /**
     * Builds a Markdown link from raw text, or returns the escaped text when there is no URL.
     */
    private static function link(string $text, ?string $url): string
    {
        $text = self::escape($text);

        return $url === null || $url === '' ? $text : '['.$text.']('.str_replace('|', '%7C', $url).')';
    }

    /**
     * Writes a set's package files into an output folder this generator owns, or returns null for an empty set.
     *
     * @throws RuntimeException When two icon names map to the same enum case name, or a file cannot be written.
     */
    private function build(string $setFile, string $outputDir, bool $listed, Filesystem $files): ?GeneratedSet
    {
        $data = $this->reader->read($setFile, $outputDir);
        $entries = $this->uniqueEntries($data);

        if ($entries === []) {
            $files->deleteDirectory($outputDir);

            return null;
        }

        $cases = $this->cases($data->prefix, $entries);
        $className = SetNames::className($data->prefix);
        $deprecated = count(array_filter($cases, static fn (array $case): bool => $case['hidden']));
        $present = array_values(array_filter(
            ['icons.json', 'info.json', 'metadata.json', 'chars.json'],
            static fn (string $file): bool => is_file("{$outputDir}/{$file}"),
        ));

        $source = "{$outputDir}/src";

        if (! @mkdir($source, 0755, true) && ! is_dir($source)) {
            throw new RuntimeException("Unable to create {$source}.");
        }

        self::put("{$source}/{$className}.php", $this->views->make('iconify-sets::enum', [
            'prefix' => $data->prefix,
            'className' => $className,
            'cases' => $cases,
            'linked' => $listed && ($data->info['hidden'] ?? false) !== true,
        ])->render());
        self::put("{$outputDir}/composer.json", $this->composerJson($data));
        self::put("{$outputDir}/README.md", $this->readme($data, $className, $cases, $deprecated, $listed, $present));

        return new GeneratedSet($data->prefix, $data->info['name'], $className, $outputDir, count($cases), $deprecated);
    }

    /**
     * Recreates the output folder holding a marker composer.json, so an interrupted run leaves a replaceable folder.
     *
     * @throws RuntimeException When the folder or the marker cannot be written.
     */
    private function claim(string $outputDir): void
    {
        if (! @mkdir($outputDir, 0755, true) && ! is_dir($outputDir)) {
            throw new RuntimeException("Unable to create {$outputDir}.");
        }

        self::put("{$outputDir}/composer.json", json_encode(['type' => 'iconify-set'], self::COMPOSER_FLAGS)."\n");
    }

    /**
     * Keeps the first entry of each name, so an icon wins over an alias of the same name.
     *
     * @return list<IconEntry>
     */
    private function uniqueEntries(SetData $data): array
    {
        $unique = [];

        foreach ($data->entries as $entry) {
            $unique[$entry->name] ??= $entry;
        }

        return array_values($unique);
    }

    /**
     * Maps entries to enum cases sorted by icon name, failing on two names with one case name.
     *
     * @param  list<IconEntry>  $entries
     * @return list<TCase>
     */
    private function cases(string $prefix, array $entries): array
    {
        $byCase = [];

        foreach ($entries as $entry) {
            $case = SetNames::caseName($entry->name);

            if (isset($byCase[$case])) {
                throw new RuntimeException(
                    "Icons '{$byCase[$case]}' and '{$entry->name}' in set '{$prefix}' both map to enum case '{$case}'."
                );
            }

            $byCase[$case] = $entry->name;
        }

        $sorted = array_map(static fn (IconEntry $entry): string => $entry->name, $entries);
        sort($sorted, SORT_STRING);
        $hidden = [];

        foreach ($entries as $entry) {
            $hidden[$entry->name] = $entry->hidden;
        }

        return array_map(static fn (string $name): array => [
            'case' => SetNames::caseName($name),
            'name' => $name,
            'hidden' => $hidden[$name],
        ], $sorted);
    }

    /**
     * Encodes the set's composer.json.
     */
    private function composerJson(SetData $data): string
    {
        $info = $data->info;
        $spdx = $info['license']['spdx'] ?? null;

        return json_encode(array_filter([
            'name' => "iconify-set/{$data->prefix}",
            'description' => "{$info['name']} from Iconify: a PHP enum of every icon name, plus the set's Iconify JSON data.",
            'type' => 'iconify-set',
            'keywords' => ['iconify', 'icons', 'enum', $data->prefix],
            'homepage' => self::HOMEPAGE,
            'license' => $spdx,
            'support' => [
                'issues' => self::HOMEPAGE.'/issues',
                'source' => self::ORGANIZATION_URL."/{$data->prefix}",
            ],
            'require' => ['php' => '^8.1'],
            'autoload' => ['psr-4' => ['IconifySet\\' => 'src/']],
        ], static fn (mixed $value): bool => $value !== null), self::COMPOSER_FLAGS)."\n";
    }

    /**
     * Renders the set's README.
     *
     * @param  list<TCase>  $cases
     * @param  list<string>  $present  The JSON files written next to the enum.
     */
    private function readme(SetData $data, string $className, array $cases, int $deprecated, bool $listed, array $present): string
    {
        $info = $data->info;
        $hidden = ($info['hidden'] ?? false) === true;
        $name = self::escape($info['name']);
        $sample = $this->sample($info, $cases);

        return $this->views->make('iconify-sets::readme', [
            'prefix' => $data->prefix,
            'className' => $className,
            'name' => $name,
            'nameLink' => $hidden || ! $listed ? $name : "[{$name}](https://icon-sets.iconify.design/{$data->prefix}/)",
            'hidden' => $hidden,
            'listed' => $listed,
            'package' => "iconify-set/{$data->prefix}",
            'repo' => self::HOMEPAGE,
            'sample' => $sample,
            'sampleCase' => SetNames::caseName($sample),
            'author' => self::link($info['author']['name'], $info['author']['url'] ?? null),
            'license' => $this->license($info),
            'details' => $this->details($data, $deprecated),
            'files' => $this->files($className, $present),
        ])->render();
    }

    /**
     * Picks the usage example's icon: a visible sample, else any visible icon, else the first icon.
     *
     * @param  TSetInfo  $info
     * @param  list<TCase>  $cases
     */
    private function sample(array $info, array $cases): string
    {
        $visible = [];

        foreach ($cases as $case) {
            if (! $case['hidden']) {
                $visible[] = $case['name'];
            }
        }

        foreach ($info['samples'] ?? [] as $sample) {
            if (in_array($sample, $visible, true)) {
                return $sample;
            }
        }

        return $visible[0] ?? $cases[0]['name'];
    }

    /**
     * Builds the license link with its SPDX identifier.
     *
     * @param  TSetInfo  $info
     */
    private function license(array $info): string
    {
        $license = $info['license'];
        $spdx = $license['spdx'] ?? null;

        return self::link($license['title'], $license['url'] ?? null).($spdx === null ? '' : ' (`'.$spdx.'`)');
    }

    /**
     * Builds the details table rows, skipping fields the set does not provide.
     *
     * @return array<string, string>
     */
    private function details(SetData $data, int $deprecated): array
    {
        $info = $data->info;
        $height = $info['height'] ?? null;
        $palette = $info['palette'] ?? null;

        return array_filter([
            'Iconify prefix' => "`{$data->prefix}`",
            'Icons' => isset($info['total']) ? number_format($info['total']) : null,
            'Deprecated icons' => number_format($deprecated).' (hidden by Iconify, still rendered)',
            'Author' => self::link($info['author']['name'], $info['author']['url'] ?? null),
            'License' => $this->license($info),
            'Category' => isset($info['category']) ? self::escape($info['category']) : null,
            'Upstream version' => isset($info['version']) ? self::escape($info['version']) : null,
            'Grid height' => $height === null ? null : implode('px, ', (array) $height).'px',
            'Colors' => $palette === null ? null : ($palette ? 'Multicolor (fixed palette)' : 'Monotone (uses `currentColor`)'),
            'Tags' => isset($info['tags']) && $info['tags'] !== [] ? self::escape(implode(', ', $info['tags'])) : null,
        ], static fn (?string $value): bool => $value !== null && $value !== '');
    }

    /**
     * Lists the package's files with their descriptions for the README table.
     *
     * @param  list<string>  $present
     * @return list<array{path: string, contents: string}>
     */
    private function files(string $className, array $present): array
    {
        $contents = [
            'icons.json' => 'The full Iconify JSON for the set: icons, aliases and SVG bodies',
            'info.json' => "The set's prefix and info, as in the npm package",
            'metadata.json' => 'Categories, themes, prefixes and suffixes',
            'chars.json' => 'Character codes mapped to icon names',
        ];
        $rows = [['path' => "src/{$className}.php", 'contents' => "The `IconifySet\\{$className}` enum"]];

        foreach ($present as $file) {
            $rows[] = ['path' => $file, 'contents' => $contents[$file]];
        }

        return $rows;
    }
}
