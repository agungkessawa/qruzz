@props(['href' => null, 'variant' => 'primary'])

@php
    $classes = [
        'inline-flex min-h-10 cursor-pointer items-center justify-center rounded-lg px-3.5 py-2 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600',
        'bg-red-700 text-white hover:bg-red-800' => $variant === 'primary',
        'border border-slate-300 bg-white text-slate-800 hover:bg-slate-100' => $variant === 'secondary',
        'text-red-700 hover:bg-red-50' => $variant === 'danger',
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="submit" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
