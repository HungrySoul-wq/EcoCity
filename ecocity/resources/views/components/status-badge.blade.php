@props(['status', 'label' => null])

@php
    $classes = match ($status) {
        'registration_open', 'confirmed', 'approved', 'active' => 'badge-success',
        'registration_closed', 'waitlist', 'pending' => 'badge-warning',
        'completed' => 'badge-info',
        'cancelled', 'rejected', 'excluded_by_admin', 'cancelled_event', 'blocked' => 'badge-danger',
        default => 'badge-muted',
    };
@endphp

<span {{ $attributes->merge(['class' => 'badge ' . $classes]) }}>
    {{ $label ?? $status }}
</span>
