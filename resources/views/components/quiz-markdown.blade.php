@props(['content'])

<div {{ $attributes->class('quiz-markdown') }}>
    {!! \Illuminate\Support\Str::markdown($content, [
        'html_input' => 'escape',
        'allow_unsafe_links' => false,
        'max_nesting_level' => 20,
        'renderer' => ['soft_break' => "<br>\n"],
    ]) !!}
</div>
