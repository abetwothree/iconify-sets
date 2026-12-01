<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

use AbeTwoThree\IconifySets\Source\IconifySource;
use DirectoryIterator;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class Generator
{
    /**
     * Creates a generator that builds each set's package with the given set generator.
     */
    public function __construct(private readonly SetGenerator $sets) {}

    /**
     * Generates the chosen sets, or every set when none are chosen, under the output root.
     *
     * A full run first removes every set folder under the output root; a filtered run replaces only the chosen ones.
     * A set that fails to generate leaves no folder and is reported, while the other sets still generate.
     *
     * @param  list<string>  $only  Prefixes to generate; empty means all.
     *
     * @throws InvalidArgumentException When a chosen prefix does not exist in the source.
     * @throws RuntimeException When two prefixes map to the same class name.
     */
    public function generate(IconifySource $source, string $outputRoot, array $only = []): GenerationResult
    {
        $all = $source->prefixes();

        foreach ($only as $prefix) {
            if (! in_array($prefix, $all, true)) {
                throw new InvalidArgumentException("Unknown icon set prefix: {$prefix}");
            }
        }

        $this->assertUniqueClassNames($all);

        $selected = $only === [] ? $all : array_values(array_intersect($all, $only));
        $files = new Filesystem;
        // Read before deleting, so a broken listing fails the run without wiping the packages.
        $listed = $source->listedPrefixes();

        if ($only === []) {
            $this->deleteSetFolders($files, $outputRoot);
        }

        $files->ensureDirectoryExists($outputRoot);
        $generated = [];
        $skipped = [];
        $failed = [];

        foreach ($selected as $prefix) {
            $outputDir = "{$outputRoot}/{$prefix}";

            try {
                $set = $this->sets->generate($source->setPath($prefix), $outputDir, in_array($prefix, $listed, true));
            } catch (Throwable $e) {
                // A refused folder was never written to, so it is not ours to delete.
                if (! $e instanceof UnmanagedFolderException) {
                    $files->deleteDirectory($outputDir);
                }

                $failed[$prefix] = $e->getMessage();

                continue;
            }

            if ($set === null) {
                $skipped[] = $prefix;
            } else {
                $generated[$prefix] = $set;
            }
        }

        return new GenerationResult($generated, $skipped, $failed);
    }

    /**
     * Deletes the generated set folders under the output root and leaves everything else in place.
     *
     * The output root can be any folder, even a checkout, so only folders whose composer.json is an iconify-set go.
     */
    private function deleteSetFolders(Filesystem $files, string $outputRoot): void
    {
        if (! is_dir($outputRoot)) {
            return;
        }

        // Enumerated literally: glob would read brackets in the root path as a pattern.
        foreach (new DirectoryIterator($outputRoot) as $entry) {
            $directory = $entry->getPathname();

            if (! $entry->isDot() && $entry->isDir() && SetFolder::isGenerated($directory)) {
                $files->deleteDirectory($directory);
            }
        }
    }

    /**
     * Fails before any write when two prefixes would produce the same enum class, ignoring case as PHP does.
     *
     * @param  list<string>  $prefixes
     *
     * @throws RuntimeException When two prefixes map to the same class name.
     */
    private function assertUniqueClassNames(array $prefixes): void
    {
        $seen = [];

        foreach ($prefixes as $prefix) {
            try {
                $className = SetNames::className($prefix);
            } catch (InvalidArgumentException) {
                // An empty set may have an unusable name (e.g. `empty`); SetGenerator rejects it only if it has icons.
                continue;
            }

            // PHP class names are case-insensitive, so FooBar and Foobar cannot both load.
            $key = strtolower($className);

            if (isset($seen[$key])) {
                throw new RuntimeException("Sets '{$seen[$key]}' and '{$prefix}' both map to class '{$className}'.");
            }

            $seen[$key] = $prefix;
        }
    }
}
