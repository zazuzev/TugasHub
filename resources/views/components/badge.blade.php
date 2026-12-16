@props(['tone' => 'gray'])

@php
    $tones = [
        'gray' => 'bg-background text-muted',
        'success' => 'bg-success/10 text-success',
        'warning' => 'bg-warning/10 text-warning',
        'danger' => 'bg-danger/10 text-danger',
    ];
@endphp

<span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $tones[$tone] ?? $tones['gray'] }}">{{ $slot }}</span>
