<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

use AbeTwoThree\IconifySets\Source\IconifySource;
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
     * A full run empties the output root first; a filtered run replaces only the chosen set folders.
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

        if ($only === []) {
            $files->deleteDirectory($outputRoot);
        }

        $files->ensureDirectoryExists($outputRoot);
        $listed = $source->listedPrefixes();
        $generated = [];
        $skipped = [];
        $failed = [];

        foreach ($selected as $prefix) {
            $outputDir = "{$outputRoot}/{$prefix}";

            try {
                $set = $this->sets->generate($source->setPath($prefix), $outputDir, in_array($prefix, $listed, true));
            } catch (Throwable $e) {
                $files->deleteDirectory($outputDir);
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
     * Fails before any write when two prefixes would produce the same enum class.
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

            if (isset($seen[$className])) {
                throw new RuntimeException("Sets '{$seen[$className]}' and '{$prefix}' both map to class '{$className}'.");
            }

            $seen[$className] = $prefix;
        }
    }
}
