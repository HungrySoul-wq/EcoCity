<?php

namespace App\Http\Controllers;

use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\Volunteer\ApproveVolunteerApplicationRequest;
use App\Http\Requests\Volunteer\RejectVolunteerApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\VolunteerApplicationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VolunteerApplicationReviewController extends Controller
{
    public function __construct(
        private readonly VolunteerApplicationService $applications
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', VolunteerApplication::class);

        $filters = [
            'status' => $request->query('status', VolunteerApplicationStatus::PENDING->value),
            'search' => $request->query('search'),
        ];

        return view('applications.index', [
            'applications' => $this->applications->paginate(
                filters: $filters,
                perPage: (int) config('ecocity.pagination.volunteer_applications', 15),
            ),
            'filters' => $filters,
        ]);
    }

    public function show(VolunteerApplication $application): View
    {
        Gate::authorize('view', $application);

        $application->load([
            'preferredDirection',
            'availabilities',
            'reviewer',
            'createdUser',
        ]);

        return view('applications.show', [
            'application' => $application,
        ]);
    }

    public function approve(
        ApproveVolunteerApplicationRequest $request,
        VolunteerApplication $application
    ): RedirectResponse {
        Gate::authorize('review', $application);

        $result = $this->applications->approve(
            application: $application,
            actor: $request->user(),
        );

        $redirect = redirect()->route('applications.show', $application);

        if ($result['team_found'] === false) {
            return $redirect
                ->with('success', 'Заявка одобрена, учётная запись создана и временный пароль отправлен на почту.')
                ->with('warning', 'Указанная в заявке команда «'.$application->team_name.'» не найдена среди активных команд.');
        }

        if ($result['team_found'] === true) {
            return $redirect
                ->with('success', 'Заявка одобрена, учётная запись создана и отправлена заявка на вступление в команду «'.$application->team_name.'».');
        }

        return $redirect->with('success', 'Заявка одобрена, учётная запись создана и временный пароль отправлен на почту.');
    }

    public function reject(
        RejectVolunteerApplicationRequest $request,
        VolunteerApplication $application
    ): RedirectResponse {
        Gate::authorize('review', $application);

        $data = $request->validated();

        $this->applications->reject(
            application: $application,
            actor: $request->user(),
            reason: $data['rejection_reason'],
        );

        return redirect()
            ->route('applications.show', $application)
            ->with('success', 'Заявка отклонена, уведомление отправлено заявителю.');
    }
}
