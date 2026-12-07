@extends('layouts.app')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
    <div class="bg-[#111111] border border-zinc-800 rounded-xl p-5">
        <div class="text-xs text-zinc-400 uppercase">Активных эко-акций</div>
        <div class="text-3xl font-bold text-[#C6FF00] mt-1">{{ $stats['events_count'] }}</div>
    </div>
    <div class="bg-[#111111] border border-zinc-800 rounded-xl p-5">
        <div class="text-xs text-zinc-400 uppercase">Волонтёров в движении</div>
        <div class="text-3xl font-bold text-white mt-1">{{ $stats['volunteers_count'] }}</div>
    </div>
    <div class="bg-[#111111] border border-zinc-800 rounded-xl p-5">
        <div class="text-xs text-zinc-400 uppercase">Заработано эко-баллов</div>
        <div class="text-3xl font-bold text-[#C6FF00] mt-1">{{ number_format($stats['total_points']) }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
    <div class="lg:col-span-3">
        <form method="GET" action="{{ route('home') }}" class="flex flex-wrap gap-3 mb-6">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Поиск по названию..."
                   class="flex-1 min-w-[200px] bg-[#111111] border border-zinc-800 rounded-lg px-4 py-2 text-sm text-white focus:border-[#C6FF00] focus:outline-none">
            <select name="category" class="bg-[#111111] border border-zinc-800 rounded-lg px-4 py-2 text-sm text-white">
                <option value="">Все категории</option>
                <option value="cleanup" @selected(request('category') === 'cleanup')>Субботники</option>
                <option value="planting" @selected(request('category') === 'planting')>Озеленение</option>
                <option value="recycling" @selected(request('category') === 'recycling')>Раздельный сбор</option>
                <option value="education" @selected(request('category') === 'education')>Эко-просвещение</option>
            </select>
            <button type="submit" class="px-5 py-2 rounded-lg bg-[#C6FF00] text-black font-semibold text-sm">
                Найти
            </button>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @forelse($events as $event)
                <div class="bg-[#111111] border border-zinc-800 hover:border-[#C6FF00]/60 transition rounded-xl p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-xs mb-2">
                            <span class="px-2.5 py-0.5 rounded bg-zinc-800 text-[#C6FF00] uppercase font-mono">
                                {{ $event->category }}
                            </span>
                            <span class="text-zinc-400">{{ $event->starts_at->format('d.m.Y H:i') }}</span>
                        </div>
                        <h2 class="text-lg font-bold text-white mb-2">
                            <a href="{{ route('events.show', $event) }}" class="hover:text-[#C6FF00]">
                                {{ $event->title }}
                            </a>
                        </h2>
                        <p class="text-sm text-zinc-400 line-clamp-2 mb-4">{{ $event->description }}</p>
                    </div>
                    <div class="pt-3 border-t border-zinc-800/80 flex items-center justify-between text-xs">
                        <span class="text-zinc-300">
                            Мест: <strong>{{ $event->active_registrations_count }} / {{ $event->max_participants }}</strong>
                        </span>
                        <span class="text-[#C6FF00] font-semibold">+{{ $event->eco_points_reward }} баллов</span>
                    </div>
                </div>
            @empty
                <div class="col-span-2 text-center py-12 text-zinc-500">Мероприятий по заданным фильтрам не найдено.</div>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $events->links() }}
        </div>
    </div>

    <aside class="bg-[#111111] border border-zinc-800 rounded-xl p-5 h-fit">
        <h3 class="text-base font-bold text-white mb-4">Топ эко-команд</h3>
        <div class="space-y-3">
            @foreach($topTeams as $idx => $team)
                <div class="flex items-center justify-between text-sm p-2.5 rounded-lg bg-[#050505]">
                    <div>
                        <span class="text-[#C6FF00] font-bold mr-1">#{{ $idx + 1 }}</span>
                        <span class="text-zinc-200">{{ $team->name }}</span>
                    </div>
                    <span class="text-xs font-mono text-zinc-400">{{ $team->total_eco_points }} pts</span>
                </div>
            @endforeach
        </div>
    </aside>
</div>
@endsection
