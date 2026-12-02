<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Tests;

use AbeTwoThree\IconifySets\IconifySetsServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    /**
     * The iconify/json releases that the faked Packagist p2 endpoint reports, newest first; null makes it answer 500.
     *
     * @var list<array{string, string}>|null Version and release time of each release.
     */
    public ?array $iconifyJsonReleases = null;

    /**
     * Whether the faked issues endpoint of this repository answers 403.
     */
    public bool $issuesFail = false;

    protected static string $tempRoot = '';

    /**
     * Gives the test its own temp root, blocks stray HTTP requests and clears the GitHub Actions variables.
     */
    protected function setUp(): void
    {
        self::$tempRoot = sys_get_temp_dir().'/iconify-sets-'.getmypid().'-'.uniqid();
        mkdir(self::$tempRoot, 0777, true);

        parent::setUp();

        Http::preventStrayRequests();
        putenv('GITHUB_STEP_SUMMARY');
        putenv('GITHUB_OUTPUT');
    }

    /**
     * Deletes the test's temp root.
     */
    protected function tearDown(): void
    {
        parent::tearDown();

        (new Filesystem)->deleteDirectory(self::$tempRoot);
    }

    /**
     * Returns the temp root of the test that is currently running.
     */
    public static function currentTempRoot(): string
    {
        return self::$tempRoot;
    }

    /**
     * Points every configured path and remote at the per-test temp root.
     *
     * @param  Application  $app
     */
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('iconify-sets.output_path', tempPath('sets'));
        $app['config']->set('iconify-sets.work_path', tempPath('repositories'));
        $app['config']->set('iconify-sets.manifest_path', tempPath('sets-manifest.json'));
        $app['config']->set('iconify-sets.report_path', tempPath('build/sync-report.md'));
        $app['config']->set('iconify-sets.remote_url', 'file://'.tempPath('remotes').'/{prefix}.git');
        $app['config']->set('iconify-sets.repository', 'abetwothree/iconify-sets');
    }

    /**
     * Registers the package service provider.
     *
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [IconifySetsServiceProvider::class];
    }
}
