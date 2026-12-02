<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sets\JsonFragment;
use pcrov\JsonReader\JsonReader;

it('keeps empty objects, number text and unescaped strings', function () {
    $reader = new JsonReader(JsonReader::FLOATS_AS_STRINGS);
    $reader->json('{"a":{"x":[1,2.50,{}],"y":{}},"b":24.0,"d":"é/"}');
    $reader->read();

    expect(JsonFragment::encode($reader))->toBe('{"a":{"x":[1,2.50,{}],"y":{}},"b":24.0,"d":"é/"}');
});

it('leaves the reader on the closing token so read() reaches the next sibling', function () {
    $reader = new JsonReader(JsonReader::FLOATS_AS_STRINGS);
    $reader->json('{"a":{"x":1},"b":2}');
    $reader->read();
    $reader->read();

    expect(JsonFragment::encode($reader))->toBe('{"x":1}');
    $reader->read();
    expect($reader->name())->toBe('b');
});
