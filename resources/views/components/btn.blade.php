@props(['href' => null, 'variant' => 'primary', 'type' => 'button'])

@php
    $styles = [
        'primary' => 'bg-primary text-white hover:bg-primary-hover',
        'secondary' => 'border border-line bg-surface text-ink hover:bg-background',
        'danger' => 'bg-danger text-white hover:opacity-90',
    ];
    $class = 'inline-flex items-center rounded-lg px-3 py-2 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-primary/40 disabled:cursor-not-allowed disabled:opacity-60 '.($styles[$variant] ?? $styles['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
