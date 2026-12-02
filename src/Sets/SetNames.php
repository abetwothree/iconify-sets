<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

use Illuminate\Support\Str;
use InvalidArgumentException;

final class SetNames
{
    /**
     * Reserved keywords and reserved class names, compared lowercase. Source: php.net/manual/en/reserved.php.
     */
    private const RESERVED = [
        '__halt_compiler', 'abstract', 'and', 'array', 'as', 'break', 'callable', 'case', 'catch', 'class',
        'clone', 'const', 'continue', 'declare', 'default', 'die', 'do', 'echo', 'else', 'elseif', 'empty',
        'enddeclare', 'endfor', 'endforeach', 'endif', 'endswitch', 'endwhile', 'eval', 'exit', 'extends',
        'final', 'finally', 'fn', 'for', 'foreach', 'function', 'global', 'goto', 'if', 'implements', 'include',
        'include_once', 'instanceof', 'insteadof', 'interface', 'isset', 'list', 'match', 'namespace', 'new', 'or',
        'print', 'private', 'protected', 'public', 'readonly', 'require', 'require_once', 'return', 'static',
        'switch', 'throw', 'trait', 'try', 'unset', 'use', 'var', 'while', 'xor', 'yield',
        'bool', 'false', 'float', 'int', 'iterable', 'mixed', 'never', 'null', 'object', 'parent', 'self',
        'string', 'true', 'void',
    ];

    /**
     * Studly-cases a set prefix into its enum class name.
     *
     * @throws InvalidArgumentException When the prefix does not produce a valid, non-reserved class name.
     */
    public static function className(string $prefix): string
    {
        $className = Str::studly($prefix);

        if (
            preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $className) !== 1
            || in_array(strtolower($className), self::RESERVED, true)
        ) {
            throw new InvalidArgumentException("Set prefix [{$prefix}] does not produce a valid PHP class name.");
        }

        return $className;
    }

    /**
     * Converts an icon name into an enum case name, prefixing digits and reserved words with an underscore.
     */
    public static function caseName(string $iconName): string
    {
        $caseName = '';

        foreach (explode('-', $iconName) as $segment) {
            $segment = (string) preg_replace('/[^a-zA-Z0-9_]/', '_', $segment);
            $caseName .= $segment !== '' && ctype_digit($segment[0]) ? '_'.$segment : ucfirst($segment);
        }

        // PHP rejects `class` as a case name and deprecates `namespace` (8.6).
        return in_array(strtolower($caseName), ['class', 'namespace'], true) ? '_'.$caseName : $caseName;
    }
}
