<?php

declare(strict_types=1);

namespace App\Livewire\Requirements;

use App\Models\MeetingMinute;
use App\Models\Project;
use App\Models\SoftwareRequirementSpec;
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

class RequirementsSpecsIndex extends Component
{
    use WithPagination;

    #[Url(history: true, except: '')]
    public string $search = '';

    #[Url(as: 'project', history: true, except: 'all')]
    public string $projectFilter = 'all';

    #[Url(as: 'status', history: true, except: 'all')]
    public string $statusFilter = 'all';

    public bool $showFormModal = false;

    public ?int $editingSpecId = null;

    public bool $showDetailModal = false;

    public ?int $viewingSpecId = null;

    // Pestaña 1: Portada y metadatos
    public string $code = '';

    public ?string $projectId = null;

    public ?string $sourceMeetingMinuteId = null;

    public string $title = '';

    public string $subtitle = '';

    public string $version = SoftwareRequirementSpec::DEFAULT_VERSION;

    public string $status = SoftwareRequirementSpec::STATUS_DRAFT;

    public string $issueDate = '';

    public string $organization = SoftwareRequirementSpec::DEFAULT_ORGANIZATION;

    public string $responsibleArea = SoftwareRequirementSpec::DEFAULT_RESPONSIBLE_AREA;

    public string $sourceDocumentLabel = '';

    public string $projectTeam = '';

    public string $authorName = '';

    public string $targetPlatform = '';

    // Pestaña 2: Contexto y alcance (Secc. 1-5)
    public string $introductionBackground = '';

    public string $systemPurpose = '';

    /** @var array<int, array{value: string}> */
    public array $specificObjectives = [];

    public string $scopeSummary = '';

    /** @var array<int, array{module: string, scope_description: string}> */
    public array $scopeModules = [];

    /** @var array<int, array{value: string}> */
    public array $exclusions = [];

    public string $architectureDescription = '';

    /** @var array<int, array{state: string, responsible: string, description: string}> */
    public array $lifecycleStates = [];

    /** @var array<int, array{value: string}> */
    public array $generalFunctions = [];

    // Pestaña 3: Roles y requisitos (Secc. 6-8)
    /** @var array<int, array{role_name: string, scope_route: string, responsibilities: string}> */
    public array $userRoles = [];

    /** @var array<int, array{code: string, name: string, description: string, priority: string}> */
    public array $functionalRequirements = [];

    /** @var array<int, array{code: string, name: string, description: string, priority: string}> */
    public array $nonFunctionalRequirements = [];

    // Pestaña 4: Reglas y anexo técnico (Secc. 9-10)
    /** @var array<int, array{code: string, name: string, definition: string}> */
    public array $businessRules = [];

    /** @var array<int, array{entity: string, attributes: string, function: string}> */
    public array $technicalAnnexEntities = [];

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

    public function updatedShowDetailModal(bool $value): void
    {
        if (! $value) {
            $this->viewingSpecId = null;
        }
    }

    public function updatedProjectId(): void
    {
        $this->sourceMeetingMinuteId = null;
        $this->resetValidation('sourceMeetingMinuteId');
    }

    public function updatedSourceMeetingMinuteId(mixed $value): void
    {
        if (! is_numeric($value) || trim($this->sourceDocumentLabel) !== '') {
            return;
        }

        $minute = is_numeric($this->projectId)
            ? RecordVisibility::apply(MeetingMinute::query())
                ->where('project_id', (int) $this->projectId)
                ->find((int) $value)
            : null;

        if ($minute !== null) {
            $this->sourceDocumentLabel = Str::limit(
                sprintf('%s · %s', $minute->code, $minute->title),
                200,
                '',
            );
        }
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
        Gate::authorize('create', SoftwareRequirementSpec::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingSpecId = null;
        $this->showFormModal = true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[On('ai-prefill-requirements_specs')]
    public function prefillFromAi(array $data = [], ?int $projectId = null): void
    {
        Gate::authorize('use-ai');
        Gate::authorize('create', SoftwareRequirementSpec::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingSpecId = null;

        $this->code = SoftwareRequirementSpec::nextSuggestedCode();
        $this->projectId = $projectId !== null ? (string) $projectId : null;
        $this->sourceMeetingMinuteId = null;
        $this->title = trim((string) ($data['title'] ?? ''));
        $this->subtitle = (string) ($data['subtitle'] ?? '');
        $this->version = filled($data['version'] ?? null)
            ? (string) $data['version']
            : SoftwareRequirementSpec::DEFAULT_VERSION;
        $this->status = SoftwareRequirementSpec::STATUS_DRAFT;
        $this->issueDate = filled($data['issueDate'] ?? null)
            ? (string) $data['issueDate']
            : Carbon::today()->toDateString();
        $this->organization = filled($data['organization'] ?? null)
            ? (string) $data['organization']
            : SoftwareRequirementSpec::DEFAULT_ORGANIZATION;
        $this->responsibleArea = filled($data['responsibleArea'] ?? null)
            ? (string) $data['responsibleArea']
            : SoftwareRequirementSpec::DEFAULT_RESPONSIBLE_AREA;
        $this->sourceDocumentLabel = (string) ($data['sourceDocumentLabel'] ?? '');
        $this->projectTeam = (string) ($data['projectTeam'] ?? '');
        $this->authorName = (string) ($data['authorName'] ?? '');
        $this->targetPlatform = (string) ($data['targetPlatform'] ?? '');
        $this->introductionBackground = (string) ($data['introductionBackground'] ?? '');
        $this->systemPurpose = (string) ($data['systemPurpose'] ?? '');
        $this->scopeSummary = (string) ($data['scopeSummary'] ?? '');
        $this->architectureDescription = (string) ($data['architectureDescription'] ?? '');

        $this->specificObjectives = $this->prefillValueRows($data['specificObjectives'] ?? [], $this->specificObjectives);
        $this->scopeModules = $this->prefillRows($data['scopeModules'] ?? [], ['module', 'scope_description'], $this->scopeModules);
        $this->exclusions = $this->prefillValueRows($data['exclusions'] ?? [], []);
        $this->lifecycleStates = $this->prefillRows($data['lifecycleStates'] ?? [], ['state', 'responsible', 'description'], []);
        $this->generalFunctions = $this->prefillValueRows($data['generalFunctions'] ?? [], $this->generalFunctions);
        $this->userRoles = $this->prefillRows($data['userRoles'] ?? [], ['role_name', 'scope_route', 'responsibilities'], $this->userRoles);
        $this->functionalRequirements = $this->prefillRows($data['functionalRequirements'] ?? [], ['code', 'name', 'description', 'priority'], $this->functionalRequirements);
        $this->nonFunctionalRequirements = $this->prefillRows($data['nonFunctionalRequirements'] ?? [], ['code', 'name', 'description', 'priority'], $this->nonFunctionalRequirements);
        $this->businessRules = $this->prefillRows($data['businessRules'] ?? [], ['code', 'name', 'definition'], $this->businessRules);
        $this->technicalAnnexEntities = $this->prefillRows($data['technicalAnnexEntities'] ?? [], ['entity', 'attributes', 'function'], $this->technicalAnnexEntities);

        $this->showFormModal = true;
    }

    #[On('refresh-module-data')]
    public function refreshFromAi(): void
    {
        $this->resetPage();
    }

    /**
     * @param  array<int, array{value: string}>  $fallback
     * @return array<int, array{value: string}>
     */
    private function prefillValueRows(mixed $rows, array $fallback): array
    {
        if (! is_array($rows)) {
            return $fallback;
        }

        $result = [];

        foreach ($rows as $row) {
            if (is_array($row)) {
                $value = trim((string) ($row['value'] ?? ''));
            } else {
                $value = trim((string) $row);
            }

            if ($value === '') {
                continue;
            }

            $result[] = ['value' => $value];
        }

        return $result !== [] ? $result : $fallback;
    }

    /**
     * @param  array<int, string>  $fields
     * @param  array<int, array<string, string>>  $fallback
     * @return array<int, array<string, string>>
     */
    private function prefillRows(mixed $rows, array $fields, array $fallback): array
    {
        if (! is_array($rows)) {
            return $fallback;
        }

        $result = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $clean = [];
            $hasValue = false;

            foreach ($fields as $field) {
                $value = trim((string) ($row[$field] ?? ''));
                $clean[$field] = $value;

                if ($value !== '') {
                    $hasValue = true;
                }
            }

            if ($hasValue) {
                $result[] = $clean;
            }
        }

        return $result !== [] ? $result : $fallback;
    }

    public function openEditModal(int $specId): void
    {
        $spec = SoftwareRequirementSpec::query()->findOrFail($specId);

        Gate::authorize('update', $spec);

        $this->fillForm($spec);
        $this->showDetailModal = false;
        $this->viewingSpecId = null;
        $this->showFormModal = true;
    }

    public function openDetailModal(int $specId): void
    {
        $spec = SoftwareRequirementSpec::query()->findOrFail($specId);

        Gate::authorize('view', $spec);

        $this->resetValidation();
        $this->viewingSpecId = $spec->id;
        $this->showFormModal = false;
        $this->showDetailModal = true;
    }

    // --- Constructores dinámicos de filas ---

    public function addSpecificObjective(): void
    {
        $this->specificObjectives[] = ['value' => ''];
    }

    public function removeSpecificObjective(int|string $key): void
    {
        unset($this->specificObjectives[$key]);
    }

    public function addScopeModule(): void
    {
        $this->scopeModules[] = ['module' => '', 'scope_description' => ''];
    }

    public function removeScopeModule(int|string $key): void
    {
        unset($this->scopeModules[$key]);
    }

    public function addExclusion(): void
    {
        $this->exclusions[] = ['value' => ''];
    }

    public function removeExclusion(int|string $key): void
    {
        unset($this->exclusions[$key]);
    }

    public function addLifecycleState(): void
    {
        $this->lifecycleStates[] = ['state' => '', 'responsible' => '', 'description' => ''];
    }

    public function removeLifecycleState(int|string $key): void
    {
        unset($this->lifecycleStates[$key]);
    }

    public function addGeneralFunction(): void
    {
        $this->generalFunctions[] = ['value' => ''];
    }

    public function removeGeneralFunction(int|string $key): void
    {
        unset($this->generalFunctions[$key]);
    }

    public function addUserRole(): void
    {
        $this->userRoles[] = ['role_name' => '', 'scope_route' => '', 'responsibilities' => ''];
    }

    public function removeUserRole(int|string $key): void
    {
        unset($this->userRoles[$key]);
    }

    public function addFunctionalRequirement(): void
    {
        $this->functionalRequirements[] = [
            'code' => SoftwareRequirementSpec::nextRequirementCode('RF', $this->functionalRequirements),
            'name' => '',
            'description' => '',
            'priority' => SoftwareRequirementSpec::PRIORITY_MEDIUM,
        ];
    }

    public function removeFunctionalRequirement(int|string $key): void
    {
        unset($this->functionalRequirements[$key]);
    }

    public function addNonFunctionalRequirement(): void
    {
        $this->nonFunctionalRequirements[] = [
            'code' => SoftwareRequirementSpec::nextRequirementCode('RNF', $this->nonFunctionalRequirements),
            'name' => '',
            'description' => '',
            'priority' => SoftwareRequirementSpec::PRIORITY_MEDIUM,
        ];
    }

    public function removeNonFunctionalRequirement(int|string $key): void
    {
        unset($this->nonFunctionalRequirements[$key]);
    }

    public function addBusinessRule(): void
    {
        $this->businessRules[] = [
            'code' => SoftwareRequirementSpec::nextRequirementCode('RN', $this->businessRules),
            'name' => '',
            'definition' => '',
        ];
    }

    public function removeBusinessRule(int|string $key): void
    {
        unset($this->businessRules[$key]);
    }

    public function addTechnicalAnnexEntity(): void
    {
        $this->technicalAnnexEntities[] = ['entity' => '', 'attributes' => '', 'function' => ''];
    }

    public function removeTechnicalAnnexEntity(int|string $key): void
    {
        unset($this->technicalAnnexEntities[$key]);
    }

    public function save(): void
    {
        $editingSpec = null;

        if ($this->editingSpecId !== null) {
            $editingSpec = SoftwareRequirementSpec::query()->findOrFail($this->editingSpecId);
            Gate::authorize('update', $editingSpec);
        } else {
            Gate::authorize('create', SoftwareRequirementSpec::class);
        }

        $this->normalizeScalars();

        $this->validate($this->rules(), $this->messages());

        $data = $this->buildSpecData();

        if ($editingSpec !== null) {
            $editingSpec->update($data);
            $message = "Documento ERS {$editingSpec->code} {$editingSpec->version} actualizado correctamente.";
        } else {
            $data['created_by'] = Auth::id();
            $spec = SoftwareRequirementSpec::query()->create($data);
            $message = "Documento ERS {$spec->code} {$spec->version} creado correctamente.";
        }

        $this->showFormModal = false;
        $this->resetForm();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function duplicateSpec(int $specId): void
    {
        $source = SoftwareRequirementSpec::query()->findOrFail($specId);

        Gate::authorize('duplicate', $source);

        $newCode = SoftwareRequirementSpec::nextSuggestedCode();

        while (SoftwareRequirementSpec::withTrashed()->where('code', $newCode)->exists()) {
            $year = (int) substr($newCode, 5, 4);
            $sequence = (int) substr($newCode, 10) + 1;
            $newCode = sprintf('ERS-%d-%04d', $year, $sequence);
        }

        $newSpec = $source->replicate();
        $newSpec->code = $newCode;
        $newSpec->version = SoftwareRequirementSpec::nextVersion((string) $source->version);
        $newSpec->status = SoftwareRequirementSpec::STATUS_DRAFT;
        $newSpec->created_by = Auth::id();
        $newSpec->save();

        $this->resetPage();

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Nueva versión creada: {$newSpec->code} {$newSpec->version} en estado Borrador.",
        );
    }

    public function confirmDeleteSpec(int $specId): void
    {
        $spec = SoftwareRequirementSpec::query()->findOrFail($specId);

        Gate::authorize('delete', $spec);

        $code = e($spec->code);
        $version = e($spec->version);
        $title = e($spec->title);

        $this->dispatch(
            'confirm-delete',
            id: $spec->id,
            model: 'software-requirement-spec',
            title: '¿Eliminar documento ERS?',
            text: "El documento <strong>{$code} {$version}</strong> — <strong>{$title}</strong> se eliminará del listado. Esta acción es una eliminación lógica.",
        );
    }

    #[On('confirmed-delete')]
    public function handleConfirmedDelete(int|string|null $id = null, ?string $model = null): void
    {
        if ($model !== 'software-requirement-spec' || ! is_numeric($id)) {
            return;
        }

        $spec = SoftwareRequirementSpec::query()->find((int) $id);

        if ($spec === null) {
            $this->dispatch('toast', type: 'error', message: 'El documento ERS ya no existe o fue eliminado.');

            return;
        }

        Gate::authorize('delete', $spec);

        $specId = $spec->id;
        $label = "{$spec->code} {$spec->version}";

        $spec->delete();

        if ($this->viewingSpecId === $specId) {
            $this->showDetailModal = false;
            $this->viewingSpecId = null;
        }

        if ($this->editingSpecId === $specId) {
            $this->showFormModal = false;
            $this->resetForm();
        }

        $this->resetPage();

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Documento ERS {$label} eliminado correctamente.",
        );
    }

    public function render(): View
    {
        $searchTerm = trim($this->search);
        $projectFilter = trim($this->projectFilter) !== '' ? trim($this->projectFilter) : 'all';
        $statusFilter = array_key_exists(trim($this->statusFilter), SoftwareRequirementSpec::statuses())
            ? trim($this->statusFilter)
            : 'all';

        $specs = RecordVisibility::apply(SoftwareRequirementSpec::query())
            ->with([
                'project:id,code,name,color',
                'sourceMeetingMinute:id,code,title,meeting_date',
                'creator:id,name',
            ])
            ->when($searchTerm !== '', fn (Builder $query) => $query->search($searchTerm))
            ->when($projectFilter !== 'all', fn (Builder $query) => $query->byProject($projectFilter))
            ->when($statusFilter !== 'all', fn (Builder $query) => $query->byStatus($statusFilter))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $projects = RecordVisibility::apply(Project::query())
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'color']);

        $meetingMinutes = is_numeric($this->projectId)
            ? RecordVisibility::apply(MeetingMinute::query())
                ->where('project_id', (int) $this->projectId)
                ->orderByDesc('meeting_date')
                ->orderByDesc('id')
                ->get(['id', 'code', 'title', 'meeting_date', 'project_id'])
            : collect();

        $statusCounts = RecordVisibility::apply(SoftwareRequirementSpec::query())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $totalFunctional = (int) RecordVisibility::apply(SoftwareRequirementSpec::query())
            ->get(['functional_requirements'])
            ->sum(static fn (SoftwareRequirementSpec $spec): int => is_array($spec->functional_requirements)
                ? count($spec->functional_requirements)
                : 0);

        $stats = [
            'total' => (int) $statusCounts->sum(),
            'draft_review' => (int) ($statusCounts[SoftwareRequirementSpec::STATUS_DRAFT] ?? 0)
                + (int) ($statusCounts[SoftwareRequirementSpec::STATUS_IN_REVIEW] ?? 0),
            'approved' => (int) ($statusCounts[SoftwareRequirementSpec::STATUS_APPROVED] ?? 0),
            'total_functional' => $totalFunctional,
        ];

        $viewingSpec = $this->viewingSpecId !== null
            ? RecordVisibility::apply(SoftwareRequirementSpec::query())
                ->with([
                    'project:id,code,name,color',
                    'sourceMeetingMinute:id,code,title,meeting_date',
                    'creator:id,name',
                ])
                ->find($this->viewingSpecId)
            : null;

        $hasActiveFilters = $searchTerm !== ''
            || $projectFilter !== 'all'
            || $statusFilter !== 'all';

        return view('livewire.requirements.requirements-specs-index', [
            'specs' => $specs,
            'projects' => $projects,
            'meetingMinutes' => $meetingMinutes,
            'stats' => $stats,
            'viewingSpec' => $viewingSpec,
            'hasActiveFilters' => $hasActiveFilters,
            'statusOptions' => SoftwareRequirementSpec::statuses(),
            'priorityOptions' => SoftwareRequirementSpec::priorities(),
        ])->extends('layouts.app')->title('| Requisitos (ERS)');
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
                'uppercase',
                Rule::unique('software_requirement_specs', 'code')->ignore($this->editingSpecId),
            ],
            'projectId' => [
                'required',
                'integer',
                Rule::exists('projects', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ],
            'sourceMeetingMinuteId' => [
                'nullable',
                'integer',
                Rule::exists('meeting_minutes', 'id')
                    ->whereNull('deleted_at')
                    ->where('project_id', (int) $this->projectId)
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ],
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:220'],
            'version' => ['required', 'string', 'max:20'],
            'status' => ['required', 'string', Rule::in(array_keys(SoftwareRequirementSpec::statuses()))],
            'issueDate' => ['required', 'date_format:Y-m-d'],
            'organization' => ['required', 'string', 'max:180'],
            'responsibleArea' => ['required', 'string', 'max:150'],
            'sourceDocumentLabel' => ['nullable', 'string', 'max:200'],
            'projectTeam' => ['nullable', 'string', 'max:255'],
            'authorName' => ['nullable', 'string', 'max:180'],
            'targetPlatform' => ['nullable', 'string', 'max:255'],
            'introductionBackground' => ['nullable', 'string', 'max:50000'],
            'systemPurpose' => ['nullable', 'string', 'max:10000'],
            'specificObjectives' => ['nullable', 'array'],
            'specificObjectives.*.value' => ['nullable', 'string', 'max:500'],
            'scopeSummary' => ['nullable', 'string', 'max:20000'],
            'scopeModules' => ['nullable', 'array'],
            'scopeModules.*.module' => ['nullable', 'string', 'max:120'],
            'scopeModules.*.scope_description' => ['nullable', 'string', 'max:2000'],
            'exclusions' => ['nullable', 'array'],
            'exclusions.*.value' => ['nullable', 'string', 'max:500'],
            'architectureDescription' => ['nullable', 'string', 'max:50000'],
            'lifecycleStates' => ['nullable', 'array'],
            'lifecycleStates.*.state' => ['nullable', 'string', 'max:120'],
            'lifecycleStates.*.responsible' => ['nullable', 'string', 'max:180'],
            'lifecycleStates.*.description' => ['nullable', 'string', 'max:2000'],
            'generalFunctions' => ['nullable', 'array'],
            'generalFunctions.*.value' => ['nullable', 'string', 'max:500'],
            'userRoles' => ['nullable', 'array'],
            'userRoles.*.role_name' => ['nullable', 'string', 'max:120'],
            'userRoles.*.scope_route' => ['nullable', 'string', 'max:180'],
            'userRoles.*.responsibilities' => ['nullable', 'string', 'max:2000'],
            'functionalRequirements' => ['nullable', 'array'],
            'functionalRequirements.*.code' => ['nullable', 'string', 'max:20'],
            'functionalRequirements.*.name' => ['nullable', 'string', 'max:180'],
            'functionalRequirements.*.description' => ['nullable', 'string', 'max:5000'],
            'functionalRequirements.*.priority' => ['nullable', 'string', Rule::in(array_keys(SoftwareRequirementSpec::priorities()))],
            'nonFunctionalRequirements' => ['nullable', 'array'],
            'nonFunctionalRequirements.*.code' => ['nullable', 'string', 'max:20'],
            'nonFunctionalRequirements.*.name' => ['nullable', 'string', 'max:180'],
            'nonFunctionalRequirements.*.description' => ['nullable', 'string', 'max:5000'],
            'nonFunctionalRequirements.*.priority' => ['nullable', 'string', Rule::in(array_keys(SoftwareRequirementSpec::priorities()))],
            'businessRules' => ['nullable', 'array'],
            'businessRules.*.code' => ['nullable', 'string', 'max:20'],
            'businessRules.*.name' => ['nullable', 'string', 'max:180'],
            'businessRules.*.definition' => ['nullable', 'string', 'max:5000'],
            'technicalAnnexEntities' => ['nullable', 'array'],
            'technicalAnnexEntities.*.entity' => ['nullable', 'string', 'max:120'],
            'technicalAnnexEntities.*.attributes' => ['nullable', 'string', 'max:2000'],
            'technicalAnnexEntities.*.function' => ['nullable', 'string', 'max:2000'],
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
            'code.required' => 'El código del documento es obligatorio.',
            'code.max' => 'El código no puede superar los 30 caracteres.',
            'code.unique' => 'Ya existe un documento ERS con este código.',
            'projectId.required' => 'Selecciona el proyecto del documento.',
            'projectId.exists' => 'El proyecto seleccionado no existe o fue eliminado.',
            'sourceMeetingMinuteId.exists' => 'El acta de reunión seleccionada no existe, fue eliminada o no pertenece al proyecto elegido.',
            'title.required' => 'El título del documento es obligatorio.',
            'title.max' => 'El título no puede superar los 200 caracteres.',
            'subtitle.max' => 'El subtítulo no puede superar los 220 caracteres.',
            'version.required' => 'La versión del documento es obligatoria.',
            'version.max' => 'La versión no puede superar los 20 caracteres.',
            'status.required' => 'Selecciona el estado del documento.',
            'status.in' => 'El estado seleccionado no es válido.',
            'issueDate.required' => 'La fecha de emisión es obligatoria.',
            'issueDate.date_format' => 'La fecha de emisión debe tener un formato válido.',
            'organization.required' => 'La organización es obligatoria.',
            'responsibleArea.required' => 'El área responsable es obligatoria.',
            'functionalRequirements.*.priority.in' => 'La prioridad del requisito no es válida.',
            'nonFunctionalRequirements.*.priority.in' => 'La prioridad del requisito no es válida.',
        ];
    }

    private function normalizeScalars(): void
    {
        $this->code = strtoupper(trim($this->code));
        $this->projectId = filled($this->projectId) ? trim((string) $this->projectId) : null;
        $this->sourceMeetingMinuteId = filled($this->sourceMeetingMinuteId)
            ? trim((string) $this->sourceMeetingMinuteId)
            : null;
        $this->title = trim($this->title);
        $this->subtitle = trim($this->subtitle);
        $this->version = trim($this->version);
        $this->status = strtolower(trim($this->status));
        $this->issueDate = trim($this->issueDate);
        $this->organization = trim($this->organization);
        $this->responsibleArea = trim($this->responsibleArea);
        $this->sourceDocumentLabel = trim($this->sourceDocumentLabel);
        $this->projectTeam = trim($this->projectTeam);
        $this->authorName = trim($this->authorName);
        $this->targetPlatform = trim($this->targetPlatform);
        $this->introductionBackground = trim($this->introductionBackground);
        $this->systemPurpose = trim($this->systemPurpose);
        $this->scopeSummary = trim($this->scopeSummary);
        $this->architectureDescription = trim($this->architectureDescription);
    }

    /**
     * Build the persistable payload from the form state.
     *
     * @return array<string, mixed>
     */
    private function buildSpecData(): array
    {
        return [
            'code' => $this->code,
            'project_id' => (int) $this->projectId,
            'source_meeting_minute_id' => $this->sourceMeetingMinuteId !== null
                ? (int) $this->sourceMeetingMinuteId
                : null,
            'title' => $this->title,
            'subtitle' => $this->subtitle !== '' ? $this->subtitle : null,
            'version' => $this->version,
            'status' => $this->status,
            'issue_date' => $this->issueDate,
            'organization' => $this->organization,
            'responsible_area' => $this->responsibleArea,
            'source_document_label' => $this->sourceDocumentLabel !== '' ? $this->sourceDocumentLabel : null,
            'project_team' => $this->projectTeam !== '' ? $this->projectTeam : null,
            'author_name' => $this->authorName !== '' ? $this->authorName : null,
            'target_platform' => $this->targetPlatform !== '' ? $this->targetPlatform : null,
            'introduction_background' => $this->introductionBackground !== '' ? $this->introductionBackground : null,
            'system_purpose' => $this->systemPurpose !== '' ? $this->systemPurpose : null,
            'specific_objectives' => $this->stringList($this->specificObjectives),
            'scope_summary' => $this->scopeSummary !== '' ? $this->scopeSummary : null,
            'scope_modules' => $this->nullableRows($this->scopeModules, ['module', 'scope_description']),
            'exclusions' => $this->stringList($this->exclusions),
            'architecture_description' => $this->architectureDescription !== '' ? $this->architectureDescription : null,
            'lifecycle_states' => $this->nullableRows($this->lifecycleStates, ['state', 'responsible', 'description']),
            'general_functions' => $this->stringList($this->generalFunctions),
            'user_roles' => $this->nullableRows($this->userRoles, ['role_name', 'scope_route', 'responsibilities']),
            'functional_requirements' => $this->requirementRows($this->functionalRequirements, 'RF'),
            'non_functional_requirements' => $this->requirementRows($this->nonFunctionalRequirements, 'RNF'),
            'business_rules' => $this->nullableRows(
                $this->ensureCodes($this->businessRules, 'RN'),
                ['code', 'name', 'definition'],
            ),
            'technical_annex_entities' => $this->nullableRows($this->technicalAnnexEntities, ['entity', 'attributes', 'function']),
        ];
    }

    /**
     * Convert value rows into a clean list of strings (null when empty).
     *
     * @param  array<int|string, mixed>  $rows
     * @return list<string>|null
     */
    private function stringList(array $rows): ?array
    {
        $values = [];

        foreach ($rows as $row) {
            $value = is_array($row) ? trim((string) ($row['value'] ?? '')) : trim((string) $row);

            if ($value !== '') {
                $values[] = $value;
            }
        }

        return $values !== [] ? $values : null;
    }

    /**
     * Keep only rows with at least one filled field, trimmed and reindexed.
     *
     * @param  array<int|string, mixed>  $rows
     * @param  list<string>  $fields
     * @return list<array<string, string>>|null
     */
    private function nullableRows(array $rows, array $fields): ?array
    {
        $clean = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $cleanRow = [];
            $hasValue = false;

            foreach ($fields as $field) {
                $value = trim((string) ($row[$field] ?? ''));
                $cleanRow[$field] = $value;
                $hasValue = $hasValue || $value !== '';
            }

            if ($hasValue) {
                $clean[] = $cleanRow;
            }
        }

        return $clean !== [] ? $clean : null;
    }

    /**
     * Clean requirement rows, normalize priorities and guarantee codes.
     *
     * @param  array<int|string, mixed>  $rows
     * @return list<array{code: string, name: string, description: string, priority: string}>|null
     */
    private function requirementRows(array $rows, string $prefix): ?array
    {
        $cleaned = $this->nullableRows($rows, ['code', 'name', 'description', 'priority']) ?? [];

        if ($cleaned === []) {
            return null;
        }

        $cleaned = $this->ensureCodes($cleaned, $prefix);

        foreach ($cleaned as &$row) {
            $row['priority'] = SoftwareRequirementSpec::normalizePriority($row['priority'] ?? '');
        }
        unset($row);

        return $cleaned;
    }

    /**
     * Uppercase row codes and auto-number rows without a code.
     *
     * @param  array<int|string, mixed>  $rows
     * @return array<int, array<string, string>>
     */
    private function ensureCodes(array $rows, string $prefix): array
    {
        $rows = array_values($rows);
        $max = 0;

        foreach ($rows as $row) {
            if (is_array($row) && preg_match('/-(\d+)$/', trim((string) ($row['code'] ?? '')), $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        foreach ($rows as &$row) {
            if (! is_array($row)) {
                $row = [];
            }

            $code = strtoupper(trim((string) ($row['code'] ?? '')));

            if ($code === '') {
                $max++;
                $code = sprintf('%s-%02d', strtoupper($prefix), $max);
            }

            $row['code'] = $code;
        }
        unset($row);

        return $rows;
    }

    /**
     * Map stored strings to value rows for the form.
     *
     * @return array<int, array{value: string}>
     */
    private function rowsFromStrings(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $rows = [];

        foreach ($values as $value) {
            $rows[] = ['value' => (string) $value];
        }

        return $rows;
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingSpecId = null;
        $this->code = SoftwareRequirementSpec::nextSuggestedCode();
        $this->projectId = null;
        $this->sourceMeetingMinuteId = null;
        $this->title = '';
        $this->subtitle = '';
        $this->version = SoftwareRequirementSpec::DEFAULT_VERSION;
        $this->status = SoftwareRequirementSpec::STATUS_DRAFT;
        $this->issueDate = Carbon::today()->toDateString();
        $this->organization = SoftwareRequirementSpec::DEFAULT_ORGANIZATION;
        $this->responsibleArea = SoftwareRequirementSpec::DEFAULT_RESPONSIBLE_AREA;
        $this->sourceDocumentLabel = '';
        $this->projectTeam = '';
        $this->authorName = '';
        $this->targetPlatform = '';
        $this->introductionBackground = '';
        $this->systemPurpose = '';
        $this->specificObjectives = [['value' => '']];
        $this->scopeSummary = '';
        $this->scopeModules = [['module' => '', 'scope_description' => '']];
        $this->exclusions = [];
        $this->architectureDescription = '';
        $this->lifecycleStates = [];
        $this->generalFunctions = [['value' => '']];
        $this->userRoles = [['role_name' => '', 'scope_route' => '', 'responsibilities' => '']];
        $this->functionalRequirements = [[
            'code' => 'RF-01',
            'name' => '',
            'description' => '',
            'priority' => SoftwareRequirementSpec::PRIORITY_MEDIUM,
        ]];
        $this->nonFunctionalRequirements = [[
            'code' => 'RNF-01',
            'name' => '',
            'description' => '',
            'priority' => SoftwareRequirementSpec::PRIORITY_MEDIUM,
        ]];
        $this->businessRules = [['code' => 'RN-01', 'name' => '', 'definition' => '']];
        $this->technicalAnnexEntities = [['entity' => '', 'attributes' => '', 'function' => '']];
    }

    private function fillForm(SoftwareRequirementSpec $spec): void
    {
        $this->resetValidation();
        $this->editingSpecId = $spec->id;
        $this->code = $spec->code;
        $this->projectId = (string) $spec->project_id;
        $this->sourceMeetingMinuteId = $spec->source_meeting_minute_id !== null
            ? (string) $spec->source_meeting_minute_id
            : null;
        $this->title = $spec->title;
        $this->subtitle = (string) ($spec->subtitle ?? '');
        $this->version = $spec->version;
        $this->status = $spec->status;
        $this->issueDate = $spec->issue_date?->toDateString() ?? Carbon::today()->toDateString();
        $this->organization = $spec->organization;
        $this->responsibleArea = $spec->responsible_area;
        $this->sourceDocumentLabel = (string) ($spec->source_document_label ?? '');
        $this->projectTeam = (string) ($spec->project_team ?? '');
        $this->authorName = (string) ($spec->author_name ?? '');
        $this->targetPlatform = (string) ($spec->target_platform ?? '');
        $this->introductionBackground = (string) ($spec->introduction_background ?? '');
        $this->systemPurpose = (string) ($spec->system_purpose ?? '');
        $this->specificObjectives = $this->rowsFromStrings($spec->specific_objectives);
        $this->scopeSummary = (string) ($spec->scope_summary ?? '');
        $this->scopeModules = is_array($spec->scope_modules) ? array_values($spec->scope_modules) : [];
        $this->exclusions = $this->rowsFromStrings($spec->exclusions);
        $this->architectureDescription = (string) ($spec->architecture_description ?? '');
        $this->lifecycleStates = is_array($spec->lifecycle_states) ? array_values($spec->lifecycle_states) : [];
        $this->generalFunctions = $this->rowsFromStrings($spec->general_functions);
        $this->userRoles = is_array($spec->user_roles) ? array_values($spec->user_roles) : [];
        $this->functionalRequirements = is_array($spec->functional_requirements)
            ? array_values($spec->functional_requirements)
            : [];
        $this->nonFunctionalRequirements = is_array($spec->non_functional_requirements)
            ? array_values($spec->non_functional_requirements)
            : [];
        $this->businessRules = is_array($spec->business_rules) ? array_values($spec->business_rules) : [];
        $this->technicalAnnexEntities = is_array($spec->technical_annex_entities)
            ? array_values($spec->technical_annex_entities)
            : [];

        if ($this->specificObjectives === []) {
            $this->specificObjectives = [['value' => '']];
        }

        if ($this->scopeModules === []) {
            $this->scopeModules = [['module' => '', 'scope_description' => '']];
        }

        if ($this->generalFunctions === []) {
            $this->generalFunctions = [['value' => '']];
        }

        if ($this->userRoles === []) {
            $this->userRoles = [['role_name' => '', 'scope_route' => '', 'responsibilities' => '']];
        }
    }
}
