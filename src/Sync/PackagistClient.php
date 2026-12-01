<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class PackagistClient
{
    /**
     * Creates a client that authenticates Packagist writes as the given user.
     */
    public function __construct(
        private readonly string $username,
        private readonly string $token,
    ) {}

    /**
     * Reads every stable release of a package from Packagist's minified Composer metadata, newest version first.
     *
     * @return non-empty-list<Release>
     *
     * @throws RuntimeException When the package has no stable release.
     */
    public function stableReleases(string $package): array
    {
        $response = $this->request()->get("https://repo.packagist.org/p2/{$package}.json");
        $this->ensureSuccessful($response);

        $packages = $response->json("packages.{$package}");
        $previous = [];
        $releases = [];

        foreach (is_array($packages) ? $packages : [] as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $previous = array_filter([...$previous, ...$entry], static fn (mixed $value): bool => $value !== '__unset');
            $version = $previous['version'] ?? null;
            $time = $previous['time'] ?? null;

            if (is_string($version) && is_string($time) && preg_match('/^\d+(\.\d+)*$/', $version) === 1) {
                $releases[] = new Release($version, CarbonImmutable::parse($time));
            }
        }

        if ($releases === []) {
            throw new RuntimeException("No stable release found for {$package}.");
        }

        usort($releases, static fn (Release $a, Release $b): int => version_compare($b->version, $a->version));

        return $releases;
    }

    /**
     * Tells whether a package is registered on Packagist.
     */
    public function packageExists(string $name): bool
    {
        $response = $this->request()->get("https://packagist.org/packages/{$name}.json");

        return match (true) {
            $response->status() === 200 => true,
            $response->status() === 404 => false,
            default => throw $this->failure($response),
        };
    }

    /**
     * Registers a repository as a new Packagist package, treating one that already exists as registered.
     */
    public function createPackage(string $repositoryUrl): void
    {
        $response = $this->post('https://packagist.org/api/create-package', $repositoryUrl);

        // A retry after a lost response, or a check that raced another run, finds the package registered.
        if ($response->clientError() && stripos($response->body(), 'already exists') !== false) {
            return;
        }

        $this->ensureWritten($response);
    }

    /**
     * Asks Packagist to refresh a package from its repository.
     */
    public function updatePackage(string $repositoryUrl): void
    {
        $this->ensureWritten($this->post('https://packagist.org/api/update-package', $repositoryUrl));
    }

    /**
     * Posts a repository URL to a Packagist write endpoint.
     */
    private function post(string $url, string $repositoryUrl): Response
    {
        return $this->request()
            ->withToken("{$this->username}:{$this->token}")
            ->post($url, ['repository' => $repositoryUrl]);
    }

    /**
     * Builds the shared request: user agent, timeout and retries on connection errors, 429 and 5xx.
     */
    private function request(): PendingRequest
    {
        return Http::withUserAgent('iconify-sets-sync')
            ->acceptJson()
            ->timeout(30)
            ->retry([1000, 3000, 9000], when: static fn (Throwable $e): bool => $e instanceof ConnectionException
                || ($e instanceof RequestException && ($e->response->status() === 429 || $e->response->status() >= 500)), throw: false);
    }

    /**
     * Throws when a read response is not successful.
     */
    private function ensureSuccessful(Response $response): void
    {
        if (! $response->successful()) {
            throw $this->failure($response);
        }
    }

    /**
     * Throws when a write response is not successful or does not report success.
     */
    private function ensureWritten(Response $response): void
    {
        if (! $response->successful() || $response->json('status') !== 'success') {
            throw $this->failure($response);
        }
    }

    /**
     * Builds an exception carrying the status and body, never the token.
     */
    private function failure(Response $response): RuntimeException
    {
        return new RuntimeException("Packagist request failed with status {$response->status()}: {$response->body()}");
    }
}
