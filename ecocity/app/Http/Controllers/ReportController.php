<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\AuditService;
use App\Services\ReportService;
use App\Support\DateTimeHelper;
use App\Support\PhoneHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reportService): View
    {
        $fromInput = (string) $request->query('from', '');
        $toInput = (string) $request->query('to', '');

        $fromUtc = $fromInput !== '' ? DateTimeHelper::fromAlmatyInput($fromInput . ' 00:00') : null;
        $toUtc = $toInput !== '' ? DateTimeHelper::fromAlmatyInput($toInput . ' 23:59') : null;

        $directionStats = $reportService->directionStats($fromUtc, $toUtc);
        $topVolunteers = $reportService->topVolunteers($fromUtc, $toUtc, 10);
        $eventsForExport = Event::with('direction')->orderByDesc('starts_at')->limit(50)->get();

        return view('reports.index', compact(
            'directionStats',
            'topVolunteers',
            'eventsForExport',
            'fromInput',
            'toInput'
        ));
    }

    public function exportEventCsv(
        Request $request,
        Event $event,
        ReportService $reportService,
        AuditService $audit
    ): StreamedResponse {
        $rows = $reportService->eventReportRows($event);
        $audit->log($request->user(), 'reports.event_exported_csv', $event);

        return response()->streamDownload(function () use ($event, $rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Мероприятие', 'Дата начала', 'Команда', 'Участник', 'Email', 'Телефон', 'Присутствие'], ';');

            $eventDate = DateTimeHelper::format($event->starts_at);
            foreach ($rows as $row) {
                $attendanceLabel = match ($row->attended) {
                    1, '1', true => 'Присутствовал',
                    0, '0', false => 'Отсутствовал',
                    default => 'Не отмечено',
                };
                fputcsv($out, [
                    $event->title,
                    $eventDate,
                    $row->team_name,
                    $row->participant_name,
                    $row->participant_email,
                    PhoneHelper::format($row->participant_phone),
                    $attendanceLabel,
                ], ';');
            }

            fclose($out);
        }, "ecocity-event-{$event->id}-report.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
