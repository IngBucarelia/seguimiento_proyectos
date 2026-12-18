<?php

declare(strict_types=1);

namespace App\Livewire\Tasks;

use App\Models\Project;
use App\Models\SoftwareRequirementSpec;
use App\Models\Task;
use App\Support\RecordVisibility;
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

    #[Url(as: 'status', history: true, except: 'pending')]
    public string $statusFilter = Task::STATUS_PENDING;

    #[Url(as: 'priority', history: true, except: 'all')]
    public string $priorityFilter = 'all';

    public bool $showFormModal = false;

    public ?int $editingTaskId = null;

    public bool $showDetailModal = false;

    public ?int $viewingTaskId = null;

    public string $projectId = '';

    public string $requirementReference = '';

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
        $this->requirementReference = '';
        $this->resetValidation('requirementReference');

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
        $this->search = '';
        $this->projectFilter = 'all';
        $this->statusFilter = Task::STATUS_PENDING;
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

        Task::query()->create([
            ...$this->taskData($validated),
            'created_by' => Auth::id(),
        ]);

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

        $task->fill($this->taskData($validated));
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

    public function confirmDelete(int $taskId): void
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
            text: "La tarea <strong>{$code}</strong> — <strong>{$title}</strong> se eliminará del listado. Esta acción es una eliminación lógica.",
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
            message: "Tarea «{$taskCode}» eliminada correctamente.",
        );
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingTaskId',
            'projectId',
            'requirementReference',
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
        $this->requirementReference = $task->requirement_spec_id !== null
            && $task->requirement_type !== null
            && $task->requirement_code !== null
            ? implode(':', [
                $task->requirement_spec_id,
                $task->requirement_type,
                $task->requirement_code,
            ])
            : '';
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
        $requestedStatusFilter = trim($this->statusFilter);
        $statusFilter = $requestedStatusFilter === 'all' || array_key_exists($requestedStatusFilter, Task::statuses())
            ? $requestedStatusFilter
            : Task::STATUS_PENDING;
        $priorityFilter = array_key_exists(trim($this->priorityFilter), Task::priorities())
            ? trim($this->priorityFilter)
            : 'all';

        $tasks = RecordVisibility::apply(Task::query())
            ->with([
                'project:id,code,name,color',
                'requirementSpec:id,code,version,functional_requirements,non_functional_requirements',
            ])
            ->when($searchTerm !== '', fn (Builder $query) => $query->search($searchTerm))
            ->when($projectFilter !== 'all', fn (Builder $query) => $query->byProject($projectFilter))
            ->when($statusFilter !== 'all', fn (Builder $query) => $query->byStatus($statusFilter))
            ->when($priorityFilter !== 'all', fn (Builder $query) => $query->byPriority($priorityFilter))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $projects = RecordVisibility::apply(Project::query())
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'color']);

        $statusCounts = RecordVisibility::apply(Task::query())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $totalTasks = (int) $statusCounts->sum();
        $completedTasks = (int) ($statusCounts[Task::STATUS_DONE] ?? 0);
        $inProgressTasks = (int) ($statusCounts[Task::STATUS_IN_PROGRESS] ?? 0);
        $pendingTasks = (int) ($statusCounts[Task::STATUS_PENDING] ?? 0);

        $stats = [
            'total' => $totalTasks,
            'pending' => $pendingTasks,
            'in_progress' => $inProgressTasks,
            'done' => $completedTasks,
            'progress' => $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0.0,
        ];

        $viewingTask = $this->viewingTaskId !== null
            ? RecordVisibility::apply(Task::query())
                ->with([
                    'project:id,code,name,color',
                    'requirementSpec:id,code,version,functional_requirements,non_functional_requirements',
                ])
                ->find($this->viewingTaskId)
            : null;

        $hasActiveFilters = $searchTerm !== ''
            || $projectFilter !== 'all'
            || $statusFilter !== Task::STATUS_PENDING
            || $priorityFilter !== 'all';

        return view('livewire.tasks.tasks-index', [
            'tasks' => $tasks,
            'projects' => $projects,
            'requirementGroups' => $this->requirementGroups($this->projectId),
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
                Rule::exists('projects', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ],
            'requirementReference' => [
                'nullable',
                'string',
                'max:100',
                Rule::in($this->availableRequirementReferences()),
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
            'requirementReference' => 'requisito asociado',
            'code' => 'código',
            'title' => 'título',
            'description' => 'descripción',
            'priority' => 'prioridad',
            'status' => 'estado',
            'dueDate' => 'fecha límite',
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'requirementReference.in' => 'Selecciona un requisito válido del proyecto elegido.',
        ];
    }

    /**
     * Map Livewire form fields to Task database columns.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function taskData(array $validated): array
    {
        $requirement = $this->parseRequirementReference(
            (string) ($validated['requirementReference'] ?? ''),
        );

        return [
            'project_id' => (int) $validated['projectId'],
            'requirement_spec_id' => $requirement['spec_id'] ?? null,
            'requirement_type' => $requirement['type'] ?? null,
            'requirement_code' => $requirement['code'] ?? null,
            'code' => (string) $validated['code'],
            'title' => (string) $validated['title'],
            'description' => filled($validated['description'] ?? null)
                ? (string) $validated['description']
                : null,
            'priority' => (string) $validated['priority'],
            'status' => (string) $validated['status'],
            'due_date' => filled($validated['dueDate'] ?? null)
                ? (string) $validated['dueDate']
                : null,
        ];
    }

    /**
     * Requirements available for the selected project, grouped by ERS document.
     *
     * @return list<array{label: string, options: list<array{value: string, label: string}>}>
     */
    private function requirementGroups(mixed $projectId): array
    {
        if (! is_numeric($projectId)) {
            return [];
        }

        $specs = RecordVisibility::apply(SoftwareRequirementSpec::query())
            ->where('project_id', (int) $projectId)
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get([
                'id',
                'code',
                'title',
                'version',
                'functional_requirements',
                'non_functional_requirements',
            ]);

        $groups = [];
        $typeFields = [
            Task::REQUIREMENT_TYPE_FUNCTIONAL => [
                'field' => 'functional_requirements',
                'label' => 'Funcional',
            ],
            Task::REQUIREMENT_TYPE_NON_FUNCTIONAL => [
                'field' => 'non_functional_requirements',
                'label' => 'No funcional',
            ],
        ];

        foreach ($specs as $spec) {
            $options = [];

            foreach ($typeFields as $type => $config) {
                $rows = $spec->{$config['field']};

                if (! is_array($rows)) {
                    continue;
                }

                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $code = trim((string) ($row['code'] ?? ''));

                    if ($code === '') {
                        continue;
                    }

                    $name = trim((string) ($row['name'] ?? ''));
                    $options[] = [
                        'value' => implode(':', [$spec->id, $type, $code]),
                        'label' => sprintf(
                            '[%s] %s%s',
                            $config['label'],
                            $code,
                            $name !== '' ? ' · '.$name : '',
                        ),
                    ];
                }
            }

            if ($options === []) {
                continue;
            }

            $groups[] = [
                'label' => sprintf('%s %s · %s', $spec->code, $spec->version, $spec->title),
                'options' => $options,
            ];
        }

        return $groups;
    }

    /**
     * @return list<string>
     */
    private function availableRequirementReferences(): array
    {
        $references = [];

        foreach ($this->requirementGroups($this->projectId) as $group) {
            foreach ($group['options'] as $option) {
                $references[] = $option['value'];
            }
        }

        return $references;
    }

    /**
     * @return array{spec_id: int, type: string, code: string}|null
     */
    private function parseRequirementReference(string $reference): ?array
    {
        if ($reference === '') {
            return null;
        }

        $parts = explode(':', $reference, 3);

        if (
            count($parts) !== 3
            || ! is_numeric($parts[0])
            || ! array_key_exists($parts[1], Task::requirementTypes())
            || trim($parts[2]) === ''
        ) {
            return null;
        }

        return [
            'spec_id' => (int) $parts[0],
            'type' => $parts[1],
            'code' => trim($parts[2]),
        ];
    }
}
