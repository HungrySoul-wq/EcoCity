<!DOCTYPE html>
<html lang="ru">
<body style="font-family: sans-serif; color: #10261b; line-height: 1.5;">
    <h2>Здравствуйте, {{ $recipientName }}!</h2>
    <p>Информируем вас, что мероприятие <strong>«{{ $event->title }}»</strong>, на которое была зарегистрирована ваша команда <strong>«{{ $teamName }}»</strong>, было отменено.</p>
    <p><strong>Причина отмены:</strong> {{ $event->cancel_reason }}</p>
    <p>Актуальное расписание экологических акций доступно в разделе <a href="{{ route('events.index') }}">Мероприятия EcoCity</a>.</p>
</body>
</html>
