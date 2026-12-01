{!! '<?php' !!}

declare(strict_types=1);

namespace {!! $namespace !!};

/**
 * @see https://icon-sets.iconify.design/{!! $key !!}/
 * @see https://icones.js.org/collection/{!! $key !!}
 */
enum {!! $enumName !!}: string
{
@foreach ($cases as $caseName => $iconName)
    /** @see https://icones.js.org/collection/{!! $key !!}?icon={!! $iconName !!} */
    case {!! $caseName !!} = '{!! $iconName !!}';
@endforeach
}
