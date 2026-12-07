@extends('layouts.email')

@section('subject', 'Решение по заявке волонтёра EcoCity')

@section('content')
    <h1 style="font-size: 20px; color: #16452c; margin-top: 0;">Здравствуйте, {{ $application->name }}!</h1>
    <p>К сожалению, ваша предварительная заявка волонтёра №{{ $application->id }} была отклонена.</p>
    <p><strong>Причина отказа:</strong></p>
    <p style="background: #fdecec; padding: 12px; border-radius: 6px;">{{ $reason }}</p>
    <p>Вы можете обратиться к координатору EcoCity по адресу info@ecocity.kz или зарегистрироваться на платформе самостоятельно.</p>
@endsection
