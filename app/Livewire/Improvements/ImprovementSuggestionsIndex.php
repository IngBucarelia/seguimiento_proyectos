<?php

declare(strict_types=1);

namespace App\Livewire\Improvements;

use App\Models\ImprovementSuggestion;
use App\Models\Project;
use App\Models\Task;
use App\Support\RecordVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ImprovementSuggestionsIndex extends Component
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

    public ?int $editingSuggestionId = null;

    public bool $showDetailModal = false;

    public ?int $viewingSuggestionId = null;

    public string $conversionProjectId = '';

    public ?string $projectId = null;

    public string $title = '';

    public string $priority = ImprovementSuggestion::PRIORITY_MEDIUM;

    public string $status = ImprovementSuggestion::STATUS_PENDING;

    public string $description = '';

    public string $expectedBenefit = '';

    public string $adminNotes = '';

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

    public function updatedConversionProjectId(): void
    {
        $this->resetValidation('conversionProjectId');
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
        Gate::authorize('create', ImprovementSuggestion::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingSuggestionId = null;
        $this->conversionProjectId = '';
        $this->showFormModal = true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[On('ai-prefill-improvements')]
    public function prefillFromAi(array $data = [], ?int $projectId = null): void
    {
        Gate::authorize('use-ai');
        Gate::authorize('create', ImprovementSuggestion::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingSuggestionId = null;
        $this->conversionProjectId = '';

        $priority = (string) ($data['priority'] ?? ImprovementSuggestion::PRIORITY_MEDIUM);

        $this->projectId = $projectId !== null ? (string) $projectId : null;
        $this->title = trim((string) ($data['title'] ?? ''));
        $this->priority = array_key_exists($priority, ImprovementSuggestion::priorities())
            ? $priority
            : ImprovementSuggestion::PRIORITY_MEDIUM;
        $this->description = (string) ($data['description'] ?? '');
        $this->expectedBenefit = (string) ($data['expectedBenefit'] ?? '');
        $this->adminNotes = (string) ($data['adminNotes'] ?? '');

        $this->showFormModal = true;
    }

    #[On('refresh-module-data')]
    public function refreshFromAi(): void
    {
        $this->resetPage();
    }

    public function openEditModal(int $suggestionId): void
    {
        $suggestion = ImprovementSuggestion::query()->findOrFail($suggestionId);

        Gate::authorize('update', $suggestion);

        $this->fillForm($suggestion);
        $this->showDetailModal = false;
        $this->viewingSuggestionId = null;
        $this->conversionProjectId = '';
        $this->showFormModal = true;
    }

    public function openDetailModal(int $suggestionId): void
    {
        $suggestion = ImprovementSuggestion::query()->findOrFail($suggestionId);

        Gate::authorize('view', $suggestion);

        $this->resetValidation();
        $this->viewingSuggestionId = $suggestion->id;
        $this->conversionProjectId = (string) $suggestion->project_id;
        $this->showFormModal = false;
        $this->showDetailModal = true;
    }

    public function updatedShowDetailModal(bool $value): void
    {
        if (! $value) {
            $this->viewingSuggestionId = null;
            $this->conversionProjectId = '';
            $this->resetValidation();
        }
    }

    public function save(): void
    {
        $editingSuggestion = null;
        $user = Auth::user();

        if ($this->editingSuggestionId !== null) {
            $editingSuggestion = ImprovementSuggestion::query()->findOrFail($this->editingSuggestionId);
            Gate::authorize('update', $editingSuggestion);
        } else {
            Gate::authorize('create', ImprovementSuggestion::class);
        }

        $this->projectId = filled($this->projectId) ? trim((string) $this->projectId) : null;
        $this->title = trim($this->title);
        $this->priority = strtolower(trim($this->priority));
        $this->status = strtolower(trim($this->status));
        $this->description = trim($this->description);
        $this->expectedBenefit = trim($this->expectedBenefit);
        $this->adminNotes = trim($this->adminNotes);

        $this->validate($this->rules(), $this->messages());

        $data = [
            'project_id' => (int) $this->projectId,
            'title' => $this->title,
            'description' => $this->description,
            'expected_benefit' => $this->expectedBenefit !== '' ? $this->expectedBenefit : null,
            'priority' => $this->priority,
            'status' => $this->status,
            'admin_notes' => $this->adminNotes !== '' ? $this->adminNotes : null,
        ];

        if ($editingSuggestion !== null) {
            $editingSuggestion->update($data);
            $message = "Propuesta de mejora «{$editingSuggestion->title}» actualizada correctamente.";
        } else {
            $data['user_id'] = $user?->id;
            $suggestion = ImprovementSuggestion::query()->create($data);
            $message = "Propuesta de mejora «{$suggestion->title}» creada correctamente.";
        }

        $this->showFormModal = false;
        $this->resetForm();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function updateStatus(int $suggestionId, string $status): void
    {
        $suggestion = ImprovementSuggestion::query()->findOrFail($suggestionId);

        Gate::authorize('review', $suggestion);

        $newStatus = strtolower(trim($status));

        if (! array_key_exists($newStatus, ImprovementSuggestion::statuses())) {
            $this->dispatch('toast', type: 'error', message: 'El estado seleccionado no es válido.');

            return;
        }

        if ($suggestion->status === $newStatus) {
            return;
        }

        $suggestion->update(['status' => $newStatus]);

        $statusLabel = ImprovementSuggestion::statuses()[$newStatus] ?? $newStatus;

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Estado de la propuesta actualizado a «{$statusLabel}».",
        );
    }

    public function convertToTask(int $suggestionId): void
    {
        $suggestion = ImprovementSuggestion::query()->findOrFail($suggestionId);

        Gate::authorize('convertToTask', $suggestion);

        if ($suggestion->converted_task_id !== null) {
            $linkedCode = $suggestion->convertedTask?->code;
            $message = $linkedCode !== null
                ? "Esta propuesta ya fue convertida en la tarea {$linkedCode}."
                : 'Esta propuesta ya tiene una tarea vinculada.';

            $this->dispatch('toast', type: 'warning', message: $message);

            return;
        }

        $this->conversionProjectId = trim($this->conversionProjectId);

        $this->validate([
            'conversionProjectId' => [
                'required',
                'integer',
                Rule::exists('projects', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ],
        ], [
            'conversionProjectId.required' => 'Selecciona el proyecto para la nueva tarea.',
            'conversionProjectId.integer' => 'El proyecto seleccionado no es válido.',
            'conversionProjectId.exists' => 'El proyecto seleccionado no existe o fue eliminado.',
        ]);

        $project = RecordVisibility::apply(Project::query())
            ->findOrFail((int) $this->conversionProjectId);

        $task = DB::transaction(function () use ($suggestion, $project): Task {
            $taskDescription = trim((string) $suggestion->description);

            if (filled($suggestion->expected_benefit)) {
                $taskDescription .= ($taskDescription !== '' ? "\n\n" : '')
                    ."Beneficio esperado:\n".trim((string) $suggestion->expected_benefit);
            }

            $task = Task::query()->create([
                'project_id' => $project->id,
                'code' => $this->generateTaskCode($project),
                'title' => Str::limit($suggestion->title, 180, ''),
                'description' => $taskDescription !== '' ? $taskDescription : null,
                'priority' => $suggestion->priority,
                'created_by' => Auth::id(),
            ]);

            $suggestion->update([
                'status' => ImprovementSuggestion::STATUS_CONVERTED,
                'converted_task_id' => $task->id,
            ]);

            return $task;
        });

        $this->resetValidation();

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Propuesta convertida en la tarea {$task->code} correctamente.",
        );
    }

    public function confirmDeleteSuggestion(int $suggestionId): void
    {
        $suggestion = ImprovementSuggestion::query()->findOrFail($suggestionId);

        Gate::authorize('delete', $suggestion);

        $title = e($suggestion->title);

        $this->dispatch(
            'confirm-delete',
            id: $suggestion->id,
            model: 'improvement-suggestion',
            title: '¿Eliminar propuesta de mejora?',
            text: "La propuesta <strong>{$title}</strong> se eliminará del listado. Esta acción es una eliminación lógica.",
        );
    }

    #[On('confirmed-delete')]
    public function handleConfirmedDelete(int|string|null $id = null, ?string $model = null): void
    {
        if ($model !== 'improvement-suggestion' || ! is_numeric($id)) {
            return;
        }

        $suggestion = ImprovementSuggestion::query()->find((int) $id);

        if ($suggestion === null) {
            $this->dispatch('toast', type: 'error', message: 'La propuesta de mejora ya no existe o fue eliminada.');

            return;
        }

        Gate::authorize('delete', $suggestion);

        $suggestionId = $suggestion->id;
        $suggestionTitle = $suggestion->title;

        $suggestion->delete();

        if ($this->viewingSuggestionId === $suggestionId) {
            $this->showDetailModal = false;
            $this->viewingSuggestionId = null;
            $this->conversionProjectId = '';
        }

        if ($this->editingSuggestionId === $suggestionId) {
            $this->showFormModal = false;
            $this->resetForm();
        }

        $this->resetPage();

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Propuesta de mejora «{$suggestionTitle}» eliminada correctamente.",
        );
    }

    public function render(): View
    {
        $searchTerm = trim($this->search);
        $projectFilter = trim($this->projectFilter) !== '' ? trim($this->projectFilter) : 'all';
        $statusFilter = trim($this->statusFilter) !== '' ? trim($this->statusFilter) : 'all';
        $priorityFilter = trim($this->priorityFilter) !== '' ? trim($this->priorityFilter) : 'all';

        $suggestions = RecordVisibility::apply(ImprovementSuggestion::query(), 'user_id')
            ->with(['project:id,code,name,color', 'author:id,name', 'convertedTask:id,code,title'])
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

        $statusCounts = RecordVisibility::apply(ImprovementSuggestion::query(), 'user_id')
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $stats = [
            'total' => (int) $statusCounts->sum(),
            'pending_review' => (int) ($statusCounts[ImprovementSuggestion::STATUS_PENDING] ?? 0)
                + (int) ($statusCounts[ImprovementSuggestion::STATUS_UNDER_REVIEW] ?? 0),
            'approved' => (int) ($statusCounts[ImprovementSuggestion::STATUS_APPROVED] ?? 0),
            'converted' => (int) ($statusCounts[ImprovementSuggestion::STATUS_CONVERTED] ?? 0),
        ];

        $viewingSuggestion = $this->viewingSuggestionId !== null
            ? RecordVisibility::apply(ImprovementSuggestion::query(), 'user_id')
                ->with([
                    'project:id,code,name,color',
                    'author:id,name',
                    'reviewer:id,name',
                    'convertedTask:id,project_id,code,title',
                ])
                ->find($this->viewingSuggestionId)
            : null;

        $hasActiveFilters = $searchTerm !== ''
            || $projectFilter !== 'all'
            || $statusFilter !== 'all'
            || $priorityFilter !== 'all';

        return view('livewire.improvements.improvement-suggestions-index', [
            'suggestions' => $suggestions,
            'projects' => $projects,
            'stats' => $stats,
            'viewingSuggestion' => $viewingSuggestion,
            'hasActiveFilters' => $hasActiveFilters,
        ])->extends('layouts.app')->title('| Mejoras');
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
            'title' => ['required', 'string', 'max:180'],
            'priority' => ['required', 'string', Rule::in(array_keys(ImprovementSuggestion::priorities()))],
            'status' => ['required', 'string', Rule::in(array_keys(ImprovementSuggestion::statuses()))],
            'description' => ['required', 'string', 'max:10000'],
            'expectedBenefit' => ['nullable', 'string', 'max:10000'],
            'adminNotes' => ['nullable', 'string', 'max:20000'],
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
            'projectId.required' => 'Selecciona el proyecto al que pertenece la propuesta.',
            'projectId.integer' => 'El proyecto seleccionado no es válido.',
            'projectId.exists' => 'El proyecto seleccionado no existe o fue eliminado.',
            'title.required' => 'El título de la propuesta es obligatorio.',
            'title.string' => 'El título debe ser un texto válido.',
            'title.max' => 'El título no puede superar los 180 caracteres.',
            'priority.required' => 'Selecciona la prioridad de la propuesta.',
            'priority.in' => 'La prioridad seleccionada no es válida.',
            'status.required' => 'Selecciona el estado de la propuesta.',
            'status.in' => 'El estado seleccionado no es válido.',
            'description.required' => 'Describe el problema actual y la propuesta de mejora.',
            'description.string' => 'La descripción debe ser un texto válido.',
            'description.max' => 'La descripción no puede superar los 10000 caracteres.',
            'expectedBenefit.string' => 'El beneficio esperado debe ser un texto válido.',
            'expectedBenefit.max' => 'El beneficio esperado no puede superar los 10000 caracteres.',
            'adminNotes.string' => 'Las notas de revisión deben ser un texto válido.',
            'adminNotes.max' => 'Las notas de revisión no pueden superar los 20000 caracteres.',
        ];
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingSuggestionId = null;
        $this->projectId = null;
        $this->title = '';
        $this->priority = ImprovementSuggestion::PRIORITY_MEDIUM;
        $this->status = ImprovementSuggestion::STATUS_PENDING;
        $this->description = '';
        $this->expectedBenefit = '';
        $this->adminNotes = '';
    }

    private function fillForm(ImprovementSuggestion $suggestion): void
    {
        $this->resetValidation();
        $this->editingSuggestionId = $suggestion->id;
        $this->projectId = (string) $suggestion->project_id;
        $this->title = $suggestion->title;
        $this->priority = $suggestion->priority;
        $this->status = $suggestion->status;
        $this->description = (string) ($suggestion->description ?? '');
        $this->expectedBenefit = (string) ($suggestion->expected_benefit ?? '');
        $this->adminNotes = (string) ($suggestion->admin_notes ?? '');
    }

    private function generateTaskCode(Project $project): string
    {
        $prefix = Str::upper(trim((string) $project->code));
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
