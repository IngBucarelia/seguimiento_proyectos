<?php

declare(strict_types=1);

namespace App\Livewire\MeetingMinutes;

use App\Models\MeetingMinute;
use App\Models\Project;
use App\Models\Task;
use App\Support\RecordVisibility;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class MeetingMinutesIndex extends Component
{
    use WithPagination;

    #[Url(history: true, except: '')]
    public string $search = '';

    #[Url(as: 'project', history: true, except: 'all')]
    public string $projectFilter = 'all';

    #[Url(as: 'from', history: true, except: '')]
    public string $dateFrom = '';

    #[Url(as: 'to', history: true, except: '')]
    public string $dateTo = '';

    public bool $showFormModal = false;

    public ?int $editingMinuteId = null;

    public bool $showDetailModal = false;

    public ?int $viewingMinuteId = null;

    public string $conversionProjectId = '';

    public string $code = '';

    public ?string $projectId = null;

    public string $title = '';

    public string $meetingDate = '';

    public ?string $startTime = null;

    public ?string $endTime = null;

    public ?string $locationOrLink = null;

    /**
     * @var array<int, array{name: string, role: string}>
     */
    public array $attendees = [];

    /**
     * @var array<int, array{description: string, responsible: string, due_date: ?string, converted_task_id: ?int}>
     */
    public array $actionItems = [];

    public string $agenda = '';

    public string $notes = '';

    public string $agreements = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedProjectFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->dateFrom = trim($this->dateFrom);
        $this->dateTo = trim($this->dateTo);

        if ($this->dateFrom !== '' && $this->dateTo !== '' && $this->dateFrom > $this->dateTo) {
            $this->dateTo = $this->dateFrom;
        }

        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->dateFrom = trim($this->dateFrom);
        $this->dateTo = trim($this->dateTo);

        if ($this->dateFrom !== '' && $this->dateTo !== '' && $this->dateTo < $this->dateFrom) {
            $this->dateFrom = $this->dateTo;
        }

        $this->resetPage();
    }

    public function updatedCode(?string $value): void
    {
        $this->code = Str::upper(trim((string) $value));
    }

    public function updatedConversionProjectId(): void
    {
        $this->resetValidation('conversionProjectId');
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->projectFilter = 'all';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        Gate::authorize('create', MeetingMinute::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingMinuteId = null;
        $this->conversionProjectId = '';
        $this->showFormModal = true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[On('ai-prefill-meeting_minutes')]
    public function prefillFromAi(array $data = [], ?int $projectId = null): void
    {
        Gate::authorize('use-ai');
        Gate::authorize('create', MeetingMinute::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingMinuteId = null;
        $this->conversionProjectId = '';

        $this->projectId = $projectId !== null ? (string) $projectId : null;
        $this->title = trim((string) ($data['title'] ?? ''));
        $this->meetingDate = filled($data['meetingDate'] ?? null)
            ? (string) $data['meetingDate']
            : Carbon::today()->toDateString();
        $this->startTime = filled($data['startTime'] ?? null) ? (string) $data['startTime'] : null;
        $this->endTime = filled($data['endTime'] ?? null) ? (string) $data['endTime'] : null;
        $this->locationOrLink = filled($data['locationOrLink'] ?? null) ? (string) $data['locationOrLink'] : null;
        $this->agenda = (string) ($data['agenda'] ?? '');
        $this->notes = (string) ($data['notes'] ?? '');
        $this->agreements = (string) ($data['agreements'] ?? '');

        $this->attendees = [];

        foreach ((array) ($data['attendees'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $role = trim((string) ($row['role'] ?? ''));

            if ($name === '' && $role === '') {
                continue;
            }

            $this->attendees[] = [
                'name' => $name,
                'role' => $role,
            ];
        }

        if ($this->attendees === []) {
            $this->attendees = [['name' => '', 'role' => '']];
        }

        $this->actionItems = [];

        foreach ((array) ($data['actionItems'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $description = trim((string) ($row['description'] ?? ''));
            $responsible = trim((string) ($row['responsible'] ?? ''));
            $dueDate = filled($row['due_date'] ?? null) ? (string) $row['due_date'] : null;

            if ($description === '' && $responsible === '' && $dueDate === null) {
                continue;
            }

            $this->actionItems[] = [
                'description' => $description,
                'responsible' => $responsible,
                'due_date' => $dueDate,
                'converted_task_id' => null,
            ];
        }

        if ($this->actionItems === []) {
            $this->actionItems = [[
                'description' => '',
                'responsible' => '',
                'due_date' => null,
                'converted_task_id' => null,
            ]];
        }

        $this->showFormModal = true;
    }

    #[On('refresh-module-data')]
    public function refreshFromAi(): void
    {
        $this->resetPage();
    }

    public function openEditModal(int $minuteId): void
    {
        $minute = MeetingMinute::query()->findOrFail($minuteId);

        Gate::authorize('update', $minute);

        $this->fillForm($minute);
        $this->showDetailModal = false;
        $this->viewingMinuteId = null;
        $this->conversionProjectId = '';
        $this->showFormModal = true;
    }

    public function openDetailModal(int $minuteId): void
    {
        $minute = MeetingMinute::query()->findOrFail($minuteId);

        Gate::authorize('view', $minute);

        $this->resetValidation();
        $this->viewingMinuteId = $minute->id;
        $this->conversionProjectId = $minute->project_id !== null ? (string) $minute->project_id : '';
        $this->showFormModal = false;
        $this->showDetailModal = true;
    }

    public function updatedShowDetailModal(bool $value): void
    {
        if (! $value) {
            $this->viewingMinuteId = null;
            $this->conversionProjectId = '';
            $this->resetValidation();
        }
    }

    public function addAttendee(): void
    {
        $this->attendees[] = ['name' => '', 'role' => ''];
        $this->attendees = array_values($this->attendees);
    }

    public function removeAttendee(int $index): void
    {
        if (! array_key_exists($index, $this->attendees)) {
            return;
        }

        unset($this->attendees[$index]);
        $this->attendees = array_values($this->attendees);
        $this->resetValidation();
    }

    public function addActionItem(): void
    {
        $this->actionItems[] = [
            'description' => '',
            'responsible' => '',
            'due_date' => null,
            'converted_task_id' => null,
        ];
        $this->actionItems = array_values($this->actionItems);
    }

    public function removeActionItem(int $index): void
    {
        if (! array_key_exists($index, $this->actionItems)) {
            return;
        }

        unset($this->actionItems[$index]);
        $this->actionItems = array_values($this->actionItems);
        $this->resetValidation();
    }

    public function save(): void
    {
        $editingMinute = null;

        if ($this->editingMinuteId !== null) {
            $editingMinute = MeetingMinute::query()->findOrFail($this->editingMinuteId);
            Gate::authorize('update', $editingMinute);
        } else {
            Gate::authorize('create', MeetingMinute::class);
        }

        $this->code = Str::upper(trim($this->code));
        $this->title = trim($this->title);
        $this->meetingDate = trim($this->meetingDate);
        $this->projectId = filled($this->projectId) ? trim((string) $this->projectId) : null;
        $this->startTime = filled($this->startTime) ? trim((string) $this->startTime) : null;
        $this->endTime = filled($this->endTime) ? trim((string) $this->endTime) : null;
        $this->locationOrLink = filled($this->locationOrLink) ? trim((string) $this->locationOrLink) : null;
        $this->agenda = trim($this->agenda);
        $this->notes = trim($this->notes);
        $this->agreements = trim($this->agreements);

        $attendees = [];

        foreach ($this->attendees as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $role = trim((string) ($row['role'] ?? ''));

            if ($name === '' && $role === '') {
                continue;
            }

            $attendees[] = [
                'name' => $name,
                'role' => $role,
            ];
        }

        $this->attendees = array_values($attendees);

        $actionItems = [];

        foreach ($this->actionItems as $row) {
            if (! is_array($row)) {
                continue;
            }

            $description = trim((string) ($row['description'] ?? ''));
            $responsible = trim((string) ($row['responsible'] ?? ''));
            $dueDate = trim((string) ($row['due_date'] ?? ''));
            $convertedTaskId = isset($row['converted_task_id']) && is_numeric($row['converted_task_id'])
                ? (int) $row['converted_task_id']
                : null;

            if ($description === '' && $responsible === '' && $dueDate === '') {
                continue;
            }

            $actionItems[] = [
                'description' => $description,
                'responsible' => $responsible,
                'due_date' => $dueDate !== '' ? $dueDate : null,
                'converted_task_id' => $convertedTaskId,
            ];
        }

        $this->actionItems = array_values($actionItems);

        $this->validate($this->rules(), $this->messages());

        $data = [
            'code' => $this->code,
            'project_id' => $this->projectId !== null ? (int) $this->projectId : null,
            'title' => $this->title,
            'meeting_date' => $this->meetingDate,
            'start_time' => $this->startTime,
            'end_time' => $this->endTime,
            'location_or_link' => $this->locationOrLink,
            'attendees' => $this->attendees !== [] ? array_map(
                fn (array $row): array => [
                    'name' => (string) $row['name'],
                    'role' => filled($row['role'] ?? null) ? (string) $row['role'] : null,
                ],
                $this->attendees,
            ) : null,
            'agenda' => $this->agenda !== '' ? $this->agenda : null,
            'notes' => $this->notes !== '' ? $this->notes : null,
            'agreements' => $this->agreements !== '' ? $this->agreements : null,
            'action_items' => $this->actionItems !== [] ? array_map(
                fn (array $row): array => [
                    'description' => (string) $row['description'],
                    'responsible' => filled($row['responsible'] ?? null) ? (string) $row['responsible'] : null,
                    'due_date' => filled($row['due_date'] ?? null) ? (string) $row['due_date'] : null,
                    'converted_task_id' => isset($row['converted_task_id']) && is_numeric($row['converted_task_id'])
                        ? (int) $row['converted_task_id']
                        : null,
                ],
                $this->actionItems,
            ) : null,
        ];

        if ($editingMinute !== null) {
            $editingMinute->update($data);
            $minuteCode = $editingMinute->code;
            $message = "Acta de reunión «{$minuteCode}» actualizada correctamente.";
        } else {
            $data['created_by'] = Auth::id();
            $minute = MeetingMinute::query()->create($data);
            $message = "Acta de reunión «{$minute->code}» creada correctamente.";
        }

        $this->showFormModal = false;
        $this->resetForm();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function convertActionItemToTask(int $index): void
    {
        if ($this->viewingMinuteId === null) {
            return;
        }

        $minute = MeetingMinute::query()->findOrFail($this->viewingMinuteId);

        Gate::authorize('update', $minute);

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
            'conversionProjectId.required' => 'Selecciona un proyecto para convertir el compromiso en tarea.',
            'conversionProjectId.integer' => 'El proyecto seleccionado no es válido.',
            'conversionProjectId.exists' => 'El proyecto seleccionado no existe o fue eliminado.',
        ]);

        $actionItems = $minute->action_items ?? [];

        if (! is_array($actionItems) || ! isset($actionItems[$index]) || ! is_array($actionItems[$index])) {
            $this->dispatch('toast', type: 'error', message: 'El compromiso seleccionado ya no existe en el acta.');

            return;
        }

        if (! empty($actionItems[$index]['converted_task_id'])) {
            $this->dispatch('toast', type: 'warning', message: 'Este compromiso ya fue convertido en una tarea.');

            return;
        }

        $description = trim((string) ($actionItems[$index]['description'] ?? ''));

        if ($description === '') {
            $this->dispatch('toast', type: 'error', message: 'El compromiso no tiene una descripción válida.');

            return;
        }

        $project = RecordVisibility::apply(Project::query())
            ->findOrFail((int) $this->conversionProjectId);

        $task = DB::transaction(function () use ($minute, $index, $actionItems, $project, $description): Task {
            $task = Task::query()->create([
                'project_id' => $project->id,
                'code' => $this->generateTaskCode($project),
                'title' => Str::limit($description, 180, ''),
                'created_by' => Auth::id(),
            ]);

            $actionItems[$index]['converted_task_id'] = $task->id;
            $minute->action_items = array_values($actionItems);
            $minute->save();

            return $task;
        });

        $this->resetValidation();

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Compromiso convertido en la tarea {$task->code} correctamente.",
        );
    }

    public function confirmDeleteMinute(int $minuteId): void
    {
        $minute = MeetingMinute::query()->findOrFail($minuteId);

        Gate::authorize('delete', $minute);

        $code = e($minute->code);
        $title = e($minute->title);

        $this->dispatch(
            'confirm-delete',
            id: $minute->id,
            model: 'meeting-minute',
            title: '¿Eliminar acta de reunión?',
            text: "El acta <strong>{$code}</strong> — <strong>{$title}</strong> se eliminará del listado. Esta acción es una eliminación lógica.",
        );
    }

    #[On('confirmed-delete')]
    public function handleConfirmedDelete(int|string|null $id = null, ?string $model = null): void
    {
        if ($model !== 'meeting-minute' || ! is_numeric($id)) {
            return;
        }

        $minute = MeetingMinute::query()->find((int) $id);

        if ($minute === null) {
            $this->dispatch('toast', type: 'error', message: 'El acta de reunión ya no existe o fue eliminada.');

            return;
        }

        Gate::authorize('delete', $minute);

        $minuteId = $minute->id;
        $minuteCode = $minute->code;

        $minute->delete();

        if ($this->viewingMinuteId === $minuteId) {
            $this->showDetailModal = false;
            $this->viewingMinuteId = null;
            $this->conversionProjectId = '';
        }

        if ($this->editingMinuteId === $minuteId) {
            $this->showFormModal = false;
            $this->resetForm();
        }

        $this->resetPage();

        $this->dispatch(
            'toast',
            type: 'success',
            message: "Acta de reunión «{$minuteCode}» eliminada correctamente.",
        );
    }

    public function render(): View
    {
        $searchTerm = trim($this->search);
        $projectFilter = trim($this->projectFilter) !== '' ? trim($this->projectFilter) : 'all';
        $dateFrom = $this->normalizeDateInput($this->dateFrom);
        $dateTo = $this->normalizeDateInput($this->dateTo);

        $minutes = RecordVisibility::apply(MeetingMinute::query())
            ->with(['project:id,code,name,color', 'creator:id,name'])
            ->when($searchTerm !== '', fn (Builder $query) => $query->search($searchTerm))
            ->when($projectFilter !== 'all', fn (Builder $query) => $query->byProject($projectFilter))
            ->when($dateFrom !== null || $dateTo !== null, fn (Builder $query) => $query->forDateRange($dateFrom, $dateTo))
            ->orderByDesc('meeting_date')
            ->orderByDesc('id')
            ->paginate(10);

        $projects = RecordVisibility::apply(Project::query())
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'color']);

        $stats = [
            'total' => RecordVisibility::apply(MeetingMinute::query())->count(),
            'this_month' => RecordVisibility::apply(MeetingMinute::query())->whereBetween('meeting_date', [
                Carbon::today()->startOfMonth()->toDateString(),
                Carbon::today()->endOfMonth()->toDateString(),
            ])->count(),
            'action_items' => (int) RecordVisibility::apply(MeetingMinute::query())->pluck('action_items')->sum(
                fn (mixed $items): int => is_array($items) ? count($items) : 0,
            ),
            'with_project' => RecordVisibility::apply(MeetingMinute::query())
                ->whereNotNull('project_id')
                ->count(),
        ];

        $viewingMinute = $this->viewingMinuteId !== null
            ? RecordVisibility::apply(MeetingMinute::query())
                ->with(['project:id,code,name,color', 'creator:id,name'])
                ->find($this->viewingMinuteId)
            : null;

        $convertedTaskIds = collect(is_array($viewingMinute?->action_items) ? $viewingMinute->action_items : [])
            ->filter(fn (mixed $item): bool => is_array($item) && ! empty($item['converted_task_id']))
            ->pluck('converted_task_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        $convertedTasks = $convertedTaskIds->isNotEmpty()
            ? RecordVisibility::apply(Task::query())
                ->whereIn('id', $convertedTaskIds)
                ->get(['id', 'code', 'title'])
                ->keyBy('id')
            : collect();

        $hasActiveFilters = $searchTerm !== ''
            || $projectFilter !== 'all'
            || $dateFrom !== null
            || $dateTo !== null;

        return view('livewire.meeting-minutes.meeting-minutes-index', [
            'minutes' => $minutes,
            'projects' => $projects,
            'stats' => $stats,
            'viewingMinute' => $viewingMinute,
            'convertedTasks' => $convertedTasks,
            'hasActiveFilters' => $hasActiveFilters,
        ])->extends('layouts.app')->title('| Actas de Reunión');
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
                Rule::unique('meeting_minutes', 'code')->ignore($this->editingMinuteId),
            ],
            'projectId' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ],
            'title' => ['required', 'string', 'max:180'],
            'meetingDate' => ['required', 'date_format:Y-m-d'],
            'startTime' => ['nullable', 'date_format:H:i'],
            'endTime' => [
                'nullable',
                'date_format:H:i',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || $value === '' || $this->startTime === null || $this->startTime === '') {
                        return;
                    }

                    if ((string) $value < $this->startTime) {
                        $fail('La hora fin debe ser igual o posterior a la hora de inicio.');
                    }
                },
            ],
            'locationOrLink' => ['nullable', 'string', 'max:180'],
            'attendees' => ['array'],
            'attendees.*.name' => ['required', 'string', 'max:120'],
            'attendees.*.role' => ['nullable', 'string', 'max:120'],
            'actionItems' => ['array'],
            'actionItems.*.description' => ['required', 'string', 'max:500'],
            'actionItems.*.responsible' => ['nullable', 'string', 'max:120'],
            'actionItems.*.due_date' => ['nullable', 'date_format:Y-m-d'],
            'actionItems.*.converted_task_id' => [
                'nullable',
                'integer',
                Rule::exists('tasks', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ],
            'agenda' => ['nullable', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'agreements' => ['nullable', 'string', 'max:20000'],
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
            'code.required' => 'El código del acta es obligatorio.',
            'code.string' => 'El código debe ser un texto válido.',
            'code.max' => 'El código no puede superar los 30 caracteres.',
            'code.unique' => 'Ya existe un acta de reunión con este código.',
            'projectId.integer' => 'El proyecto seleccionado no es válido.',
            'projectId.exists' => 'El proyecto seleccionado no existe o fue eliminado.',
            'title.required' => 'El título de la reunión es obligatorio.',
            'title.string' => 'El título debe ser un texto válido.',
            'title.max' => 'El título no puede superar los 180 caracteres.',
            'meetingDate.required' => 'Selecciona la fecha de la reunión.',
            'meetingDate.date_format' => 'La fecha de la reunión no tiene un formato válido.',
            'startTime.date_format' => 'La hora de inicio debe tener un formato válido (HH:MM).',
            'endTime.date_format' => 'La hora fin debe tener un formato válido (HH:MM).',
            'locationOrLink.string' => 'El lugar o enlace debe ser un texto válido.',
            'locationOrLink.max' => 'El lugar o enlace no puede superar los 180 caracteres.',
            'attendees.array' => 'La lista de asistentes no es válida.',
            'attendees.*.name.required' => 'El nombre del asistente es obligatorio.',
            'attendees.*.name.string' => 'El nombre del asistente debe ser un texto válido.',
            'attendees.*.name.max' => 'El nombre del asistente no puede superar los 120 caracteres.',
            'attendees.*.role.string' => 'El rol o área del asistente debe ser un texto válido.',
            'attendees.*.role.max' => 'El rol o área del asistente no puede superar los 120 caracteres.',
            'actionItems.array' => 'La lista de compromisos no es válida.',
            'actionItems.*.description.required' => 'Describe el compromiso acordado.',
            'actionItems.*.description.string' => 'La descripción del compromiso debe ser un texto válido.',
            'actionItems.*.description.max' => 'La descripción del compromiso no puede superar los 500 caracteres.',
            'actionItems.*.responsible.string' => 'El responsable debe ser un texto válido.',
            'actionItems.*.responsible.max' => 'El responsable no puede superar los 120 caracteres.',
            'actionItems.*.due_date.date_format' => 'La fecha límite del compromiso no tiene un formato válido.',
            'actionItems.*.converted_task_id.integer' => 'La tarea vinculada al compromiso no es válida.',
            'actionItems.*.converted_task_id.exists' => 'La tarea vinculada al compromiso ya no existe.',
            'agenda.string' => 'La agenda debe ser un texto válido.',
            'agenda.max' => 'La agenda no puede superar los 10000 caracteres.',
            'notes.string' => 'Las notas deben ser un texto válido.',
            'notes.max' => 'Las notas no pueden superar los 20000 caracteres.',
            'agreements.string' => 'Los acuerdos deben ser un texto válido.',
            'agreements.max' => 'Los acuerdos no pueden superar los 20000 caracteres.',
        ];
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingMinuteId = null;
        $this->code = MeetingMinute::nextSuggestedCode();
        $this->projectId = null;
        $this->title = '';
        $this->meetingDate = Carbon::today()->toDateString();
        $this->startTime = null;
        $this->endTime = null;
        $this->locationOrLink = null;
        $this->attendees = [
            ['name' => '', 'role' => ''],
        ];
        $this->actionItems = [
            [
                'description' => '',
                'responsible' => '',
                'due_date' => null,
                'converted_task_id' => null,
            ],
        ];
        $this->agenda = '';
        $this->notes = '';
        $this->agreements = '';
    }

    private function fillForm(MeetingMinute $minute): void
    {
        $this->resetValidation();
        $this->editingMinuteId = $minute->id;
        $this->code = $minute->code;
        $this->projectId = $minute->project_id !== null ? (string) $minute->project_id : null;
        $this->title = $minute->title;
        $this->meetingDate = $minute->meeting_date?->format('Y-m-d') ?? Carbon::today()->toDateString();
        $this->startTime = $minute->start_time !== null ? substr((string) $minute->start_time, 0, 5) : null;
        $this->endTime = $minute->end_time !== null ? substr((string) $minute->end_time, 0, 5) : null;
        $this->locationOrLink = $minute->location_or_link;
        $this->attendees = [];

        foreach (($minute->attendees ?? []) as $attendee) {
            if (! is_array($attendee)) {
                continue;
            }

            $this->attendees[] = [
                'name' => (string) ($attendee['name'] ?? ''),
                'role' => (string) ($attendee['role'] ?? ''),
            ];
        }

        if ($this->attendees === []) {
            $this->attendees[] = ['name' => '', 'role' => ''];
        }

        $this->actionItems = [];

        foreach (($minute->action_items ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $convertedTaskId = $item['converted_task_id'] ?? null;

            $this->actionItems[] = [
                'description' => (string) ($item['description'] ?? ''),
                'responsible' => (string) ($item['responsible'] ?? ''),
                'due_date' => ! empty($item['due_date']) ? (string) $item['due_date'] : null,
                'converted_task_id' => is_numeric($convertedTaskId) ? (int) $convertedTaskId : null,
            ];
        }

        if ($this->actionItems === []) {
            $this->actionItems[] = [
                'description' => '',
                'responsible' => '',
                'due_date' => null,
                'converted_task_id' => null,
            ];
        }

        $this->agenda = (string) ($minute->agenda ?? '');
        $this->notes = (string) ($minute->notes ?? '');
        $this->agreements = (string) ($minute->agreements ?? '');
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

    private function normalizeDateInput(?string $value): ?string
    {
        $value = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);

            return $date !== null && $date->format('Y-m-d') === $value ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
