<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

use FilesystemIterator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use InvalidArgumentException;
use RuntimeException;
use SplFileInfo;

final class SetRepository
{
    /**
     * Creates a handle on one set's repository, cloned into the given working directory.
     */
    public function __construct(
        private readonly string $remoteUrl,
        private readonly string $directory,
        private readonly string $gitName,
        private readonly string $gitEmail,
    ) {}

    /**
     * Replaces the working directory with a fresh shallow clone of the remote.
     */
    public function clone(): void
    {
        $this->delete();
        File::ensureDirectoryExists(dirname($this->directory));

        $this->git(['-c', 'init.defaultBranch=main', 'clone', '--depth', '1', $this->remoteUrl, basename($this->directory)], dirname($this->directory));
    }

    /**
     * Swaps the cloned working tree for the source tree, keeping only `.git`.
     */
    public function replaceContents(string $sourceDirectory): void
    {
        $this->guardDirectory();

        if (! is_dir($sourceDirectory)) {
            throw new InvalidArgumentException("The source directory {$sourceDirectory} does not exist.");
        }

        foreach (new FilesystemIterator($this->directory, FilesystemIterator::CURRENT_AS_FILEINFO | FilesystemIterator::SKIP_DOTS) as $entry) {
            if (! $entry instanceof SplFileInfo || $entry->getFilename() === '.git') {
                continue;
            }

            $path = $entry->getPathname();
            $entry->isDir() && ! $entry->isLink() ? File::deleteDirectory($path) : File::delete($path);
        }

        if (! File::copyDirectory($sourceDirectory, $this->directory)) {
            throw new RuntimeException("Could not copy {$sourceDirectory} into {$this->directory}.");
        }
    }

    /**
     * Stages everything and tells whether the working tree differs from the last commit.
     */
    public function hasChanges(): bool
    {
        $this->git(['add', '--all']);

        return trim($this->git(['status', '--porcelain'])) !== '';
    }

    /**
     * Tells whether the remote already has the given tag.
     */
    public function remoteTagExists(string $tag): bool
    {
        return trim($this->git(['ls-remote', '--tags', 'origin', "refs/tags/{$tag}"])) !== '';
    }

    /**
     * Stages and commits everything, then pushes the branch and its new tag in one atomic push, never forcing.
     */
    public function commitTagAndPush(string $message, string $tag): void
    {
        $this->git(['add', '--all']);
        $this->git(['-c', "user.name={$this->gitName}", '-c', "user.email={$this->gitEmail}", 'commit', '-m', $message]);
        $this->git(['tag', $tag]);
        $this->git(['push', '--atomic', 'origin', 'HEAD:refs/heads/main', "refs/tags/{$tag}"]);
    }

    /**
     * Removes the working directory.
     */
    public function delete(): void
    {
        $this->guardDirectory();

        File::deleteDirectory($this->directory);
    }

    /**
     * Refuses to operate on an empty directory path so a deletion can never escape the working directory.
     */
    private function guardDirectory(): void
    {
        if (trim($this->directory, '/\\') === '') {
            throw new InvalidArgumentException('The repository directory must not be empty.');
        }
    }

    /**
     * Runs git with an argument array and returns its standard output, throwing on failure.
     *
     * @param  list<string>  $arguments
     */
    private function git(array $arguments, ?string $workingDirectory = null): string
    {
        return Process::path($workingDirectory ?? $this->directory)
            ->timeout(600)
            ->run(['git', ...$arguments])
            ->throw()
            ->output();
    }
}
