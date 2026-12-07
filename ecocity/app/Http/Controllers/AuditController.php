<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));
        $actor = trim((string) $request->query('actor', ''));

        $query = AuditLog::query();

        if ($action !== '') {
            $query->where('action', 'like', "%{$action}%");
        }

        if ($actor !== '') {
            $query->where('actor_label', 'like', "%{$actor}%");
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('audit.index', compact('logs', 'action', 'actor'));
    }
}
