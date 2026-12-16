@props(['message'])

<div class="rounded-xl border border-dashed border-line bg-surface p-8 text-center">
    <p class="text-muted">{{ $message }}</p>
    <div class="mt-4">{{ $slot }}</div>
</div>
