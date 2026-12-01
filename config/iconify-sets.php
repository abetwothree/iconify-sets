<?php

declare(strict_types=1);

return [
    'output_path' => env('ICONIFY_SETS_OUTPUT_PATH', dirname(__DIR__).'/sets'),
    'work_path' => dirname(__DIR__).'/build/repositories',
    'manifest_path' => dirname(__DIR__).'/sets-manifest.json',
    'report_path' => dirname(__DIR__).'/build/sync-report.md',
    'organization' => 'iconify-set',
    'repository' => env('GITHUB_REPOSITORY', 'abetwothree/iconify-sets'),
    'remote_url' => 'https://github.com/iconify-set/{prefix}.git',
    'github' => [
        'token' => env('ICONIFY_SETS_GITHUB_TOKEN', ''),
        'repository_token' => env('GITHUB_TOKEN', ''),
    ],
    'packagist' => [
        'username' => env('PACKAGIST_USERNAME', ''),
        'token' => env('PACKAGIST_TOKEN', ''),
    ],
    'git' => [
        'name' => env('ICONIFY_SETS_GIT_NAME', 'iconify-sets[bot]'),
        'email' => env('ICONIFY_SETS_GIT_EMAIL', 'iconify-sets[bot]@users.noreply.github.com'),
    ],
    'size_limit' => 104_857_600,
    'size_warning' => 99_614_720,
    'lag_days' => 3,
    'create_delay_ms' => 1500,
];
