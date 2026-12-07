@extends('layouts.email')

@section('subject', 'Мероприятие отменено')

@section('content')
    <h1 style="font-size: 20px; color: #16452c; margin-top: 0;">Здравствуйте, {{ $recipientName }}!</h1>
    <p>Мероприятие «<strong>{{ $event->name }}</strong>» ({{ \App\Support\DateTimeHelper::format($event->starts_at) }}, {{ $event->address }}) отменено.</p>
    <p><strong>Причина отмены:</strong></p>
    <p style="background: #fdecec; padding: 12px; border-radius: 6px;">{{ $reason }}</p>
    <p>Все регистрации команд на данное мероприятие прекращены. Вы можете выбрать другое мероприятие в календаре EcoCity.</p>
@endsection
