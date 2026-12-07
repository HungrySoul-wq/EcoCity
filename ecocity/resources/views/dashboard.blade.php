@extends('layouts.app')

@section('title', 'Личный кабинет — EcoCity')

@section('content')
<div class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white">{{ $user->name }}</h1>
        <p class="text-sm text-zinc-400">Роль: {{ $user->role }} &bull; Район: {{ $user->district ?? 'Не указан' }}</p>
    </div>
    <div class="px-5 py-3 rounded-xl bg-[#111111] border border-[#C6FF00]">
        <div class="text-xs text-zinc-400">Ваш баланс эко-баллов</div>
        <div class="text-2xl font-bold text-[#C6FF00]">{{ $user->eco_points }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <div class="bg-[#111111] border border-zinc-800 rounded-xl p-6">
        <h2 class="text-lg font-bold text-white mb-4">Мои регистрации</h2>
        <div class="space-y-3">
            @forelse($user->registrations as $reg)
                <div class="p-3 rounded-lg bg-[#050505] border border-zinc-800 flex justify-between items-center text-sm">
                    <div>
                        <a href="{{ route('events.show', $reg->event) }}" class="font-semibold text-white hover:text-[#C6FF00]">
                            {{ $reg->event->title }}
                        </a>
                        <div class="text-xs text-zinc-400">{{ $reg->event->starts_at->format('d.m.Y H:i') }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded bg-zinc-800 text-xs">{{ $reg->status }}</span>
                </div>
            @empty
                <p class="text-sm text-zinc-500">Вы пока не записаны ни на одно мероприятие.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-[#111111] border border-zinc-800 rounded-xl p-6">
        <h2 class="text-lg font-bold text-white mb-4">Уведомления (Queue)</h2>
        <div class="space-y-3">
            @forelse($user->notificationsList as $notif)
                <div class="p-3 rounded-lg bg-[#050505] border border-zinc-800 text-sm">
                    <div class="font-semibold text-[#C6FF00]">{{ $notif->title }}</div>
                    <p class="text-xs text-zinc-300 mt-1">{{ $notif->body }}</p>
                </div>
            @empty
                <p class="text-sm text-zinc-500">Уведомлений пока нет.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
