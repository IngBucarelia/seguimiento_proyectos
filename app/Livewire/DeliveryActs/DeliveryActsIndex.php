<?php

declare(strict_types=1);

namespace App\Livewire\DeliveryActs;

use App\Models\DeliveryAct;
use App\Models\Project;
use App\Support\RecordVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DeliveryActsIndex extends Component
{
    use WithPagination;

    #[Url(history: true, except: '')]
    public string $search = '';

    #[Url(as: 'project', history: true, except: 'all')]
    public string $projectFilter = 'all';

    #[Url(as: 'status', history: true, except: 'all')]
    public string $statusFilter = 'all';

    public bool $showFormModal = false;

    public ?int $editingActId = null;

    public bool $showDetailModal = false;

    public ?int $viewingActId = null;

    public string $code = '';

    public ?string $projectId = null;

    public string $title = '';

    public string $deliveryDate = '';

    public ?string $versionOrMilestone = null;

    public string $status = DeliveryAct::STATUS_DRAFT;

    public ?string $deliveredBy = null;

    public ?string $receivedBy = null;

    public string $summary = '';

    /**
     * @var array<int, array{name: string, type: ?string, notes: ?string}>
     */
    public array $deliverables = [];

    public string $acceptanceCriteria = '';

    public string $observations = '';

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

    public function updatedCode(?string $value): void
    {
        $this->code = Str::upper(trim((string) $value));
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->projectFilter = 'all';
        $this->statusFilter = 'all';
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        Gate::authorize('create', DeliveryAct::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingActId = null;
        $this->showFormModal = true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[On('ai-prefill-delivery_acts')]
    public function prefillFromAi(array $data = [], ?int $projectId = null): void
    {
        Gate::authorize('use-ai');
        Gate::authorize('create', DeliveryAct::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingActId = null;

        $status = (string) ($data['status'] ?? DeliveryAct::STATUS_DRAFT);

        $this->projectId = $projectId !== null ? (string) $projectId : null;
        $this->title = trim((string) ($data['title'] ?? ''));
        $this->deliveryDate = filled($data['deliveryDate'] ?? null)
            ? (string) $data['deliveryDate']
            : Carbon::today()->toDateString();
        $this->versionOrMilestone = filled($data['versionOrMilestone'] ?? null) ? (string) $data['versionOrMilestone'] : null;
        $this->status = array_key_exists($status, DeliveryAct::statuses()) ? $status : DeliveryAct::STATUS_DRAFT;

        if (filled($data['deliveredBy'] ?? null)) {
            $this->deliveredBy = (string) $data['deliveredBy'];
        }

        $this->receivedBy = filled($data['receivedBy'] ?? null) ? (string) $data['receivedBy'] : null;
        $this->summary = (string) ($data['summary'] ?? '');
        $this->acceptanceCriteria = (string) ($data['acceptanceCriteria'] ?? '');
        $this->observations = (string) ($data['observations'] ?? '');

        $deliverables = [];

        foreach ((array) ($data['deliverables'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $type = trim((string) ($row['type'] ?? ''));
            $notes = trim((string) ($row['notes'] ?? ''));

            if ($name === '' && $type === '' && $notes === '') {
                continue;
            }

            $deliverables[] = [
                'name' => $name,
                'type' => $type,
                'notes' => $notes,
            ];
        }

        if ($deliverables !== []) {
            $this->deliverables = $deliverables;
        }

        $this->showFormModal = true;
    }

    #[On('refresh-module-data')]
    public function refreshFromAi(): void
    {
        $this->resetPage();
    }

    public function openEditModal(int $actId): void
    {
        $deliveryAct = DeliveryAct::query()->findOrFail($actId);

        Gate::authorize('update', $deliveryAct);

        $this->fillForm($deliveryAct);
        $this->showDetailModal = false;
        $this->viewingActId = null;
        $this->showFormModal = true;
    }

    public function openDetailModal(int $actId): void
    {
        $deliveryAct = DeliveryAct::query()->findOrFail($actId);

        Gate::authorize('view', $deliveryAct);

        $this->resetValidation();
        $this->viewingActId = $deliveryAct->id;
        $this->showFormModal = false;
        $this->showDetailModal = true;
    }

    public function updatedShowDetailModal(bool $value): void
    {
        if (! $value) {
            $this->viewingActId = null;
            $this->resetValidation();
        }
    }

    public function addDeliverable(): void
    {
        $this->deliverables[] = [
            'name' => '',
            'type' => '',
            'notes' => '',
        ];
        $this->deliverables = array_values($this->deliverables);
    }

    public function removeDeliverable(int $index): void
    {
        if (! array_key_exists($index, $this->deliverables)) {
            return;
        }

        unset($this->deliverables[$index]);
        $this->deliverables = array_values($this->deliverables);
        $this->resetValidation();
    }

    public function save(): void
    {
        $editingAct = null;

        if ($this->editingActId !== null) {
            $editingAct = DeliveryAct::query()->findOrFail($this->editingActId);
            Gate::authorize('update', $editingAct);
        } else {
            Gate::authorize('create', DeliveryAct::class);
        }

        $this->code = Str::upper(trim($this->code));
        $this->projectId = filled($this->projectId) ? trim((string) $this->projectId) : null;
        $this->title = trim($this->title);
        $this->deliveryDate = trim($this->deliveryDate);
        $this->versionOrMilestone = filled($this->versionOrMilestone) ? trim((string) $this->versionOrMilestone) : null;
        $this->status = strtolower(trim($this->status));
        $this->deliveredBy = filled($this->deliveredBy) ? trim((string) $this->deliveredBy) : null;
        $this->receivedBy = filled($this->receivedBy) ? trim((string) $this->receivedBy) : null;
        $this->summary = trim($this->summary);
        $this->acceptanceCriteria = trim($this->acceptanceCriteria);
        $this->observations = trim($this->observations);

        $deliverables = [];

        foreach ($this->deliverables as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $type = trim((string) ($row['type'] ?? ''));
            $notes = trim((string) ($row['notes'] ?? ''));

            if ($name === '' && $type === '' && $notes === '') {
                continue;
            }

            $deliverables[] = [
                'name' => $name,
                'type' => $type !== '' ? $type : null,
                'notes' => $notes !== '' ? $notes : null,
            ];
        }

        $this->deliverables = array_values($deliverables);

        $this->validate($this->rules(), $this->messages());

        $data = [
            'code' => $this->code,
            'project_id' => (int) $this->projectId,
            'title' => $this->title,
            'delivery_date' => $this->deliveryDate,
            'version_or_milestone' => $this->versionOrMilestone,
            'summary' => $this->summary !== '' ? $this->summary : null,
            'deliverables' => $this->deliverables !== [] ? array_map(
                fn (array $row): array => [
                    'name' => (string) $row['name'],
                    'type' => filled($row['type'] ?? null) ? (string) $row['type'] : null,
                    'notes' => filled($row['notes'] ?? null) ? (string) $row['notes'] : null,
                ],
                $this->deliverables,
            ) : null,
            'acceptance_criteria' => $this->acceptanceCriteria !== '' ? $this->acceptanceCriteria : null,
            'observations' => $this->observations !== '' ? $this->observations : null,
            'delivered_by' => $this->deliveredBy,
            'received_by' => $this->receivedBy,
            'status' => $this->status,
        ];

        if ($editingAct !== null) {
            $editingAct->update($data);
            $message = "Acta de entrega «{$editingAct->code}» actualizada correctamente.";
        } else {
            $data['created_by'] = Auth::id();
            $deliveryAct = DeliveryAct::query()->create($data);
            $message = "Acta de entrega «{$deliveryAct->code}» creada correctamente.";
        }

        $this->showFormModal = false;
        $this->resetForm();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function updateStatus(int $actId, string $status): void
    {
        $deliveryAct = DeliveryAct::query()->findOrFail($actId);

        Gate::authorize('update', $deliveryAct);

        $newStatus = trim($status);

        if (! array_key_exists($newStatus, DeliveryAct::statuses())) {
            $this->dispatch('toast', type: 'error', message: 'El estado seleccionado no es válido.');

            return;
        }

        if ($deliveryAct->status === $newStatus) {
            return;
        }

        $deliveryAct->update(['status' => $newStatus]);

        $statusLabel = DeliveryAct::statuses()[$newStatus] ?? $newStatus;

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Estado del acta «{$deliveryAct->code}» actualizado a «{$statusLabel}».",
        );
    }

    public function confirmDeleteAct(int $actId): void
    {
        $deliveryAct = DeliveryAct::query()->findOrFail($actId);

        Gate::authorize('delete', $deliveryAct);

        $code = e($deliveryAct->code);
        $title = e($deliveryAct->title);

        $this->dispatch(
            'confirm-delete',
            id: $deliveryAct->id,
            model: 'delivery-act',
            title: '¿Eliminar acta de entrega?',
            text: "El acta <strong>{$code}</strong> — <strong>{$title}</strong> se eliminará del listado. Esta acción es una eliminación lógica.",
        );
    }

    #[On('confirmed-delete')]
    public function handleConfirmedDelete(int|string|null $id = null, ?string $model = null): void
    {
        if ($model !== 'delivery-act' || ! is_numeric($id)) {
            return;
        }

        $deliveryAct = DeliveryAct::query()->find((int) $id);

        if ($deliveryAct === null) {
            $this->dispatch('toast', type: 'error', message: 'El acta de entrega ya no existe o fue eliminada.');

            return;
        }

        Gate::authorize('delete', $deliveryAct);

        $actId = $deliveryAct->id;
        $actCode = $deliveryAct->code;

        $deliveryAct->delete();

        if ($this->viewingActId === $actId) {
            $this->showDetailModal = false;
            $this->viewingActId = null;
        }

        if ($this->editingActId === $actId) {
            $this->showFormModal = false;
            $this->resetForm();
        }

        $this->resetPage();

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Acta de entrega «{$actCode}» eliminada correctamente.",
        );
    }

    public function render(): View
    {
        $searchTerm = trim($this->search);
        $projectFilter = trim($this->projectFilter) !== '' ? trim($this->projectFilter) : 'all';
        $statusFilter = trim($this->statusFilter) !== '' ? trim($this->statusFilter) : 'all';

        $acts = RecordVisibility::apply(DeliveryAct::query())
            ->with(['project:id,code,name,color', 'creator:id,name'])
            ->when($searchTerm !== '', fn (Builder $query) => $query->search($searchTerm))
            ->when($projectFilter !== 'all', fn (Builder $query) => $query->byProject($projectFilter))
            ->when($statusFilter !== 'all', fn (Builder $query) => $query->byStatus($statusFilter))
            ->orderByDesc('delivery_date')
            ->orderByDesc('id')
            ->paginate(10);

        $projects = RecordVisibility::apply(Project::query())
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'color']);

        $statusCounts = RecordVisibility::apply(DeliveryAct::query())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $stats = [
            'total' => (int) $statusCounts->sum(),
            'draft' => (int) ($statusCounts[DeliveryAct::STATUS_DRAFT] ?? 0),
            'delivered' => (int) ($statusCounts[DeliveryAct::STATUS_DELIVERED] ?? 0),
            'accepted' => (int) ($statusCounts[DeliveryAct::STATUS_ACCEPTED] ?? 0),
        ];

        $viewingAct = $this->viewingActId !== null
            ? RecordVisibility::apply(DeliveryAct::query())
                ->with(['project:id,code,name,color', 'creator:id,name'])
                ->find($this->viewingActId)
            : null;

        $hasActiveFilters = $searchTerm !== ''
            || $projectFilter !== 'all'
            || $statusFilter !== 'all';

        return view('livewire.delivery-acts.delivery-acts-index', [
            'acts' => $acts,
            'projects' => $projects,
            'stats' => $stats,
            'viewingAct' => $viewingAct,
            'hasActiveFilters' => $hasActiveFilters,
        ])->extends('layouts.app')->title('| Actas de Entrega');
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
                'max:30',
                Rule::unique('delivery_acts', 'code')->ignore($this->editingActId),
            ],
            'projectId' => [
                'required',
                'integer',
                Rule::exists('projects', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ],
            'title' => ['required', 'string', 'max:180'],
            'deliveryDate' => ['required', 'date_format:Y-m-d'],
            'versionOrMilestone' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'string', Rule::in(array_keys(DeliveryAct::statuses()))],
            'deliveredBy' => ['nullable', 'string', 'max:150'],
            'receivedBy' => ['nullable', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'deliverables' => ['array'],
            'deliverables.*.name' => ['required', 'string', 'max:150'],
            'deliverables.*.type' => ['nullable', 'string', 'max:100'],
            'deliverables.*.notes' => ['nullable', 'string', 'max:500'],
            'acceptanceCriteria' => ['nullable', 'string', 'max:20000'],
            'observations' => ['nullable', 'string', 'max:20000'],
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
            'code.required' => 'El código del acta de entrega es obligatorio.',
            'code.string' => 'El código debe ser un texto válido.',
            'code.max' => 'El código no puede superar los 30 caracteres.',
            'code.unique' => 'Ya existe un acta de entrega con este código.',
            'projectId.required' => 'Selecciona el proyecto al que pertenece el acta.',
            'projectId.integer' => 'El proyecto seleccionado no es válido.',
            'projectId.exists' => 'El proyecto seleccionado no existe o fue eliminado.',
            'title.required' => 'El título de la entrega es obligatorio.',
            'title.string' => 'El título debe ser un texto válido.',
            'title.max' => 'El título no puede superar los 180 caracteres.',
            'deliveryDate.required' => 'Selecciona la fecha de entrega.',
            'deliveryDate.date_format' => 'La fecha de entrega no tiene un formato válido.',
            'versionOrMilestone.string' => 'La versión o hito debe ser un texto válido.',
            'versionOrMilestone.max' => 'La versión o hito no puede superar los 80 caracteres.',
            'status.required' => 'Selecciona el estado del acta.',
            'status.in' => 'El estado seleccionado no es válido.',
            'deliveredBy.string' => 'El nombre de quien entrega debe ser un texto válido.',
            'deliveredBy.max' => 'El nombre de quien entrega no puede superar los 150 caracteres.',
            'receivedBy.string' => 'El nombre de quien recibe debe ser un texto válido.',
            'receivedBy.max' => 'El nombre de quien recibe no puede superar los 150 caracteres.',
            'summary.string' => 'El resumen debe ser un texto válido.',
            'summary.max' => 'El resumen no puede superar los 10000 caracteres.',
            'deliverables.array' => 'La lista de entregables no es válida.',
            'deliverables.*.name.required' => 'El nombre del entregable es obligatorio.',
            'deliverables.*.name.string' => 'El nombre del entregable debe ser un texto válido.',
            'deliverables.*.name.max' => 'El nombre del entregable no puede superar los 150 caracteres.',
            'deliverables.*.type.string' => 'El tipo o categoría debe ser un texto válido.',
            'deliverables.*.type.max' => 'El tipo o categoría no puede superar los 100 caracteres.',
            'deliverables.*.notes.string' => 'La observación del entregable debe ser un texto válido.',
            'deliverables.*.notes.max' => 'La observación del entregable no puede superar los 500 caracteres.',
            'acceptanceCriteria.string' => 'Los criterios de aceptación deben ser un texto válido.',
            'acceptanceCriteria.max' => 'Los criterios de aceptación no pueden superar los 20000 caracteres.',
            'observations.string' => 'Las observaciones deben ser un texto válido.',
            'observations.max' => 'Las observaciones no pueden superar los 20000 caracteres.',
        ];
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingActId = null;
        $this->code = DeliveryAct::nextSuggestedCode();
        $this->projectId = null;
        $this->title = '';
        $this->deliveryDate = Carbon::today()->toDateString();
        $this->versionOrMilestone = null;
        $this->status = DeliveryAct::STATUS_DRAFT;
        $this->deliveredBy = (string) (Auth::user()?->name ?? '');
        $this->receivedBy = null;
        $this->summary = '';
        $this->deliverables = [
            [
                'name' => '',
                'type' => '',
                'notes' => '',
            ],
        ];
        $this->acceptanceCriteria = '';
        $this->observations = '';
    }

    private function fillForm(DeliveryAct $deliveryAct): void
    {
        $this->resetValidation();
        $this->editingActId = $deliveryAct->id;
        $this->code = $deliveryAct->code;
        $this->projectId = (string) $deliveryAct->project_id;
        $this->title = $deliveryAct->title;
        $this->deliveryDate = $deliveryAct->delivery_date?->format('Y-m-d') ?? Carbon::today()->toDateString();
        $this->versionOrMilestone = $deliveryAct->version_or_milestone;
        $this->status = $deliveryAct->status;
        $this->deliveredBy = $deliveryAct->delivered_by;
        $this->receivedBy = $deliveryAct->received_by;
        $this->summary = (string) ($deliveryAct->summary ?? '');
        $this->acceptanceCriteria = (string) ($deliveryAct->acceptance_criteria ?? '');
        $this->observations = (string) ($deliveryAct->observations ?? '');
        $this->deliverables = [];

        foreach (($deliveryAct->deliverables ?? []) as $deliverable) {
            if (! is_array($deliverable)) {
                continue;
            }

            $this->deliverables[] = [
                'name' => (string) ($deliverable['name'] ?? ''),
                'type' => (string) ($deliverable['type'] ?? ''),
                'notes' => (string) ($deliverable['notes'] ?? ''),
            ];
        }

        if ($this->deliverables === []) {
            $this->deliverables[] = [
                'name' => '',
                'type' => '',
                'notes' => '',
            ];
        }
    }
}
