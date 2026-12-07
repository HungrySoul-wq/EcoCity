<?php

namespace App\Http\Controllers;

use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\Volunteer\ApproveVolunteerApplicationRequest;
use App\Http\Requests\Volunteer\RejectVolunteerApplicationRequest;
use App\Mail\VolunteerApprovedMail;
use App\Mail\VolunteerRejectedMail;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\StatisticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VolunteerApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');
        $query = VolunteerApplication::with(['direction', 'reviewer']);

        if ($status !== '' && VolunteerApplicationStatus::tryFrom($status)) {
            $query->where('status', $status);
        }

        $applications = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('applications.index', compact('applications', 'status'));
    }

    public function show(VolunteerApplication $application): View
    {
        $application->load(['direction', 'availabilities', 'reviewer']);

        return view('applications.show', compact('application'));
    }

    public function approve(
        ApproveVolunteerApplicationRequest $request,
        VolunteerApplication $application,
        NotificationService $notifications,
        AuditService $audit,
        StatisticsService $statistics
    ): RedirectResponse {
        $admin = $request->user();
        $tempPassword = Str::password(12, true, true, false, false);
        $isNewAccount = false;

        $user = DB::transaction(function () use ($application, $admin, $tempPassword, &$isNewAccount): User {
            $locked = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== VolunteerApplicationStatus::Pending) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'status' => __('ecocity.volunteer_application_already_reviewed', ['id' => $locked->id]),
                ]);
            }

            $existingUser = User::where('email', $locked->email)->lockForUpdate()->first();
            if ($existingUser) {
                $user = $existingUser;
                $isNewAccount = false;
            } else {
                $phoneInUse = User::where('phone', $locked->phone)->exists();
                $phone = $phoneInUse ? '+7799' . str_pad((string) random_int(1000000, 9999999), 7, '0', STR_PAD_LEFT) : $locked->phone;

                $user = User::create([
                    'name' => $locked->full_name,
                    'email' => $locked->email,
                    'phone' => $phone,
                    'password' => $tempPassword,
                    'must_change_password' => true,
                ]);
                $isNewAccount = true;
            }

            $locked->status = VolunteerApplicationStatus::Approved;
            $locked->reviewed_by = $admin->id;
            $locked->reviewed_at = now('UTC');
            $locked->save();

            return $user;
        }, 3);

        $notifications->notifyUser(
            $user,
            'Заявка волонтёра одобрена',
            'Ваша заявка волонтёра EcoCity одобрена! Теперь вы можете вступить в команду или создать свою.',
            route('teams.index')
        );

        Mail::to($user->email)->send(new VolunteerApprovedMail($user, $tempPassword, $isNewAccount));

        $audit->log($admin, 'volunteer_application.approved', $application, null, ['user_id' => $user->id]);
        $statistics->invalidate();

        return redirect()->route('applications.show', $application)
            ->with('success', $isNewAccount
                ? "Заявка одобрена. Создана учётная запись для {$user->email} с временным паролем."
                : "Заявка одобрена (пользователь {$user->email} уже был зарегистрирован).");
    }

    public function reject(
        RejectVolunteerApplicationRequest $request,
        VolunteerApplication $application,
        AuditService $audit
    ): RedirectResponse {
        $admin = $request->user();
        $reason = trim($request->validated('reject_reason'));

        DB::transaction(function () use ($application, $admin, $reason): void {
            $locked = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== VolunteerApplicationStatus::Pending) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'status' => __('ecocity.volunteer_application_already_reviewed', ['id' => $locked->id]),
                ]);
            }

            $locked->status = VolunteerApplicationStatus::Rejected;
            $locked->reject_reason = $reason;
            $locked->reviewed_by = $admin->id;
            $locked->reviewed_at = now('UTC');
            $locked->save();
        }, 3);

        Mail::to($application->email)->send(new VolunteerRejectedMail($application->fresh()));
        $audit->log($admin, 'volunteer_application.rejected', $application, null, ['reject_reason' => $reason]);

        return redirect()->route('applications.show', $application)->with('success', 'Заявка отклонена, заявителю отправлено уведомление.');
    }
}
