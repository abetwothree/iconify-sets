# CLAUDE.md

## Guidelines

You must remember to follow all instructions in this CLAUDE.md file, and you must not deviate from them unless they are incorrect and you have a better widely accepted standard from top programmers or largely used projects. You must ensure that the code is clean, well-documented, and follows best practices.

## What is the abetwothree/iconify-sets project?

The `abetwothree/iconify-sets` takes the [iconify/json](https://packagist.org/packages/iconify/json) package and splits it into individual collection icon set packages so PHP/Composer users can install and use only the icon sets they need.

It is a tool, not a library: nothing installs it. It generates one package per set (`iconify-set/{prefix}`, with a PHP enum and the set's JSON files), and a scheduled GitHub Actions sync pushes each changed set to its own repository in the `iconify-set` GitHub organization and tags it with the `iconify/json` version.

- The design is in [docs/superpowers/specs/2026-12-01-iconify-set-packages-design.md](docs/superpowers/specs/2026-12-01-iconify-set-packages-design.md).
- This repository's code lives in `AbeTwoThree\IconifySets\`. The `IconifySet\` namespace belongs to the generated sets only.
- Generated set code must run on PHP 8.1, even though this repository requires PHP 8.4.
- Generated output goes to `sets/`, which is never committed.

## Commands and their descriptions

- Install dependencies: `composer install`
- Run tests with coverage: `composer test-cov` in parallel mode to run faster.
  - Run tests without coverage: `composer test` in parallel mode to run faster.
- Run linter: `composer lint`
- Generate sets locally: `vendor/bin/testbench iconify-sets:generate --sets=mdi,academicons` (omit `--sets` for all sets)

`composer lint` and `composer analyse` pass `--memory-limit=-1` to PHPStan, so a local `memory_limit` ini does not apply to them. If PHPStan still dies during result-cache revalidation, delete `build/phpstan` and re-run.

## Read Me

The `README.md` at the root of the directory is meant to be a brief overview of the project: what it generates, how the sync works, and the one-time setup the sync needs.

For the key capabilities, they should be extremely brief. Avoid going into any programming details or implementation specifics. If it cannot fit on a single line and quickly scanned, it is way too much detail for the README.

## Docs

The documentation in `docs/` contains detailed information about the project's architecture, components, and functionality. When adding or editing doc files, make sure to provide clear and concise explanations, avoid repeating what the code already self-explains, and focus on describing the purpose and behavior of the code while linking to the relevant source files as the source of truth.

The purpose of the `docs/` directory is to provide AI agents a quick overview of the project's source code. But the code is the actual source of truth, and the documentation should not repeat what is already evident from the code itself.

Keep it extremely concise and focused on the key points with minimal elaboration. The source code is the ultimate reference for implementation details.

## Skills

Do not edit the skills when implementing features or plans. Skills must go through their own implementation process independently of feature or plan development to make sure they are correctly implemented. If you think updates are needed, propose them through the proper channels for skill development rather than modifying them directly in the course of feature or plan work.

## Agent skills

### Issue tracker

Issues live in GitHub Issues for [abetwothree/iconify-sets](https://github.com/abetwothree/iconify-sets), worked through the `gh` CLI. Issues labeled `sync-failure` and `set-removed` are opened by the sync workflow.

### Triage labels

The five default labels: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`.

## To do lists

When it makes sense, create a to-do list when working on a feature or bugfix. Use checkboxes so that it's easy to see what is done and what is left to do.

## Feature descriptions

When you need an explanation for how a feature works, you can read the README.md file. That has all the current documentation for the project.

## Strict mode

All php files must have this line at the top of the file to ensure strict types:

```php
declare(strict_types=1);
```

## PHPStan rules

* All PHPStan code must be at level 10
* Complicated types for arrays, unions, intersections or others must be defined at the top of the file as `@phpstan-type ExampleType = array<string, class-string>` or Similar, and then used in the code as `ExampleType` instead of writing the full complicated type inline. This makes the code more readable and maintainable.
* Make sure to import types from dependent classes, traits or interfaces with `@phpstan-import-type` and use them in the code instead of writing the full type inline. This also makes the code more readable and maintainable.

## How to write comments

This applies to all files, including generated output.

### Comment length

Outright, choose no comments if the code is self explanatory. If a comment is needed, it should be short and to the point.

**At most 3 lines, each at most 120 characters.** Prefer one line, or none.

Say _why_, then stop. Do not restate what the code does, narrate how a decision was reached, or record how something was verified — that belongs in the commit message or the PR. Only a genuinely non-obvious failure mode or an invisible-from-the-code workaround earns more, and even then keep it tight.

This applies to every file type maintained in this repo.

### Comment Format

All functions and methods must have a super simple docblock comment that describes what the function does from an extremely high level overview. E.g. "Calculates the area of a rectangle."

It also needs to include parameter types for its parameters and its return type as shown below.

## Functions and methods style

All functions and methods must have a docblock comment that describes what the function does, its parameters and its return type. The docblock must be in the following format below. 

@param and @return types are only needed if the function accepts arrays or collections. For scalar types, the type can be inferred from the function signature. For arrays and collections, it's important to specify the shape of the elements in the array or collection to provide better documentation and help with static analysis tools like PHPStan.

```php
/**
 * Description of what the function does.
 * 
 * (Optional) What uses this function to accomplish what, and how it fits into the bigger picture of the project.
 * 
 * @param array{height: number, width: number} $param1 Description of the first parameter.
 * @return Collection<int, array{height: number, width: number}> Description of the return type.
 */
function exampleFunction(array $param1, string $param2): Collection {
    // function body
}
```

## Imports

Always use imports for classes. Never inline them like `\ReflectionEnum` without importing it at the top of the file. This makes it clear where the class is coming from and makes the code more readable. Use the class by doing `use ReflectionEnum;` at the top of the file.

## Methods & properties organization in classes

When writing methods & properties in a class they should be ordered in the following way unless organized in a specific way for another reason. The order is as follows:

1. Constants
   1. Public
   2. Protected
   3. Private
2. Static properties
   1. Public
   2. Protected
   3. Private
3. Instance properties
   1. Public
   2. Protected
   3. Private
4. Constructor
5. Public methods
   1. Static methods
   2. Instance methods
6. Protected methods
   1. Static methods
   2. Instance methods
7. Private methods
   1. Static methods
   2. Instance methods

## Code review

`tests/Fixtures/iconify-json` is a small fake `iconify/json` package. `tests/Fixtures/expected` holds the golden files the generator must reproduce from it byte for byte. When generator output changes on purpose, regenerate the golden files and review the diff like code.

`sets/` is generated output. Never review or commit it.

## Git

- Never merge into the `main` branch. That is handled by CI or PRs by the users.

## Documentation

### README.md vs code comments

Documenting features go in README.md to document features for users. The code itself should have comments on all methods as explained above or in the code itself.

### Change log

Do not update the CHANGELOG.md file. That is handled by CI when a new version is released. The CHANGELOG.md file is meant to be a record of changes for users, not for developers to update manually. It is automatically updated based on the commits and PRs that are merged into the main branch and updated when a new version is released.
