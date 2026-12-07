<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Direction;
use App\Services\DashboardStatisticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class AboutController extends Controller
{
    public function __construct(
        private readonly DashboardStatisticsService $statisticsService
    ) {}

    public function index(): View
    {
        $directions = Direction::query()
            ->where('is_active', true)
            ->withCount([
                'events as published_events_count' => function (Builder $query): void {
                    $query->where('status', '!=', EventStatus::DRAFT->value);
                },
            ])
            ->orderBy('sort_order')
            ->get();

        return view('pages.about', [
            'directions' => $directions,
            'publicStats' => $this->statisticsService->getPublicStatistics(),
        ]);
    }
}
