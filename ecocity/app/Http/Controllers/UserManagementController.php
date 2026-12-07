<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\BlockUserRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Services\StatisticsService;
use App\Support\DateTimeHelper;
use App\Support\PhoneHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage', User::class);

        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $query = User::with('activeMembership.team');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($role === 'admin') {
            $query->where('is_admin', true);
        } elseif ($role === 'user') {
            $query->where('is_admin', false);
        }

        if ($status === 'active') {
            $query->whereNull('blocked_at');
        } elseif ($status === 'blocked') {
            $query->whereNotNull('blocked_at');
        }

        $users = $query->orderBy('id')->paginate(20)->withQueryString();

        return view('users.index', compact('users', 'search', 'role', 'status'));
    }

    public function block(
        BlockUserRequest $request,
        User $user,
        AuditService $audit,
        StatisticsService $statistics
    ): RedirectResponse {
        Gate::authorize('block', $user);

        if (! $user->isBlocked()) {
            $user->blocked_at = now('UTC');
            $user->block_reason = trim($request->validated('block_reason'));
            $user->save();

            // Terminate active database sessions for blocked user
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $audit->log($request->user(), 'user.blocked', $user, null, ['reason' => $user->block_reason]);
            $statistics->invalidate();
        }

        return back()->with('success', "Пользователь {$user->name} заблокирован.");
    }

    public function unblock(
        Request $request,
        User $user,
        AuditService $audit,
        StatisticsService $statistics
    ): RedirectResponse {
        Gate::authorize('manage', User::class);

        if ($user->isBlocked()) {
            $user->blocked_at = null;
            $user->block_reason = null;
            $user->save();

            $audit->log($request->user(), 'user.unblocked', $user);
            $statistics->invalidate();
        }

        return back()->with('success', "Пользователь {$user->name} разблокирован.");
    }

    public function exportCsv(Request $request, AuditService $audit): StreamedResponse
    {
        Gate::authorize('manage', User::class);

        $audit->log($request->user(), 'users.exported_csv');

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Имя', 'Email', 'Телефон', 'Роль', 'Команда', 'Статус', 'Дата регистрации'], ';');

            User::with('activeMembership.team')
                ->orderBy('id')
                ->chunk(200, function ($chunk) use ($out): void {
                    foreach ($chunk as $u) {
                        fputcsv($out, [
                            $u->id,
                            $u->name,
                            $u->email,
                            PhoneHelper::format($u->phone),
                            $u->is_admin ? 'Администратор' : 'Волонтёр',
                            $u->activeMembership?->team?->name ?? '—',
                            $u->isBlocked() ? 'Заблокирован' : 'Активен',
                            DateTimeHelper::format($u->created_at),
                        ], ';');
                    }
                });

            fclose($out);
        }, 'ecocity-users-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
