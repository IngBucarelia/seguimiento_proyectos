<?php

declare(strict_types=1);

namespace App\Http\Controllers\Exports;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Support\CsvExporter;
use App\Support\RecordVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TasksExportController extends Controller
{
    /**
     * Export the filtered task list as a CSV report.
     */
    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Task::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:180'],
            'project' => ['nullable', 'string', 'max:20'],
            'status' => [
                'nullable',
                'string',
                Rule::in(array_merge(['all'], array_keys(Task::statuses()))),
            ],
            'priority' => [
                'nullable',
                'string',
                Rule::in(array_merge(['all'], array_keys(Task::priorities()))),
            ],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $projectFilter = trim((string) ($validated['project'] ?? 'all'));
        $statusFilter = trim((string) ($validated['status'] ?? 'all'));
        $priorityFilter = trim((string) ($validated['priority'] ?? 'all'));

        $tasks = RecordVisibility::apply(Task::query())
            ->with('project:id,code,name')
            ->when($search !== '', fn (Builder $query) => $query->search($search))
            ->when($projectFilter !== 'all', fn (Builder $query) => $query->byProject($projectFilter))
            ->when($statusFilter !== 'all', fn (Builder $query) => $query->byStatus($statusFilter))
            ->when($priorityFilter !== 'all', fn (Builder $query) => $query->byPriority($priorityFilter))
            ->orderBy('project_id')
            ->orderBy('code')
            ->get();

        $headers = [
            'Código',
            'Proyecto',
            'Título',
            'Descripción',
            'Prioridad',
            'Estado',
            'Fecha de creación',
            'Fecha de finalización',
        ];

        $rows = $tasks->map(static function (Task $task): array {
            $projectLabel = $task->project !== null
                ? $task->project->code.' · '.$task->project->name
                : 'Sin proyecto';

            return [
                $task->code,
                $projectLabel,
                $task->title,
                (string) ($task->description ?? ''),
                $task->priority_label,
                $task->status_label,
                $task->created_at?->format('d/m/Y H:i') ?? '',
                $task->completed_at?->format('d/m/Y H:i') ?? '',
            ];
        })->all();

        $completedCount = $tasks->where('status', Task::STATUS_COMPLETED)->count();
        $openCount = $tasks->count() - $completedCount;

        $summaryRows = [
            ['Totales del reporte', ''],
            ['Total tareas', $tasks->count()],
            ['Abiertas / En progreso', $openCount],
            ['Completadas', $completedCount],
        ];

        $filename = sprintf('tareas_%s.csv', now()->format('Ymd_His'));

        return CsvExporter::download($filename, $headers, $rows, $summaryRows);
    }
}
