<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class GitHubClient
{
    /**
     * Creates a client with an organization token and a token for this repository's issues.
     */
    public function __construct(
        private readonly string $token,
        private readonly string $repositoryToken,
    ) {}

    /**
     * Tells whether a repository exists.
     */
    public function repositoryExists(string $owner, string $name): bool
    {
        $response = $this->request($this->token)->get("/repos/{$owner}/{$name}");

        return match (true) {
            $response->status() === 200 => true,
            $response->status() === 404 => false,
            default => throw $this->failure($response),
        };
    }

    /**
     * Creates a public set repository, tolerating one that already exists.
     */
    public function createRepository(string $organization, string $name, string $description, string $homepage): void
    {
        $response = $this->request($this->token)->post("/orgs/{$organization}/repos", [
            'name' => $name,
            'description' => $description,
            'homepage' => $homepage,
            'private' => false,
            'has_issues' => false,
            'has_wiki' => false,
            'has_projects' => false,
        ]);

        $exists = $response->status() === 422 && str_contains($response->body(), 'already exists');

        if (! $response->successful() && ! $exists) {
            throw $this->failure($response);
        }
    }

    /**
     * Replaces a set repository's topics; safe to repeat, so a failed earlier attempt is repaired.
     */
    public function setTopics(string $owner, string $name): void
    {
        $topics = $this->request($this->token)->put("/repos/{$owner}/{$name}/topics", [
            'names' => ['iconify', 'icons', 'php', 'enum'],
        ]);

        if (! $topics->successful()) {
            throw $this->failure($topics);
        }
    }

    /**
     * Opens an issue unless an open one with the same title and label exists; true when it was created.
     */
    public function ensureIssue(string $repository, string $title, string $body, string $label): bool
    {
        $page = 1;

        do {
            $existing = $this->request($this->repositoryToken)->get("/repos/{$repository}/issues", [
                // Open only: a closed issue from an earlier removal must not silence a new one.
                'state' => 'open',
                'labels' => $label,
                'per_page' => 100,
                'page' => $page++,
            ]);

            if (! $existing->successful()) {
                throw $this->failure($existing);
            }

            $issues = $existing->json();

            foreach (is_array($issues) ? $issues : [] as $issue) {
                if (is_array($issue) && ($issue['title'] ?? null) === $title) {
                    return false;
                }
            }
        } while (str_contains($existing->header('Link'), 'rel="next"'));

        // Not retried: a create whose response was lost would open a duplicate issue.
        $created = $this->request($this->repositoryToken, retry: false)->post("/repos/{$repository}/issues", [
            'title' => $title,
            'body' => $body,
            'labels' => [$label],
        ]);

        if (! $created->successful()) {
            throw $this->failure($created);
        }

        return true;
    }

    /**
     * Builds the shared request: headers, bearer token, timeout and, unless disabled, retries on connection errors,
     * 429 and 5xx.
     */
    private function request(string $token, bool $retry = true): PendingRequest
    {
        $request = Http::baseUrl('https://api.github.com')
            ->withUserAgent('iconify-sets-sync')
            ->withHeaders(['Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28'])
            ->withToken($token)
            ->timeout(30);

        return ! $retry ? $request : $request->retry([1000, 3000, 9000], when: static fn (Throwable $e): bool => $e instanceof ConnectionException
                || ($e instanceof RequestException && ($e->response->status() === 429 || $e->response->status() >= 500)), throw: false);
    }

    /**
     * Builds an exception carrying the status and body, never a token.
     */
    private function failure(Response $response): RuntimeException
    {
        return new RuntimeException("GitHub request failed with status {$response->status()}: {$response->body()}");
    }
}
