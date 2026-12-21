<?php

declare(strict_types=1);

namespace App\Http\Controllers\Exports;

use App\Http\Controllers\Controller;
use App\Models\DailyLog;
use App\Models\User;
use App\Support\CsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailyLogsExportController extends Controller
{
    /**
     * Export the selected user's daily logs for the requested date range.
     */
    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', DailyLog::class);

        $validated = $request->validate([
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => ['nullable', 'date_format:Y-m-d'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);

        $start = isset($validated['start'])
            ? Carbon::createFromFormat('!Y-m-d', (string) $validated['start'])
            : Carbon::today()->startOfWeek(Carbon::MONDAY);
        $end = isset($validated['end'])
            ? Carbon::createFromFormat('!Y-m-d', (string) $validated['end'])
            : $start->copy()->endOfWeek(Carbon::SUNDAY);

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $startDate = $start->toDateString();
        $endDate = $end->toDateString();
        $authenticatedUser = $request->user();

        if (! $authenticatedUser instanceof User) {
            abort(403);
        }

        $user = $authenticatedUser;

        if (isset($validated['user_id'])) {
            abort_unless($authenticatedUser->hasRole('admin'), 403);

            $user = User::query()->findOrFail((int) $validated['user_id']);
        }

        $logs = DailyLog::query()
            ->where('user_id', $user->getKey())
            ->forDateRange($startDate, $endDate)
            ->with(['items.project:id,code,name', 'items.task:id,code,title'])
            ->orderBy('date')
            ->get();

        $headers = [
            'Día',
            'Fecha',
            'Horario',
            'Proyecto',
            'Tarea',
            'Minutos',
            'Horas',
            'Actividad',
            '¿Qué se hizo ayer?',
            '¿Qué se planea hacer hoy?',
            'Impedimentos',
            'Totales',
        ];

        $rows = [];
        $totalMinutes = 0;
        $workedDays = 0;
        $nonWorkingDays = 0;

        foreach ($logs as $log) {
            $date = $log->date;
            $dayLabel = $date?->dayOfWeek !== null ? $this->weekdayLabel($date->dayOfWeek) : '';
            $dateLabel = $date?->format('d/m/Y') ?? '';
            $dayMinutes = (int) $log->total_minutes;
            $totalMinutes += $dayMinutes;
            $dayHoursLabel = number_format($dayMinutes / 60, 2, ',', '');
            $dayTotalLabel = "{$dayMinutes} min / {$dayHoursLabel} h";

            if ($log->is_non_working_day) {
                $nonWorkingDays++;

                $rows[] = [
                    $dayLabel,
                    $dateLabel,
                    'No laborado',
                    $log->non_working_reason ?: 'Sin motivo especificado',
                    '',
                    0,
                    '0,00',
                    'Día no laborado / festivo',
                    (string) ($log->yesterday_summary ?? ''),
                    (string) ($log->today_plan ?? ''),
                    (string) ($log->impediments ?? ''),
                    $dayTotalLabel,
                ];

                continue;
            }

            $workedDays++;

            if ($log->items->isEmpty()) {
                $rows[] = [
                    $dayLabel,
                    $dateLabel,
                    '',
                    '',
                    '',
                    0,
                    '0,00',
                    'Sin bloques de actividad registrados',
                    (string) ($log->yesterday_summary ?? ''),
                    (string) ($log->today_plan ?? ''),
                    (string) ($log->impediments ?? ''),
                    $dayTotalLabel,
                ];

                continue;
            }

            foreach ($log->items as $item) {
                $timeRange = trim(
                    ($item->start_time !== null ? substr((string) $item->start_time, 0, 5) : '--:--')
                    .' - '
                    .($item->end_time !== null ? substr((string) $item->end_time, 0, 5) : '--:--')
                );
                $projectLabel = $item->project !== null
                    ? $item->project->code.' · '.$item->project->name
                    : '';
                $taskLabel = $item->task !== null
                    ? $item->task->code.' · '.$item->task->title
                    : '';

                $rows[] = [
                    $dayLabel,
                    $dateLabel,
                    $timeRange,
                    $projectLabel,
                    $taskLabel,
                    (int) $item->minutes,
                    number_format(((int) $item->minutes) / 60, 2, ',', ''),
                    (string) $item->activity,
                    (string) ($log->yesterday_summary ?? ''),
                    (string) ($log->today_plan ?? ''),
                    (string) ($log->impediments ?? ''),
                    $dayTotalLabel,
                ];
            }
        }

        $totalHoursLabel = number_format($totalMinutes / 60, 2, ',', '');

        $summaryRows = [
            ['Totales del periodo', "{$start->format('d/m/Y')} - {$end->format('d/m/Y')}"],
            ['Usuario', $user->name],
            ['Días registrados', $logs->count()],
            ['Días laborados', $workedDays],
            ['Días no laborados', $nonWorkingDays],
            ['Total minutos', $totalMinutes],
            ['Total horas', $totalHoursLabel],
        ];

        $filename = sprintf('seguimiento-diario_%s_%s.csv', $start->format('Ymd'), $end->format('Ymd'));

        return CsvExporter::download($filename, $headers, $rows, $summaryRows);
    }

    private function weekdayLabel(int $dayOfWeek): string
    {
        return match ($dayOfWeek) {
            Carbon::MONDAY => 'Lunes',
            Carbon::TUESDAY => 'Martes',
            Carbon::WEDNESDAY => 'Miércoles',
            Carbon::THURSDAY => 'Jueves',
            Carbon::FRIDAY => 'Viernes',
            Carbon::SATURDAY => 'Sábado',
            Carbon::SUNDAY => 'Domingo',
            default => '',
        };
    }
}
