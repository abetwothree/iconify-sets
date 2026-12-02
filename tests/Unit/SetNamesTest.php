<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sets\SetNames;

it('studly-cases prefixes into class names', function (string $prefix, string $class) {
    expect(SetNames::className($prefix))->toBe($class);
})->with([
    ['mdi', 'Mdi'], ['fluent-emoji', 'FluentEmoji'], ['game-icons', 'GameIcons'], ['academicons', 'Academicons'],
]);

it('rejects prefixes that are not valid class names', function (string $prefix) {
    SetNames::className($prefix);
})->with(['3d-icons', 'list', 'class', 'match', 'string'])->throws(InvalidArgumentException::class);

it('allows soft keywords that PHP accepts as names', fn () => expect(SetNames::className('enum'))->toBe('Enum'));

it('maps icon names to case names', function (string $icon, string $case) {
    expect(SetNames::caseName($icon))->toBe($case);
})->with([
    ['account-check', 'AccountCheck'], ['1-2-3', '_1_2_3'], ['123', '_123'], ['a-1', 'A_1'],
    ['a1', 'A1'], ['class', '_Class'], ['9', '_9'], ['x--y', 'XY'],
    ['namespace', '_Namespace'], ['name-space', '_NameSpace'],
]);
