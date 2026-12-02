<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sets;

use pcrov\JsonReader\JsonReader;

final class JsonFragment
{
    private const BRACKETS = [
        JsonReader::OBJECT => '{',
        JsonReader::ARRAY => '[',
        JsonReader::END_OBJECT => '}',
        JsonReader::END_ARRAY => ']',
    ];

    private const FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    /**
     * Encodes the value at the reader's current token as compact JSON text.
     *
     * Objects and arrays are walked token by token and leave the reader on their closing token, so the caller's
     * next read() reaches the following sibling. The reader must use FLOATS_AS_STRINGS to keep number text.
     */
    public static function encode(JsonReader $reader): string
    {
        $type = $reader->type();

        if ($type !== JsonReader::OBJECT && $type !== JsonReader::ARRAY) {
            return self::scalar($reader);
        }

        $depth = $reader->depth();
        $json = self::BRACKETS[$type];
        $needsComma = false;

        while ($reader->read()) {
            $type = $reader->type();
            $closes = $type === JsonReader::END_OBJECT || $type === JsonReader::END_ARRAY;

            if (! $closes) {
                $name = $reader->name();
                $json .= ($needsComma ? ',' : '').($name === null ? '' : self::encodeString($name).':');
            }

            $json .= self::BRACKETS[$type] ?? self::scalar($reader);

            if ($closes && $reader->depth() === $depth) {
                break;
            }

            $needsComma = $type !== JsonReader::OBJECT && $type !== JsonReader::ARRAY;
        }

        return $json;
    }

    /**
     * Encodes a string, such as an object key, as compact JSON text.
     */
    public static function encodeString(string $value): string
    {
        return json_encode($value, self::FLAGS);
    }

    /**
     * Encodes the scalar at the reader's current token, keeping a number's source text.
     */
    private static function scalar(JsonReader $reader): string
    {
        $value = $reader->value();

        if ($reader->type() === JsonReader::STRING && is_string($value)) {
            return self::encodeString($value);
        }

        if (is_int($value) || is_string($value)) {
            return (string) $value;
        }

        return json_encode($value, self::FLAGS);
    }
}
