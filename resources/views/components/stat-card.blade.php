@props(['label', 'value', 'tone' => 'primary'])

@php
    $tones = ['primary' => 'text-primary', 'success' => 'text-success', 'warning' => 'text-warning', 'danger' => 'text-danger'];
@endphp

<div class="rounded-xl border border-line bg-surface p-5">
    <p class="text-sm text-muted">{{ $label }}</p>
    <p class="mt-2 text-3xl font-bold {{ $tones[$tone] ?? $tones['primary'] }}">{{ $value }}</p>
</div>
