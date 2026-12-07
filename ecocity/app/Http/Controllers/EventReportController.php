<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\ReportService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports
    ) {}

    public function export(int $event): StreamedResponse
    {
        Gate::authorize('admin');

        $eventModel = Event::query()->findOrFail($event);

        $report = $this->reports->eventReport($eventModel);

        $filename = 'event-'.$eventModel->id.'-report.csv';

        return response()->streamDownload(
            function () use ($report): void {
                $output = fopen('php://output', 'wb');

                if ($output === false) {
                    return;
                }

                fwrite($output, "\xEF\xBB\xBF");

                fputcsv($output, ['Показатель', 'Значение'], ';');

                $summaryRows = [
                    ['Мероприятие', $report['event']->name],
                    ['Всего регистраций', $report['total_registrations']],
                    ['Подтверждённых команд', $report['confirmed_teams']],
                    ['Команд в листе ожидания', $report['waitlist_teams']],
                    ['Подтверждённых участников', $report['confirmed_people']],
                    ['Посетивших участников', $report['attended_people']],
                    ['Участников с отмеченной посещаемостью', $report['attendance_marked_people']],
                    ['Посещаемость, %', $report['attendance_percent']],
                    ['Заполняемость, %', $report['occupancy_percent']],
                ];

                foreach ($summaryRows as $row) {
                    fputcsv($output, $row, ';');
                }

                fputcsv($output, [], ';');
                fputcsv($output, ['Команда', 'Участник', 'Email', 'Телефон', 'Присутствие'], ';');

                foreach ($report['confirmed_registrations'] as $registration) {
                    foreach ($registration->members as $member) {
                        $attendanceLabel = $member->attendance === null
                            ? 'Не отмечено'
                            : ($member->attendance->attended ? 'Присутствовал' : 'Отсутствовал');

                        fputcsv($output, [
                            $registration->team?->name ?? '—',
                            $member->name,
                            $member->email,
                            $member->phone,
                            $attendanceLabel,
                        ], ';');
                    }
                }

                fclose($output);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ],
        );
    }
}
