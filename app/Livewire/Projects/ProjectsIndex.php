<?php

declare(strict_types=1);

namespace App\Livewire\Projects;

use App\Models\Project;
use App\Support\RecordVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ProjectsIndex extends Component
{
    use WithPagination;

    #[Url(history: true, except: '')]
    public string $search = '';

    #[Url(as: 'status', history: true, except: 'all')]
    public string $statusFilter = 'all';

    public bool $showFormModal = false;

    public ?int $editingProjectId = null;

    public bool $showDetailModal = false;

    public ?int $viewingProjectId = null;

    public string $code = '';

    public string $name = '';

    public string $description = '';

    public string $status = Project::STATUS_ACTIVE;

    public ?string $start_date = null;

    public ?string $end_date = null;

    public string $color = Project::DEFAULT_COLOR;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedShowDetailModal(bool $value): void
    {
        if (! $value) {
            $this->viewingProjectId = null;
        }
    }

    public function updatedCode(?string $value): void
    {
        $this->code = Str::upper(trim((string) $value));
    }

    public function setStatusFilter(string $status): void
    {
        if ($status !== 'all' && ! array_key_exists($status, Project::statuses())) {
            return;
        }

        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        Gate::authorize('create', Project::class);

        $this->resetForm();
        $this->showFormModal = true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[On('ai-prefill-projects')]
    public function prefillFromAi(array $data = []): void
    {
        Gate::authorize('use-ai');
        Gate::authorize('create', Project::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingProjectId = null;

        $status = (string) ($data['status'] ?? Project::STATUS_ACTIVE);
        $color = (string) ($data['color'] ?? Project::DEFAULT_COLOR);

        $this->code = trim((string) ($data['code'] ?? ''));
        $this->name = trim((string) ($data['name'] ?? ''));
        $this->description = (string) ($data['description'] ?? '');
        $this->status = array_key_exists($status, Project::statuses()) ? $status : Project::STATUS_ACTIVE;
        $this->start_date = filled($data['start_date'] ?? null) ? (string) $data['start_date'] : null;
        $this->end_date = filled($data['end_date'] ?? null) ? (string) $data['end_date'] : null;
        $this->color = array_key_exists($color, Project::colors()) ? $color : Project::DEFAULT_COLOR;

        $this->showFormModal = true;
    }

    #[On('refresh-module-data')]
    public function refreshFromAi(): void
    {
        $this->resetPage();
    }

    public function openEditModal(int $projectId): void
    {
        $project = Project::query()->findOrFail($projectId);

        Gate::authorize('update', $project);

        $this->fillForm($project);
        $this->showDetailModal = false;
        $this->viewingProjectId = null;
        $this->showFormModal = true;
    }

    public function openDetailModal(int $projectId): void
    {
        $project = Project::query()->findOrFail($projectId);

        Gate::authorize('view', $project);

        $this->viewingProjectId = $project->id;
        $this->showDetailModal = true;
    }

    public function save(): void
    {
        $this->code = Str::upper(trim($this->code));
        $this->name = trim($this->name);
        $this->description = trim($this->description);
        $this->start_date = $this->start_date !== null ? trim($this->start_date) : null;
        $this->end_date = $this->end_date !== null ? trim($this->end_date) : null;

        $data = $this->validate();

        $data['code'] = Str::upper((string) $data['code']);
        $data['description'] = filled($data['description'] ?? null) ? trim((string) $data['description']) : null;
        $data['start_date'] = filled($data['start_date'] ?? null) ? (string) $data['start_date'] : null;
        $data['end_date'] = filled($data['end_date'] ?? null) ? (string) $data['end_date'] : null;
        $data['color'] = filled($data['color'] ?? null) ? (string) $data['color'] : null;

        if ($this->editingProjectId !== null) {
            $project = Project::query()->findOrFail($this->editingProjectId);

            Gate::authorize('update', $project);

            $project->update($data);
            $message = "Proyecto «{$project->name}» actualizado correctamente.";
        } else {
            Gate::authorize('create', Project::class);

            $data['created_by'] = Auth::id();

            $project = Project::create($data);
            $message = "Proyecto «{$project->name}» creado correctamente.";
        }

        $this->showFormModal = false;
        $this->resetForm();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function confirmDelete(int $projectId): void
    {
        $project = Project::query()->findOrFail($projectId);

        Gate::authorize('delete', $project);

        $code = e($project->code);
        $name = e($project->name);

        $this->dispatch(
            'confirm-delete',
            id: $project->id,
            model: 'project',
            title: '¿Eliminar proyecto?',
            text: "El proyecto <strong>{$code}</strong> — <strong>{$name}</strong> se eliminará del listado. Esta acción es una eliminación lógica.",
        );
    }

    #[On('confirmed-delete')]
    public function deleteConfirmed(?int $id = null, ?string $model = null): void
    {
        if ($id === null || ($model !== null && $model !== 'project')) {
            return;
        }

        $project = Project::query()->find($id);

        if ($project === null) {
            $this->dispatch('toast', type: 'error', message: 'El proyecto ya no existe o fue eliminado.');

            return;
        }

        Gate::authorize('delete', $project);

        $project->delete();

        if ($this->viewingProjectId === $project->id) {
            $this->showDetailModal = false;
            $this->viewingProjectId = null;
        }

        if ($this->editingProjectId === $project->id) {
            $this->showFormModal = false;
            $this->resetForm();
        }

        $this->resetPage();

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Proyecto «{$project->name}» eliminado correctamente.",
        );
    }

    /**
     * Validation rules for the create/edit form.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:15',
                Rule::unique('projects', 'code')->ignore($this->editingProjectId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', Rule::in(array_keys(Project::statuses()))],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'color' => ['nullable', 'string', Rule::in(array_keys(Project::colors()))],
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
            'code.required' => 'El código es obligatorio.',
            'code.string' => 'El código debe ser un texto válido.',
            'code.max' => 'El código no puede superar los 15 caracteres.',
            'code.unique' => 'Ya existe un proyecto con este código.',
            'name.required' => 'El nombre es obligatorio.',
            'name.string' => 'El nombre debe ser un texto válido.',
            'name.max' => 'El nombre no puede superar los 150 caracteres.',
            'description.string' => 'La descripción debe ser un texto válido.',
            'description.max' => 'La descripción no puede superar los 2000 caracteres.',
            'status.required' => 'El estado es obligatorio.',
            'status.in' => 'El estado seleccionado no es válido.',
            'start_date.date' => 'La fecha de inicio no es una fecha válida.',
            'end_date.date' => 'La fecha fin no es una fecha válida.',
            'end_date.after_or_equal' => 'La fecha fin debe ser igual o posterior a la fecha de inicio.',
            'color.in' => 'El color seleccionado no es válido.',
        ];
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingProjectId = null;
        $this->code = '';
        $this->name = '';
        $this->description = '';
        $this->status = Project::STATUS_ACTIVE;
        $this->start_date = null;
        $this->end_date = null;
        $this->color = Project::DEFAULT_COLOR;
    }

    private function fillForm(Project $project): void
    {
        $this->resetValidation();
        $this->editingProjectId = $project->id;
        $this->code = $project->code;
        $this->name = $project->name;
        $this->description = (string) ($project->description ?? '');
        $this->status = $project->status;
        $this->start_date = $project->start_date?->format('Y-m-d');
        $this->end_date = $project->end_date?->format('Y-m-d');
        $this->color = $project->accent_color;
    }

    public function render(): View
    {
        $searchTerm = trim($this->search);
        $statusFilter = array_key_exists($this->statusFilter, Project::statuses())
            ? $this->statusFilter
            : 'all';

        $projectsQuery = RecordVisibility::apply(Project::query());
        $projects = $projectsQuery
            ->when($searchTerm !== '', fn (Builder $query) => $query->search($searchTerm))
            ->when($statusFilter !== 'all', fn (Builder $query) => $query->where('status', $statusFilter))
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $stats = [
            'total' => RecordVisibility::apply(Project::query())->count(),
            'active' => RecordVisibility::apply(Project::query())->active()->count(),
            'paused' => RecordVisibility::apply(Project::query())
                ->where('status', Project::STATUS_PAUSED)
                ->count(),
            'completed' => RecordVisibility::apply(Project::query())
                ->where('status', Project::STATUS_COMPLETED)
                ->count(),
        ];

        $viewingProject = $this->viewingProjectId !== null
            ? RecordVisibility::apply(Project::query())
                ->with('creator:id,name')
                ->withCount([
                    'requirementSpecs as requirement_specs_count' => fn (Builder $query) => RecordVisibility::apply($query),
                ])
                ->find($this->viewingProjectId)
            : null;

        return view('livewire.projects.projects-index', [
            'projects' => $projects,
            'stats' => $stats,
            'statuses' => Project::statuses(),
            'colors' => Project::colors(),
            'viewingProject' => $viewingProject,
        ])->extends('layouts.app')->title('| Proyectos');
    }
}
