<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EcoEvent;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $categoryStats = EcoEvent::select('category', DB::raw('count(*) as total_events'), DB::raw('sum(max_participants) as total_capacity'))
            ->groupBy('category')
            ->get();

        $summary = [
            'total_users' => User::count(),
            'total_events' => EcoEvent::count(),
            'completed_events' => EcoEvent::where('status', 'completed')->count(),
            'total_registrations' => EventRegistration::whereIn('status', ['registered', 'attended'])->count(),
            'total_points_awarded' => EventRegistration::sum('points_awarded'),
        ];

        $auditLogs = AuditLog::with('user')->latest()->paginate(20);

        return view('admin.reports', compact('categoryStats', 'summary', 'auditLogs'));
    }
}
