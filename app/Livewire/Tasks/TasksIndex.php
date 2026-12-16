<?php

declare(strict_types=1);

namespace App\Livewire\Tasks;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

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

    public string $projectId = '';

    public string $code = '';

    public string $title = '';

    public string $description = '';

    public string $priority = Task::PRIORITY_MEDIUM;

    public string $status = Task::STATUS_PENDING;

    public string $dueDate = '';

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

    public function updatedProjectId(mixed $value): void
    {
        if (! $this->editingTaskId && is_numeric($value)) {
            $this->code = Task::suggestNextCode((int) $value);
        }
    }

    public function updatedShowDetailModal(bool $value): void
    {
        if (! $value) {
            $this->viewingTaskId = null;
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'projectFilter', 'statusFilter', 'priorityFilter']);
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

    /**
     * @param  array<string, mixed>  $data
     */
    #[On('ai-prefill-tasks')]
    public function prefillFromAi(array $data = [], ?int $projectId = null): void
    {
        Gate::authorize('use-ai');
        Gate::authorize('create', Task::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingTaskId = null;

        $priority = (string) ($data['priority'] ?? Task::PRIORITY_MEDIUM);
        $status = (string) ($data['status'] ?? Task::STATUS_PENDING);

        $this->projectId = $projectId !== null
            ? (string) $projectId
            : (string) ($data['projectId'] ?? $data['project_id'] ?? '');
        $this->code = trim((string) ($data['code'] ?? ''));
        $this->title = trim((string) ($data['title'] ?? ''));
        $this->description = (string) ($data['description'] ?? '');
        $this->priority = array_key_exists($priority, Task::priorities()) ? $priority : Task::PRIORITY_MEDIUM;
        $this->status = array_key_exists($status, Task::statuses()) ? $status : Task::STATUS_PENDING;
        $this->dueDate = filled($data['dueDate'] ?? null) ? (string) $data['dueDate'] : '';

        $this->showFormModal = true;
    }

    #[On('refresh-module-data')]
    public function refreshFromAi(): void
    {
        $this->resetPage();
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

        $this->viewingTaskId = $task->id;
        $this->showFormModal = false;
        $this->showDetailModal = true;
    }

    public function editFromDetail(): void
    {
        if ($this->viewingTaskId === null) {
            return;
        }

        $this->openEditModal($this->viewingTaskId);
    }

    public function save(): void
    {
        if ($this->editingTaskId !== null) {
            $this->update();
        } else {
            $this->create();
        }
    }

    private function create(): void
    {
        Gate::authorize('create', Task::class);

        $validated = $this->validate($this->rules());

        $task = new Task($validated);
        $task->created_by = Auth::id();
        $task->save();

        $this->resetForm();
        $this->showFormModal = false;

        $this->dispatch('task-saved');
        $this->dispatch('toast', [
            'type' => 'success',
            'message' => 'Tarea creada exitosamente',
        ]);
    }

    private function update(): void
    {
        $task = Task::query()->findOrFail($this->editingTaskId);

        Gate::authorize('update', $task);

        $validated = $this->validate($this->rules());

        $task->fill($validated);
        $task->save();

        $this->resetForm();
        $this->showFormModal = false;

        $this->dispatch('task-saved');
        $this->dispatch('toast', [
            'type' => 'success',
            'message' => 'Tarea actualizada exitosamente',
        ]);
    }

    public function quickUpdateStatus(int $taskId, string $newStatus): void
    {
        try {
            $task = Task::query()->findOrFail($taskId);

            Gate::authorize('update', $task);

            if (! array_key_exists($newStatus, Task::statuses())) {
                $this->dispatch('toast', [
                    'type' => 'error',
                    'message' => 'Estado no válido',
                ]);

                return;
            }

            $task->status = $newStatus;
            $task->save();

            $this->dispatch('toast', [
                'type' => 'success',
                'message' => 'Estado actualizado',
            ]);
        } catch (Throwable $e) {
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => 'Error al actualizar el estado',
            ]);
        }
    }

    #[On('confirm-delete-task')]
    public function confirmDelete(int $taskId): void
    {
        $task = Task::query()->findOrFail($taskId);

        Gate::authorize('delete', $task);

        $this->dispatch('show-delete-confirmation', [
            'taskId' => $task->id,
            'code' => $task->code,
            'title' => $task->title,
        ]);
    }

    #[On('delete-task')]
    public function delete(int $taskId): void
    {
        try {
            $task = Task::query()->findOrFail($taskId);

            Gate::authorize('delete', $task);

            $task->delete();

            $this->dispatch('toast', [
                'type' => 'success',
                'message' => 'Tarea eliminada exitosamente',
            ]);
        } catch (Throwable $e) {
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => 'Error al eliminar la tarea',
            ]);
        }
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingTaskId',
            'projectId',
            'code',
            'title',
            'description',
            'priority',
            'status',
            'dueDate',
        ]);

        $this->priority = Task::PRIORITY_MEDIUM;
        $this->status = Task::STATUS_PENDING;

        $this->resetValidation();
    }

    private function fillForm(Task $task): void
    {
        $this->editingTaskId = $task->id;
        $this->projectId = (string) $task->project_id;
        $this->code = $task->code;
        $this->title = $task->title;
        $this->description = $task->description ?? '';
        $this->priority = $task->priority;
        $this->status = $task->status;
        $this->dueDate = $task->due_date?->toDateString() ?? '';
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
        $completedTasks = (int) ($statusCounts[Task::STATUS_DONE] ?? 0);
        $inProgressTasks = (int) ($statusCounts[Task::STATUS_IN_PROGRESS] ?? 0);
        $reviewTasks = (int) ($statusCounts[Task::STATUS_REVIEW] ?? 0);
        $pendingTasks = (int) ($statusCounts[Task::STATUS_PENDING] ?? 0);

        $stats = [
            'total' => $totalTasks,
            'pending' => $pendingTasks,
            'in_progress' => $inProgressTasks,
            'review' => $reviewTasks,
            'done' => $completedTasks,
            'progress' => $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0.0,
        ];

        $viewingTask = $this->viewingTaskId !== null
            ? Task::query()->with('project:id,code,name,color')->find($this->viewingTaskId)
            : null;

        $hasActiveFilters = $searchTerm !== ''
            || $projectFilter !== 'all'
            || $statusFilter !== 'all'
            || $priorityFilter !== 'all';

        return view('livewire.tasks.tasks-index', [
            'tasks' => $tasks,
            'projects' => $projects,
            'stats' => $stats,
            'viewingTask' => $viewingTask,
            'hasActiveFilters' => $hasActiveFilters,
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
            'code' => [
                'required',
                'string',
                'max:25',
                'uppercase',
                Rule::unique('tasks', 'code')->ignore($this->editingTaskId)->whereNull('deleted_at'),
            ],
            'title' => [
                'required',
                'string',
                'max:180',
            ],
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'priority' => [
                'required',
                'string',
                Rule::in(array_keys(Task::priorities())),
            ],
            'status' => [
                'required',
                'string',
                Rule::in(array_keys(Task::statuses())),
            ],
            'dueDate' => [
                'nullable',
                'date',
            ],
        ];
    }

    /**
     * Custom attribute names for validation messages.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'projectId' => 'proyecto',
            'code' => 'código',
            'title' => 'título',
            'description' => 'descripción',
            'priority' => 'prioridad',
            'status' => 'estado',
            'dueDate' => 'fecha límite',
        ];
    }
}
