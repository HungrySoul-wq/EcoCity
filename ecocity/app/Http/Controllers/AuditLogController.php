<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('admin');

        $filters = $request->only([
            'actor_id',
            'subject_type',
            'action',
            'date_from',
            'date_to',
        ]);

        $query = AuditLog::query()
            ->with('actor')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($filters['actor_id'])) {
            if ($filters['actor_id'] === 'system') {
                $query->whereNull('actor_id');
            } else {
                $query->where('actor_id', (int) $filters['actor_id']);
            }
        }

        if (! empty($filters['subject_type'])) {
            $query->where('subject_type', $filters['subject_type']);
        }

        if (! empty($filters['action'])) {
            $query->where('action', 'like', '%'.trim((string) $filters['action']).'%');
        }

        if (! empty($filters['date_from'])) {
            $from = DateTimeHelper::parseFromDisplay($filters['date_from'].' 00:00:00');
            $query->where('created_at', '>=', $from);
        }

        if (! empty($filters['date_to'])) {
            $to = DateTimeHelper::parseFromDisplay($filters['date_to'].' 23:59:59');
            $query->where('created_at', '<=', $to);
        }

        $logs = $query
            ->paginate((int) config('ecocity.pagination.audit_logs', 25))
            ->withQueryString();

        $actors = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $subjectTypes = AuditLog::query()
            ->select('subject_type')
            ->distinct()
            ->orderBy('subject_type')
            ->pluck('subject_type');

        return view('audit.index', [
            'logs' => $logs,
            'actors' => $actors,
            'subjectTypes' => $subjectTypes,
            'filters' => $filters,
        ]);
    }
}
