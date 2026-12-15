<?php

declare(strict_types=1);

namespace App\Livewire\Tasks;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TasksIndex extends Component
{
    use WithPagination;

    #[Url(history: true, except: '')]
    public string $search = '';

    #[Url(as: 'project', history: true, except: 'all')]
    public string $projectFilter = 'all';

    #[Url(as: 'status', history: true, except: 'all')]
    public string $statusFilter = 'all';

    #[Url(as: 'priority', history: true, except: 'all')]
    public string $priorityFilter = 'all';

    public bool $showFormModal = false;

    public ?int $editingTaskId = null;

    public bool $showDetailModal = false;

    public ?int $viewingTaskId = null;

    public ?string $projectId = null;

    public string $title = '';

    public string $description = '';

    public string $priority = Task::PRIORITY_MEDIUM;

    public string $status = Task::STATUS_OPEN;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedProjectFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPriorityFilter(): void
    {
        $this->resetPage();
    }

    public function updatedShowDetailModal(bool $value): void
    {
        if (! $value) {
            $this->viewingTaskId = null;
        }
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->projectFilter = 'all';
        $this->statusFilter = 'all';
        $this->priorityFilter = 'all';
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        Gate::authorize('create', Task::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingTaskId = null;
        $this->showFormModal = true;
    }

    public function openEditModal(int $taskId): void
    {
        $task = Task::query()->findOrFail($taskId);

        Gate::authorize('update', $task);

        $this->fillForm($task);
        $this->showDetailModal = false;
        $this->viewingTaskId = null;
        $this->showFormModal = true;
    }

    public function openDetailModal(int $taskId): void
    {
        $task = Task::query()->findOrFail($taskId);

        Gate::authorize('view', $task);

        $this->resetValidation();
        $this->viewingTaskId = $task->id;
        $this->showFormModal = false;
        $this->showDetailModal = true;
    }

    public function save(): void
    {
        $editingTask = null;

        if ($this->editingTaskId !== null) {
            $editingTask = Task::query()->findOrFail($this->editingTaskId);
            Gate::authorize('update', $editingTask);
        } else {
            Gate::authorize('create', Task::class);
        }

        $this->projectId = filled($this->projectId) ? trim((string) $this->projectId) : null;
        $this->title = trim($this->title);
        $this->description = trim($this->description);
        $this->priority = strtolower(trim($this->priority));
        $this->status = strtolower(trim($this->status));

        $this->validate($this->rules(), $this->messages());

        $data = [
            'project_id' => (int) $this->projectId,
            'title' => $this->title,
            'description' => $this->description !== '' ? $this->description : null,
            'priority' => $this->priority,
            'status' => $this->status,
        ];

        if ($editingTask !== null) {
            $editingTask->update($data);
            $message = "Tarea {$editingTask->code} actualizada correctamente.";
        } else {
            $data['code'] = $this->generateTaskCode((int) $this->projectId);
            $task = Task::query()->create($data);
            $message = "Tarea {$task->code} creada correctamente.";
        }

        $this->showFormModal = false;
        $this->resetForm();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function updateStatus(int $taskId, string $status): void
    {
        $task = Task::query()->findOrFail($taskId);

        Gate::authorize('update', $task);

        $newStatus = strtolower(trim($status));

        if (! array_key_exists($newStatus, Task::statuses())) {
            $this->dispatch('toast', type: 'error', message: 'El estado seleccionado no es válido.');

            return;
        }

        if ($task->status === $newStatus) {
            return;
        }

        $task->update(['status' => $newStatus]);

        $statusLabel = Task::statuses()[$newStatus] ?? $newStatus;

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Tarea {$task->code} actualizada a «{$statusLabel}».",
        );
    }

    public function confirmDeleteTask(int $taskId): void
    {
        $task = Task::query()->findOrFail($taskId);

        Gate::authorize('delete', $task);

        $code = e($task->code);
        $title = e($task->title);

        $this->dispatch(
            'confirm-delete',
            id: $task->id,
            model: 'task',
            title: '¿Eliminar tarea?',
            text: "La tarea <strong>{$code}</strong> — <strong>{$title}</strong> se eliminará del listado. Esta acción no se puede deshacer.",
        );
    }

    #[On('confirmed-delete')]
    public function handleConfirmedDelete(int|string|null $id = null, ?string $model = null): void
    {
        if ($model !== 'task' || ! is_numeric($id)) {
            return;
        }

        $task = Task::query()->find((int) $id);

        if ($task === null) {
            $this->dispatch('toast', type: 'error', message: 'La tarea ya no existe o fue eliminada.');

            return;
        }

        Gate::authorize('delete', $task);

        $taskId = $task->id;
        $taskCode = $task->code;
        $taskTitle = $task->title;

        $task->delete();

        if ($this->viewingTaskId === $taskId) {
            $this->showDetailModal = false;
            $this->viewingTaskId = null;
        }

        if ($this->editingTaskId === $taskId) {
            $this->showFormModal = false;
            $this->resetForm();
        }

        $this->resetPage();

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Tarea {$taskCode} «{$taskTitle}» eliminada correctamente.",
        );
    }

    public function render(): View
    {
        $searchTerm = trim($this->search);
        $projectFilter = trim($this->projectFilter) !== '' ? trim($this->projectFilter) : 'all';
        $statusFilter = array_key_exists(trim($this->statusFilter), Task::statuses())
            ? trim($this->statusFilter)
            : 'all';
        $priorityFilter = array_key_exists(trim($this->priorityFilter), Task::priorities())
            ? trim($this->priorityFilter)
            : 'all';

        $tasks = Task::query()
            ->with('project:id,code,name,color')
            ->when($searchTerm !== '', fn (Builder $query) => $query->search($searchTerm))
            ->when($projectFilter !== 'all', fn (Builder $query) => $query->byProject($projectFilter))
            ->when($statusFilter !== 'all', fn (Builder $query) => $query->byStatus($statusFilter))
            ->when($priorityFilter !== 'all', fn (Builder $query) => $query->byPriority($priorityFilter))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $projects = Project::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'color']);

        $statusCounts = Task::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $totalTasks = (int) $statusCounts->sum();
        $completedTasks = (int) ($statusCounts[Task::STATUS_COMPLETED] ?? 0);
        $inProgressTasks = (int) ($statusCounts[Task::STATUS_IN_PROGRESS] ?? 0);

        $stats = [
            'total' => $totalTasks,
            'open' => $totalTasks - $completedTasks,
            'in_progress' => $inProgressTasks,
            'completed' => $completedTasks,
            'progress' => $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0.0,
        ];

        $viewingTask = $this->viewingTaskId !== null
            ? Task::query()->with('project:id,code,name,color')->find($this->viewingTaskId)
            : null;

        $hasActiveFilters = $searchTerm !== ''
            || $projectFilter !== 'all'
            || $statusFilter !== 'all'
            || $priorityFilter !== 'all';

        $exportQuery = array_filter([
            'search' => $searchTerm,
            'project' => $projectFilter !== 'all' ? $projectFilter : null,
            'status' => $statusFilter !== 'all' ? $statusFilter : null,
            'priority' => $priorityFilter !== 'all' ? $priorityFilter : null,
        ], static fn (mixed $value): bool => filled($value));

        return view('livewire.tasks.tasks-index', [
            'tasks' => $tasks,
            'projects' => $projects,
            'stats' => $stats,
            'viewingTask' => $viewingTask,
            'hasActiveFilters' => $hasActiveFilters,
            'exportUrl' => route('tasks.export', $exportQuery),
        ])->extends('layouts.app')->title('| Tareas');
    }

    /**
     * Validation rules for the create/edit form.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'projectId' => [
                'required',
                'integer',
                Rule::exists('projects', 'id')->whereNull('deleted_at'),
            ],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:10000'],
            'priority' => ['required', 'string', Rule::in(array_keys(Task::priorities()))],
            'status' => ['required', 'string', Rule::in(array_keys(Task::statuses()))],
        ];
    }

    /**
     * Custom validation messages in Spanish.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'projectId.required' => 'Selecciona el proyecto de la tarea.',
            'projectId.integer' => 'El proyecto seleccionado no es válido.',
            'projectId.exists' => 'El proyecto seleccionado no existe o fue eliminado.',
            'title.required' => 'El título de la tarea es obligatorio.',
            'title.string' => 'El título debe ser un texto válido.',
            'title.max' => 'El título no puede superar los 180 caracteres.',
            'description.string' => 'La descripción debe ser un texto válido.',
            'description.max' => 'La descripción no puede superar los 10000 caracteres.',
            'priority.required' => 'Selecciona la prioridad de la tarea.',
            'priority.in' => 'La prioridad seleccionada no es válida.',
            'status.required' => 'Selecciona el estado de la tarea.',
            'status.in' => 'El estado seleccionado no es válido.',
        ];
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingTaskId = null;
        $this->projectId = null;
        $this->title = '';
        $this->description = '';
        $this->priority = Task::PRIORITY_MEDIUM;
        $this->status = Task::STATUS_OPEN;
    }

    private function fillForm(Task $task): void
    {
        $this->resetValidation();
        $this->editingTaskId = $task->id;
        $this->projectId = $task->project_id !== null ? (string) $task->project_id : null;
        $this->title = $task->title;
        $this->description = (string) ($task->description ?? '');
        $this->priority = $task->priority ?? Task::PRIORITY_MEDIUM;
        $this->status = $task->status ?? Task::STATUS_OPEN;
    }

    private function generateTaskCode(int $projectId): string
    {
        $project = Project::query()->findOrFail($projectId);
        $prefix = strtoupper(trim((string) $project->code));
        $prefix = substr($prefix !== '' ? $prefix : 'TAREA', 0, 12);
        $pattern = '/^'.preg_quote($prefix, '/').'-(\d+)$/';
        $max = 0;

        $codes = Task::query()
            ->where('code', 'like', $prefix.'-%')
            ->pluck('code');

        foreach ($codes as $code) {
            if (preg_match($pattern, (string) $code, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        $next = $max + 1;

        do {
            $candidate = sprintf('%s-%02d', $prefix, $next);
            $next++;
        } while (Task::query()->where('code', $candidate)->exists());

        return $candidate;
    }
}
