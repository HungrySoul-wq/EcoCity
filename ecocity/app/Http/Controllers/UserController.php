<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserManagementService;
use App\Support\DateTimeHelper;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $users
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->only([
            'search',
            'status',
            'team_filter',
            'sort',
            'direction',
        ]);

        return view('users.index', [
            'users' => $this->users->paginate(
                filters: $filters,
                perPage: (int) config('ecocity.pagination.users', 15),
            ),
            'filters' => $filters,
            'statistics' => $this->users->statistics(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->only([
            'search',
            'status',
            'team_filter',
            'sort',
            'direction',
        ]);

        $query = $this->users->buildFilteredQuery($filters);
        $filename = 'users-'.DateTimeHelper::nowInDisplay()->format('Y-m-d_H-i').'.csv';

        return response()->streamDownload(
            function () use ($query): void {
                $output = fopen('php://output', 'wb');

                if ($output === false) {
                    return;
                }

                fwrite($output, "\xEF\xBB\xBF");

                fputcsv($output, [
                    'Имя',
                    'Телефон',
                    'Электронная почта',
                    'Команда',
                    'Роль в команде',
                    'Статус',
                    'Дата регистрации',
                ], ';');

                foreach ($query->lazy(500) as $user) {
                    $membership = $user->activeMembership;
                    $teamName = $membership?->team?->name ?? '—';
                    $teamRole = $membership === null
                        ? '—'
                        : ($membership->is_captain ? 'Капитан' : 'Участник');

                    fputcsv($output, [
                        $user->name,
                        $user->formattedPhone(),
                        $user->email,
                        $teamName,
                        $teamRole,
                        $user->isBlocked() ? 'Заблокирован' : 'Активен',
                        DateTimeHelper::format($user->created_at),
                    ], ';');
                }

                fclose($output);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]
        );
    }
}
