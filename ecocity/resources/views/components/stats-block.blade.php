<section class="stats-section" aria-labelledby="ecocity-stats-heading">
    <h2 id="ecocity-stats-heading" class="stats-title">EcoCity в цифрах</h2>
    <div class="grid-4">
        <div class="stat-card">
            <div class="stat-value">{{ $stats['completed_events'] ?? 0 }}</div>
            <div class="stat-label">Проведено мероприятий</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ $stats['active_volunteers'] ?? 0 }}</div>
            <div class="stat-label">Активных волонтёров</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ $stats['active_teams'] ?? 0 }}</div>
            <div class="stat-label">Волонтёрских команд</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ $stats['total_participations'] ?? 0 }}</div>
            <div class="stat-label">Подтверждённых участий</div>
        </div>
    </div>
</section>
