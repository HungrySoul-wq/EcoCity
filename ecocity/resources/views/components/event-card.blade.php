@php
    use App\Support\DateTimeHelper;
    $occupied = $event->occupiedSeats();
    $available = max(0, $event->max_participants - $occupied);
@endphp
<article class="event-card">
    <img src="{{ $event->previewImageUrl() }}" alt="{{ $event->title }}" class="event-card-img" width="400" height="225" loading="lazy">
    <div class="event-card-body">
        <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap; align-items:center;">
            <span class="badge badge-neutral">{{ $event->direction->name }}</span>
            <span class="badge {{ $event->status->badgeClass() }}">{{ $event->status->label() }}</span>
        </div>

        <h3 class="event-card-title">
            <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
        </h3>

        <ul class="meta-list">
            <li><strong>Дата и время:</strong> {{ DateTimeHelper::format($event->starts_at) }} — {{ DateTimeHelper::format($event->ends_at, 'H:i') }} (Asia/Almaty)</li>
            <li><strong>Место:</strong> {{ $event->location }}</li>
            <li><strong>Участники:</strong> {{ $occupied }} / {{ $event->max_participants }} (свободно мест: {{ $available }})</li>
        </ul>

        <div style="margin-top:auto; padding-top:8px;">
            <a href="{{ route('events.show', $event) }}" class="btn btn-secondary btn-sm" style="width:100%;">Подробнее о мероприятии</a>
        </div>
    </div>
</article>
