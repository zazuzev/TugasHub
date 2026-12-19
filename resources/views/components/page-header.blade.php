@props(['title'])

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h2 class="min-w-0 break-words text-xl font-bold">{{ $title }}</h2>
    <div class="flex flex-wrap gap-2">{{ $slot }}</div>
</div>
