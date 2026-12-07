<!DOCTYPE html>
<html lang="ru">
<body style="font-family: sans-serif; color: #10261b; line-height: 1.5;">
    <h2>Здравствуйте, {{ $application->full_name }}!</h2>
    <p>Благодарим за интерес к экологическому движению <strong>EcoCity</strong>.</p>
    <p>К сожалению, ваша заявка №{{ $application->id }} была отклонена по следующей причине:</p>
    <blockquote style="border-left: 3px solid #16794c; padding-left: 12px; color: #466355;">
        {{ $application->reject_reason }}
    </blockquote>
    <p>Вы можете устранить замечания и отправить новую заявку на странице <a href="{{ route('volunteer.form') }}">Как стать волонтёром</a>.</p>
</body>
</html>
