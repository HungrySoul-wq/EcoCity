@extends('layouts.app')

@section('title', 'Заявки в команду «' . $team->name . '» — EcoCity')

@section('content')
@php
    use App\Enums\TeamApplicationStatus;
    use App\Support\DateTimeHelper;
@endphp
<div class="page-header">
    <div>
        <h1 class="page-title">Заявки на вступление в «{{ $team->name }}»</h1>
        <p class="page-subtitle">Управление входящими заявками волонтёров</p>
    </div>
    <a href="{{ route('teams.show', $team) }}" class="btn btn-secondary">← Назад к команде</a>
</div>

@if($requests->isEmpty())
    <div class="card card-surface">
        <p style="margin:0;">Заявок на вступление в команду пока не поступало.</p>
    </div>
@else
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Кандидат</th>
                    <th>Комментарий</th>
                    <th>Дата подачи</th>
                    <th>Статус</th>
                    <th>Решение</th>
                </tr>
            </thead>
            <tbody>
                @foreach($requests as $req)
                    <tr>
                        <td>
                            <strong>{{ $req->user->name }}</strong>
                            <div class="form-hint">{{ $req->user->email }} · {{ $req->user->formatted_phone }}</div>
                        </td>
                        <td>{{ $req->comment ?: '—' }}</td>
                        <td>{{ DateTimeHelper::format($req->created_at) }}</td>
                        <td><span class="badge {{ $req->status->badgeClass() }}">{{ $req->status->label() }}</span></td>
                        <td>
                            @if($req->status === TeamApplicationStatus::Pending)
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <form method="POST" action="{{ route('teams.join-requests.review', [$team, $req]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="decision" value="approve">
                                        <button type="submit" class="btn btn-primary btn-sm">Принять</button>
                                    </form>
                                    <form method="POST" action="{{ route('teams.join-requests.review', [$team, $req]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="decision" value="reject">
                                        <button type="submit" class="btn btn-danger btn-sm">Отклонить</button>
                                    </form>
                                </div>
                            @else
                                <span class="form-hint">{{ DateTimeHelper::format($req->reviewed_at) }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('components.pagination', ['paginator' => $requests])
@endif
@endsection
