@props(['title' => 'Ничего не найдено', 'message' => null])

<div class="empty-state">
    <h3>{{ $title }}</h3>
    @if ($message !== null)
        <p>{{ $message }}</p>
    @endif
    {{ $slot }}
</div>
