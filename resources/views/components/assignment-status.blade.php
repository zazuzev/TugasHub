@props(['status'])

@php
    $map = [
        'draft' => ['gray', 'Draf'],
        'published' => ['success', 'Terbit'],
        'archived' => ['warning', 'Diarsipkan'],
    ];
    [$tone, $label] = $map[$status->value];
@endphp

<x-badge :tone="$tone">{{ $label }}</x-badge>
