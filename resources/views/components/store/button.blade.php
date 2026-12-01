@props(['variant' => 'primary', 'href' => null, 'type' => 'button'])

@php
    $variantClasses = match ($variant) {
        'primary' => 'border-transparent bg-brand text-brand-fg hover:bg-brand/90',
        'accent' => 'border-transparent bg-accent text-accent-fg hover:bg-accent/90',
        'outline' => 'border-neutral-300 bg-white text-neutral-900 hover:border-neutral-900',
    };
    $classes = 'inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 border px-4 py-2.5 text-sm font-bold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand disabled:cursor-not-allowed disabled:opacity-60 '.$variantClasses;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
