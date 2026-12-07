@extends('layouts.app')

@section('title', 'Аналитика и журнал аудита — EcoCity')

@section('content')
<h1 class="text-2xl font-bold text-white mb-6">Сводная аналитика платформы (Модули H и I)</h1>

<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
    <div class="bg-[#111111] border border-zinc-800 rounded-xl p-4">
        <div class="text-xs text-zinc-400">Пользователей</div>
        <div class="text-2xl font-bold text-white mt-1">{{ $summary['total_users'] }}</div>
    </div>
    <div class="bg-[#111111] border border-zinc-800 rounded-xl p-4">
        <div class="text-xs text-zinc-400">Всего акций</div>
        <div class="text-2xl font-bold text-white mt-1">{{ $summary['total_events'] }}</div>
    </div>
    <div class="bg-[#111111] border border-zinc-800 rounded-xl p-4">
        <div class="text-xs text-zinc-400">Завершено</div>
        <div class="text-2xl font-bold text-[#C6FF00] mt-1">{{ $summary['completed_events'] }}</div>
    </div>
    <div class="bg-[#111111] border border-zinc-800 rounded-xl p-4">
        <div class="text-xs text-zinc-400">Регистраций</div>
        <div class="text-2xl font-bold text-white mt-1">{{ $summary['total_registrations'] }}</div>
    </div>
    <div class="bg-[#111111] border border-zinc-800 rounded-xl p-4">
        <div class="text-xs text-zinc-400">Начислено баллов</div>
        <div class="text-2xl font-bold text-[#C6FF00] mt-1">{{ $summary['total_points_awarded'] }}</div>
    </div>
</div>

<div class="bg-[#111111] border border-zinc-800 rounded-xl p-6 mb-8">
    <h2 class="text-lg font-bold text-white mb-4">Статистика по категориям</h2>
    <table class="w-full text-sm text-left">
        <thead class="text-xs text-zinc-400 border-b border-zinc-800">
            <tr>
                <th class="py-2">Категория</th>
                <th class="py-2">Количество акций</th>
                <th class="py-2">Общая вместимость</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-800">
            @foreach($categoryStats as $row)
                <tr>
                    <td class="py-2 font-mono text-[#C6FF00]">{{ $row->category }}</td>
                    <td class="py-2">{{ $row->total_events }}</td>
                    <td class="py-2">{{ $row->total_capacity }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="bg-[#111111] border border-zinc-800 rounded-xl p-6">
    <h2 class="text-lg font-bold text-white mb-4">Журнал аудита действий (Audit Log)</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="text-zinc-400 border-b border-zinc-800">
                <tr>
                    <th class="py-2">Время</th>
                    <th class="py-2">Пользователь</th>
                    <th class="py-2">Действие</th>
                    <th class="py-2">Сущность</th>
                    <th class="py-2">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @foreach($auditLogs as $log)
                    <tr>
                        <td class="py-2 text-zinc-400">{{ $log->created_at->format('d.m.Y H:i:s') }}</td>
                        <td class="py-2">{{ $log->user?->email ?? 'System' }}</td>
                        <td class="py-2 font-mono text-[#C6FF00]">{{ $log->action }}</td>
                        <td class="py-2 text-zinc-300">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                        <td class="py-2 text-zinc-500">{{ $log->ip_address }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $auditLogs->links() }}</div>
</div>
@endsection
