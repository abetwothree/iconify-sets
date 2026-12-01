{!! '<?php' !!}

declare(strict_types=1);

namespace IconifySet;

/**
@if ($linked)
 * @see https://icon-sets.iconify.design/{!! $prefix !!}/
@endif
 * @see https://icones.js.org/collection/{!! $prefix !!}
 */
enum {!! $className !!}: string
{
@foreach ($cases as $case)
@if ($case['hidden'])
    /**
     * @deprecated Iconify removed this icon from the set but still serves it.
     * @see https://icones.js.org/collection/{!! $prefix !!}?icon={!! $prefix !!}:{!! $case['name'] !!}
     */
@else
    /** @see https://icones.js.org/collection/{!! $prefix !!}?icon={!! $prefix !!}:{!! $case['name'] !!} */
@endif
    case {!! $case['case'] !!} = '{!! $prefix !!}:{!! $case['name'] !!}';
@unless ($loop->last)

@endunless
@endforeach
}
