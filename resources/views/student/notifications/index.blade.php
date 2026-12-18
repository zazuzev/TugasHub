@extends('layouts.dashboard')

@section('title', 'Notifikasi')
@section('heading', 'Notifikasi')

@section('content')
    <x-page-header title="Notifikasi Anda">
        @if ($unread > 0)
            <form method="POST" action="{{ route('student.notifications.read-all') }}">
                @csrf
                <x-btn type="submit" variant="secondary">Tandai semua dibaca ({{ $unread }})</x-btn>
            </form>
        @endif
    </x-page-header>

    @if ($notifications->isEmpty())
        <x-empty message="Belum ada notifikasi. Info tugas baru, pengingat deadline, dan nilai akan muncul di sini." />
    @else
        <ul class="divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface">
            @foreach ($notifications as $item)
                <li class="flex flex-wrap items-start justify-between gap-3 px-4 py-3 {{ $item->read_at ? '' : 'bg-primary/5' }}">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold">
                            @unless ($item->read_at) <span class="mr-1 inline-block h-2 w-2 rounded-full bg-primary" aria-label="Belum dibaca"></span> @endunless
                            {{ $item->title }}
                        </p>
                        <p class="mt-1 text-sm text-muted">{{ $item->message }}</p>
                        <p class="mt-1 text-xs text-muted">{{ $item->created_at->diffForHumans() }}</p>
                    </div>
                    @if ($item->url())
                        <x-btn variant="secondary" :href="route('student.notifications.open', $item->id)">Buka</x-btn>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
@endsection
