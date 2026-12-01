<?php

declare(strict_types=1);

namespace IconifySet\Reserved;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use pcrov\JsonReader\JsonReader;

/**
 * @phpstan-import-type TCollection from Splitter
 */
class Packager
{
    public function __construct(
        private Paths $paths,
        private Filesystem $filesystem,
    ) {}

    /** @param TCollection $data */
    public function package(string $key, array $data): void
    {
        // Step 1: create if not exists folder in the sets directory for the given key
        $folderPath = $this->createFolder($key);
        // Step 2: copy json file to the created folder "json" folder
        $this->copyJsonFile($key, $folderPath);
        // Step 3: create the metadata json file within the created folder from the data array
        $this->createFile($key . '/json/metadata.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        // Step 4: create the "src" folder within the created folder if it does not exist
        $this->createFolder($key . '/src');
        // Step 5: create the composer.json folder
        $this->createComposerFile($key, $data);
        // Step 6: create the enum file within the "src" folder based on the json data
            // Should be Key/Value string backed enum of each icon name
        $this->createEnumFile($key, $data);
        // Step 7: create/update README.md file within the created folder with collection details
        $this->createReadmeFile($key, $data);
    }

    /** @param TCollection $data */
    private function createReadmeFile(string $key, array $data): int|bool
    {
        $name = $data['name'];
        $hidden = $data['hidden'] ?? false;
        $author = $this->markdownLink($data['author']['name'], $data['author']['url'] ?? null);
        $license = $this->markdownLink($data['license']['title'], $data['license']['url'] ?? null);
        $sample = $data['samples'][0] ?? null;

        $details = [
            'Iconify prefix' => "`{$key}`",
            'Icons' => number_format($data['total']),
            'Author' => $author,
            'License' => $license . (! empty($data['license']['spdx']) ? " (`{$data['license']['spdx']}`)" : ''),
            'Category' => $data['category'] ?? null,
            'Upstream version' => $data['version'] ?? null,
            'Grid height' => isset($data['height']) ? "{$data['height']}px" : null,
            'Colors' => $data['palette'] ? 'Multicolor (fixed palette)' : 'Monotone (uses `currentColor`)',
            'Tags' => ! empty($data['tags']) ? implode(', ', $data['tags']) : null,
        ];

        return $this->createFile(
            $key . '/README.md',
            view('reserved::readme', [
                'key' => $key,
                'name' => $name,
                'hidden' => $hidden,
                // Hidden sets are not listed on icon-sets.iconify.design, so do not link to a page there
                'nameLink' => $hidden ? $name : "[{$name}](https://icon-sets.iconify.design/{$key}/)",
                'package' => 'iconify-set/' . $key,
                'namespace' => $this->enumNamespace($key),
                'enumName' => Str::studly($key),
                'repo' => 'https://github.com/abetwothree/iconify-sets',
                'author' => $author,
                'license' => $license,
                'sample' => $sample,
                'sampleCase' => $sample === null ? null : $this->enumCaseName($sample),
                'details' => array_filter($details, fn ($value) => $value !== null && $value !== ''),
            ])->render(),
        );
    }

    private function enumNamespace(string $key): string
    {
        return 'IconifySet\\' . Str::studly($key);
    }

    private function markdownLink(string $text, ?string $url): string
    {
        return $url ? "[{$text}]({$url})" : $text;
    }

    public function createEnumFile(string $key, array $data): int|bool
    {
        $enumName = Str::studly($key);

        $iconNames = $this->readIconNames($this->paths->jsonFilesPath . '/' . $key . '.json');

        /** @var array<string, string> $cases case name => icon name */
        $cases = [];
        foreach ($iconNames as $iconName) {
            $caseName = $this->enumCaseName($iconName);

            if (isset($cases[$caseName])) {
                throw new \RuntimeException(
                    "Icons '{$cases[$caseName]}' and '{$iconName}' in set '{$key}' both map to enum case '{$caseName}'."
                );
            }

            $cases[$caseName] = $key . ':' . $iconName;
        }

        return $this->createFile(
            $key . '/src/' . $enumName . '.php',
            view('reserved::enum', [
                'key' => $key,
                'namespace' => $this->enumNamespace($key),
                'enumName' => $enumName,
                'cases' => $cases,
            ])->render(),
        );
    }

    /**
     * Icon names live in the set's own JSON file, not in collections.json. Aliases resolve to a
     * parent icon (see IconFinder::appendAliasChain in laravel-iconify-api), so they are valid
     * names too. The file is streamed because the largest sets (fluent-emoji is ~100MB) do not
     * fit in memory once decoded, and only the keys are needed, not the SVG bodies.
     *
     * @return list<string>
     */
    private function readIconNames(string $jsonPath): array
    {
        $reader = new JsonReader;
        $reader->open($jsonPath);
        $reader->read(); // root object
        $reader->read(); // first root property

        $iconNames = [];

        while ($reader->depth() === 1) {
            if (in_array($reader->name(), ['icons', 'aliases'], true) && $reader->type() === JsonReader::OBJECT) {
                $reader->read(); // first icon or alias

                while ($reader->depth() === 2) {
                    $iconNames[] = (string) $reader->name();
                    $reader->next();
                }
            } else {
                $reader->next();
            }
        }

        $reader->close();

        $iconNames = array_values(array_unique($iconNames));
        sort($iconNames);

        return $iconNames;
    }

    /**
     * "account-check" -> AccountCheck.
     *
     * A segment that starts with a digit has no capital letter to mark where it begins, so it
     * gets a "_" separator instead: "1-2-3" -> _1_2_3 and "a-1" -> A_1, which keeps them apart
     * from "123" -> _123 and "a1" -> A1. A leading digit also needs the "_" to be a valid name,
     * and so does "class", which enums cannot use as a case name.
     */
    private function enumCaseName(string $iconName): string
    {
        $caseName = '';

        foreach (explode('-', $iconName) as $segment) {
            $segment = (string) preg_replace('/[^a-zA-Z0-9_]/', '_', $segment);

            $caseName .= $segment !== '' && ctype_digit($segment[0])
                ? '_' . $segment
                : ucfirst($segment);
        }

        if (strtolower($caseName) === 'class') {
            $caseName = '_' . $caseName;
        }

        return $caseName;
    }

    private function createComposerFile(string $key, array $data): int|bool
    {
        $composerData = [
            'name' => 'iconify-set/' . $key,
            'description' => $data['description'] ?? '',
            'homepage' => 'https://github.com/abetwothree/iconify-sets',
            // No "version": Packagist takes versions from git tags, and skips a tag whose
            // composer.json has a version that does not match it
            'license' => $data['license']['spdx'] ?? '',
            // Must match the namespace createEnumFile() writes into src/
            'autoload' => [
                'psr-4' => [
                    $this->enumNamespace($key) . '\\' => 'src/',
                ],
            ],
        ];

        return $this->createFile($key . '/composer.json', json_encode($composerData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function copyJsonFile(string $key, string $folderPath): bool
    {
        $sourcePath = $this->paths->jsonFilesPath . '/' . $key . '.json';
        $destinationPath = $folderPath . '/json/' . $key . '.json';

        if (! $this->filesystem->exists($folderPath . '/json')) {
            $this->filesystem->makeDirectory($folderPath . '/json');
        }

        return $this->filesystem->copy($sourcePath, $destinationPath);
    }

    private function createFile(string $path, string $content): int|bool
    {
        $path = $this->paths->setsPath . '/' . $path;
        return $this->filesystem->put($path, $content);
    }

    private function createFolder(string $key): string
    {
        $path = $this->paths->setsPath . '/' . $key;

        if (!$this->filesystem->exists($path)) {
            $this->filesystem->makeDirectory($path, recursive: true);
        }

        return $path;
    }
}
