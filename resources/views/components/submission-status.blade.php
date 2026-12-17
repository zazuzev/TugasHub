@props(['submission'])

<x-badge :tone="$submission->is_late ? 'warning' : 'success'">{{ $submission->is_late ? 'Terlambat' : 'Tepat waktu' }}</x-badge>
