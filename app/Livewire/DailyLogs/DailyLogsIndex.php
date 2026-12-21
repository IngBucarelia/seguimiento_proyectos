<?php

declare(strict_types=1);

namespace App\Livewire\DailyLogs;

use App\Models\DailyLog;
use App\Models\DailyLogItem;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\RecordVisibility;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class DailyLogsIndex extends Component
{
    public string $startDate = '';

    public string $endDate = '';

    public string $selectedUserId = '';

    public bool $showFormModal = false;

    public ?int $editingLogId = null;

    public string $formDate = '';

    public bool $isNonWorkingDay = false;

    public string $nonWorkingReason = '';

    public string $yesterdaySummary = '';

    public string $todayPlan = '';

    public string $impediments = '';

    /**
     * @var array<string, array<string, mixed>>
     */
    public array $items = [];

    public int $itemSequence = 0;

    public bool $showDetailModal = false;

    public ?int $viewingLogId = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', DailyLog::class);

        $this->selectedUserId = (string) $this->authenticatedUser()->getKey();
        $this->setCurrentWeek();
    }

    public function updatedSelectedUserId(): void
    {
        $authenticatedUser = $this->authenticatedUser();
        $this->showDetailModal = false;
        $this->viewingLogId = null;

        if (! $authenticatedUser->hasRole('admin')) {
            $this->selectedUserId = (string) $authenticatedUser->getKey();

            return;
        }

        if (
            ! ctype_digit($this->selectedUserId)
            || ! User::query()->whereKey((int) $this->selectedUserId)->exists()
        ) {
            $this->selectedUserId = (string) $authenticatedUser->getKey();
            $this->addError('selectedUserId', 'El usuario seleccionado no es válido.');

            return;
        }

        $this->resetValidation('selectedUserId');
    }

    public function setCurrentWeek(): void
    {
        $start = Carbon::today()->startOfWeek(Carbon::MONDAY);

        $this->startDate = $start->toDateString();
        $this->endDate = $start->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
    }

    public function previousWeek(): void
    {
        $start = $this->parseDate($this->startDate) ?? Carbon::today()->startOfWeek(Carbon::MONDAY);
        $newStart = $start->copy()->subWeek()->startOfWeek(Carbon::MONDAY);

        $this->startDate = $newStart->toDateString();
        $this->endDate = $newStart->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
    }

    public function nextWeek(): void
    {
        $start = $this->parseDate($this->startDate) ?? Carbon::today()->startOfWeek(Carbon::MONDAY);
        $newStart = $start->copy()->addWeek()->startOfWeek(Carbon::MONDAY);

        $this->startDate = $newStart->toDateString();
        $this->endDate = $newStart->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
    }

    public function applyDateRange(): void
    {
        $fallbackStart = Carbon::today()->startOfWeek(Carbon::MONDAY);

        $start = $this->parseDate($this->startDate) ?? $fallbackStart;
        $end = $this->parseDate($this->endDate) ?? $start->copy()->endOfWeek(Carbon::SUNDAY);

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $this->startDate = $start->toDateString();
        $this->endDate = $end->toDateString();
    }

    public function openCreateModal(): void
    {
        Gate::authorize('create', DailyLog::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingLogId = null;
        $this->showFormModal = true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[On('ai-prefill-daily_logs')]
    public function prefillFromAi(array $data = [], ?int $projectId = null): void
    {
        Gate::authorize('use-ai');
        Gate::authorize('create', DailyLog::class);

        $this->resetForm();
        $this->showDetailModal = false;
        $this->viewingLogId = null;

        $isNonWorkingDay = (bool) ($data['isNonWorkingDay'] ?? false);

        $this->formDate = filled($data['formDate'] ?? null)
            ? (string) $data['formDate']
            : Carbon::today()->toDateString();
        $this->isNonWorkingDay = $isNonWorkingDay;
        $this->nonWorkingReason = (string) ($data['nonWorkingReason'] ?? '');
        $this->yesterdaySummary = (string) ($data['yesterdaySummary'] ?? '');
        $this->todayPlan = (string) ($data['todayPlan'] ?? '');
        $this->impediments = (string) ($data['impediments'] ?? '');
        $this->items = [];
        $this->itemSequence = 0;

        if (! $isNonWorkingDay && is_array($data['items'] ?? null)) {
            foreach ($data['items'] as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $rowProjectId = filled($row['project_id'] ?? null)
                    ? (string) $row['project_id']
                    : ($projectId !== null ? (string) $projectId : '');

                $this->itemSequence++;
                $key = 'item-'.$this->itemSequence;

                $this->items[$key] = [
                    'id' => null,
                    'project_id' => $rowProjectId,
                    'task_id' => filled($row['task_id'] ?? null) ? (string) $row['task_id'] : '',
                    'start_time' => filled($row['start_time'] ?? null) ? (string) $row['start_time'] : '',
                    'end_time' => filled($row['end_time'] ?? null) ? (string) $row['end_time'] : '',
                    'minutes' => (int) ($row['minutes'] ?? 0),
                    'activity' => (string) ($row['activity'] ?? ''),
                    'manual_minutes' => (bool) ($row['manual_minutes'] ?? false),
                ];
            }
        }

        if (! $isNonWorkingDay && $this->items === []) {
            $this->addItem();
        }

        $this->showFormModal = true;
    }

    #[On('refresh-module-data')]
    public function refreshFromAi(): void
    {
        $today = Carbon::today()->toDateString();

        if ($this->startDate === '' || $this->endDate === '' || $today < $this->startDate || $today > $this->endDate) {
            $this->setCurrentWeek();
        }
    }

    #[On('daily-logs-ai-applied')]
    public function focusRangeFromAi(array $dates = []): void
    {
        $parsedDates = [];

        foreach ($dates as $date) {
            if (! is_string($date)) {
                continue;
            }

            $parsed = $this->parseDate($date);

            if ($parsed !== null) {
                $parsedDates[] = $parsed;
            }
        }

        if ($parsedDates === []) {
            return;
        }

        $earliest = $parsedDates[0];
        $latest = $parsedDates[0];

        foreach ($parsedDates as $parsed) {
            if ($parsed->lt($earliest)) {
                $earliest = $parsed;
            }

            if ($parsed->gt($latest)) {
                $latest = $parsed;
            }
        }

        $earliestDate = $earliest->toDateString();
        $latestDate = $latest->toDateString();

        if (
            $this->startDate !== ''
            && $this->endDate !== ''
            && $earliestDate >= $this->startDate
            && $latestDate <= $this->endDate
        ) {
            return;
        }

        $weekStart = $earliest->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $latest->copy()->endOfWeek(Carbon::SUNDAY);

        $this->startDate = $weekStart->toDateString();
        $this->endDate = $weekEnd->toDateString();
    }

    public function openEditModal(int $logId): void
    {
        $log = DailyLog::query()->with('items')->findOrFail($logId);

        Gate::authorize('update', $log);

        $this->fillForm($log);
        $this->showDetailModal = false;
        $this->viewingLogId = null;
        $this->showFormModal = true;
    }

    public function openDetailModal(int $logId): void
    {
        $log = DailyLog::query()->findOrFail($logId);

        Gate::authorize('view', $log);

        $this->viewingLogId = $log->id;
        $this->showFormModal = false;
        $this->showDetailModal = true;
    }

    public function addItem(): void
    {
        if ($this->isNonWorkingDay) {
            return;
        }

        $this->itemSequence++;
        $key = 'item-'.$this->itemSequence;

        $this->items[$key] = [
            'id' => null,
            'project_id' => '',
            'task_id' => '',
            'start_time' => '',
            'end_time' => '',
            'minutes' => 0,
            'activity' => '',
            'manual_minutes' => false,
        ];
    }

    public function updatedItems(mixed $value, ?string $key = null): void
    {
        if ($key === null) {
            return;
        }

        $lastDot = strrpos($key, '.');

        if ($lastDot === false) {
            return;
        }

        $rowKey = substr($key, 0, $lastDot);
        $field = substr($key, $lastDot + 1);

        if (! isset($this->items[$rowKey]) || ! is_array($this->items[$rowKey])) {
            return;
        }

        if ($field === 'minutes') {
            $this->items[$rowKey]['minutes'] = max(0, (int) $value);
            $this->items[$rowKey]['manual_minutes'] = true;

            return;
        }

        if (
            in_array($field, ['start_time', 'end_time'], true)
            && empty($this->items[$rowKey]['manual_minutes'])
        ) {
            $minutes = DailyLogItem::calculateMinutes(
                $this->normalizeTimeValue($this->items[$rowKey]['start_time'] ?? null),
                $this->normalizeTimeValue($this->items[$rowKey]['end_time'] ?? null),
            );

            if ($minutes !== null) {
                $this->items[$rowKey]['minutes'] = $minutes;
            }
        }
    }

    public function calculateItemMinutes(string $key): void
    {
        if (! isset($this->items[$key]) || ! is_array($this->items[$key])) {
            return;
        }

        $minutes = DailyLogItem::calculateMinutes(
            $this->normalizeTimeValue($this->items[$key]['start_time'] ?? null),
            $this->normalizeTimeValue($this->items[$key]['end_time'] ?? null),
        );

        if ($minutes === null) {
            $this->dispatch(
                'toast',
                type: 'warning',
                message: 'Ingresa horas de inicio y fin válidas. La hora fin debe ser igual o posterior a la de inicio.',
            );

            return;
        }

        $this->items[$key]['minutes'] = $minutes;
        $this->items[$key]['manual_minutes'] = false;
    }

    public function removeItem(string $key): void
    {
        if (! isset($this->items[$key]) || ! is_array($this->items[$key])) {
            return;
        }

        $item = $this->items[$key];
        $activity = trim((string) ($item['activity'] ?? ''));
        $activityLabel = $activity !== ''
            ? '«'.e(Str::limit($activity, 60)).'»'
            : 'sin descripción';

        $itemId = $item['id'] ?? null;

        if ($itemId !== null && $itemId !== '') {
            $this->dispatch(
                'confirm-delete',
                id: (int) $itemId,
                model: 'daily-log-item',
                title: '¿Eliminar bloque de actividad?',
                text: "El bloque {$activityLabel} se eliminará permanentemente de este día.",
            );

            return;
        }

        $this->dispatch(
            'confirm-delete',
            id: $key,
            model: 'daily-log-new-item',
            title: '¿Quitar bloque de actividad?',
            text: "El bloque {$activityLabel} se quitará del formulario.",
        );
    }

    public function confirmDeleteLog(int $logId): void
    {
        $log = DailyLog::query()->findOrFail($logId);

        Gate::authorize('delete', $log);

        $date = e($log->date?->format('d/m/Y') ?? '');

        $this->dispatch(
            'confirm-delete',
            id: $log->id,
            model: 'daily-log',
            title: '¿Eliminar registro diario?',
            text: "Se eliminará el registro del <strong>{$date}</strong> y todos sus bloques de actividad. Esta acción no se puede deshacer.",
        );
    }

    #[On('confirmed-delete')]
    public function handleConfirmedDelete(int|string|null $id = null, ?string $model = null): void
    {
        if ($model === 'daily-log') {
            if (! is_numeric($id)) {
                return;
            }

            $log = DailyLog::query()->find((int) $id);

            if ($log === null) {
                $this->dispatch('toast', type: 'error', message: 'El registro diario ya no existe o fue eliminado.');

                return;
            }

            Gate::authorize('delete', $log);

            $logId = $log->id;
            $date = $log->date?->format('d/m/Y') ?? '';

            $log->delete();

            if ($this->viewingLogId === $logId) {
                $this->showDetailModal = false;
                $this->viewingLogId = null;
            }

            if ($this->editingLogId === $logId) {
                $this->showFormModal = false;
                $this->resetForm();
            }

            $this->dispatch(
                'toast',
                type: 'success',
                message: "Registro diario del {$date} eliminado correctamente.",
            );

            return;
        }

        if ($model === 'daily-log-item') {
            if (! is_numeric($id)) {
                return;
            }

            $item = DailyLogItem::query()->with('dailyLog')->find((int) $id);

            if ($item === null || $item->dailyLog === null) {
                $this->dispatch('toast', type: 'error', message: 'El bloque de actividad ya no existe.');

                return;
            }

            Gate::authorize('update', $item->dailyLog);

            $activity = Str::limit($item->activity, 60);
            $itemId = $item->id;

            $item->delete();

            foreach ($this->items as $key => $row) {
                if (isset($row['id']) && (int) $row['id'] === $itemId) {
                    unset($this->items[$key]);
                }
            }

            $this->dispatch(
                'toast',
                type: 'success',
                message: "Bloque de actividad «{$activity}» eliminado correctamente.",
            );

            return;
        }

        if ($model === 'daily-log-new-item') {
            $key = (string) ($id ?? '');

            if ($key !== '' && isset($this->items[$key])) {
                unset($this->items[$key]);

                $this->dispatch(
                    'toast',
                    type: 'success',
                    message: 'Bloque de actividad eliminado del formulario.',
                );
            }
        }
    }

    public function save(): void
    {
        $editingLog = null;

        if ($this->editingLogId !== null) {
            $editingLog = DailyLog::query()->findOrFail($this->editingLogId);
            Gate::authorize('update', $editingLog);
        } else {
            Gate::authorize('create', DailyLog::class);
        }

        $this->formDate = trim($this->formDate);
        $this->nonWorkingReason = trim($this->nonWorkingReason);
        $this->yesterdaySummary = trim($this->yesterdaySummary);
        $this->todayPlan = trim($this->todayPlan);
        $this->impediments = trim($this->impediments);

        if (! $this->isNonWorkingDay) {
            $normalizedItems = [];

            foreach ($this->items as $key => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $projectId = $item['project_id'] ?? null;
                $taskId = $item['task_id'] ?? null;

                $normalizedItems[$key] = [
                    'id' => isset($item['id']) && $item['id'] !== '' && $item['id'] !== null
                        ? (int) $item['id']
                        : null,
                    'project_id' => $projectId !== '' && $projectId !== null ? (int) $projectId : null,
                    'task_id' => $taskId !== '' && $taskId !== null ? (int) $taskId : null,
                    'start_time' => $this->normalizeTimeValue($item['start_time'] ?? null),
                    'end_time' => $this->normalizeTimeValue($item['end_time'] ?? null),
                    'minutes' => max(0, (int) ($item['minutes'] ?? 0)),
                    'activity' => trim((string) ($item['activity'] ?? '')),
                    'manual_minutes' => ! empty($item['manual_minutes']),
                ];
            }

            $this->items = $normalizedItems;
        }

        $rules = [
            'formDate' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('daily_logs', 'date')
                    ->where(fn ($query) => $query->where(
                        'user_id',
                        $editingLog?->user_id ?? Auth::id(),
                    ))
                    ->ignore($this->editingLogId),
            ],
            'isNonWorkingDay' => ['boolean'],
            'nonWorkingReason' => ['nullable', 'string', 'max:180'],
            'yesterdaySummary' => ['nullable', 'string', 'max:5000'],
            'todayPlan' => ['nullable', 'string', 'max:5000'],
            'impediments' => ['nullable', 'string', 'max:5000'],
        ];

        if (! $this->isNonWorkingDay) {
            $rules['items'] = ['required', 'array', 'min:1'];
            $rules['items.*.project_id'] = [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ];
            $rules['items.*.task_id'] = [
                'nullable',
                'integer',
                Rule::exists('tasks', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ];
            $rules['items.*.start_time'] = ['nullable', 'date_format:H:i'];
            $rules['items.*.end_time'] = [
                'nullable',
                'date_format:H:i',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $index = explode('.', $attribute)[1] ?? null;
                    $start = $index !== null ? ($this->items[$index]['start_time'] ?? null) : null;

                    if ($start !== null && $start !== '' && $value < $start) {
                        $fail('La hora fin debe ser igual o posterior a la hora de inicio.');
                    }
                },
            ];
            $rules['items.*.minutes'] = ['required', 'integer', 'min:0', 'max:1440'];
            $rules['items.*.activity'] = ['required', 'string', 'max:1000'];
        }

        $messages = [
            'formDate.required' => 'Selecciona la fecha del registro.',
            'formDate.date_format' => 'La fecha debe tener un formato válido.',
            'formDate.unique' => 'Ya existe un registro diario para esa fecha.',
            'nonWorkingReason.max' => 'El motivo no puede superar los 180 caracteres.',
            'yesterdaySummary.max' => 'El resumen de ayer no puede superar los 5000 caracteres.',
            'todayPlan.max' => 'El plan de hoy no puede superar los 5000 caracteres.',
            'impediments.max' => 'Los impedimentos no pueden superar los 5000 caracteres.',
            'items.required' => 'Agrega al menos un bloque de actividad o marca el día como no laborado.',
            'items.min' => 'Agrega al menos un bloque de actividad o marca el día como no laborado.',
            'items.*.project_id.exists' => 'El proyecto seleccionado no es válido.',
            'items.*.task_id.exists' => 'La tarea seleccionada no es válida.',
            'items.*.start_time.date_format' => 'La hora de inicio debe tener un formato válido (HH:MM).',
            'items.*.end_time.date_format' => 'La hora fin debe tener un formato válido (HH:MM).',
            'items.*.minutes.required' => 'Indica los minutos del bloque.',
            'items.*.minutes.integer' => 'Los minutos deben ser un número entero.',
            'items.*.minutes.min' => 'Los minutos no pueden ser negativos.',
            'items.*.minutes.max' => 'Los minutos de un bloque no pueden superar 1440.',
            'items.*.activity.required' => 'Describe la actividad del bloque.',
            'items.*.activity.max' => 'La actividad no puede superar los 1000 caracteres.',
        ];

        $this->validate($rules, $messages);

        $header = [
            'date' => $this->formDate,
            'yesterday_summary' => $this->yesterdaySummary !== '' ? $this->yesterdaySummary : null,
            'today_plan' => $this->todayPlan !== '' ? $this->todayPlan : null,
            'impediments' => $this->impediments !== '' ? $this->impediments : null,
            'is_non_working_day' => $this->isNonWorkingDay,
            'non_working_reason' => $this->isNonWorkingDay && $this->nonWorkingReason !== ''
                ? $this->nonWorkingReason
                : null,
        ];

        $wasEditing = $editingLog !== null;
        $wasNonWorkingBefore = $editingLog?->is_non_working_day ?? false;

        $savedLog = DB::transaction(function () use ($editingLog, $header): DailyLog {
            if ($editingLog !== null) {
                $editingLog->update($header);
                $log = $editingLog->refresh();
            } else {
                $log = DailyLog::query()->create([
                    ...$header,
                    'user_id' => Auth::id(),
                ]);
            }

            if ($log->is_non_working_day) {
                $log->items()->delete();
            } else {
                $this->syncItems($log);
            }

            return $log->load('items');
        });

        $dateLabel = $savedLog->date?->format('d/m/Y') ?? $this->formDate;

        if ($savedLog->is_non_working_day) {
            $message = $wasEditing
                ? ($wasNonWorkingBefore
                    ? "Día {$dateLabel} actualizado como no laborado."
                    : "Día {$dateLabel} marcado como no laborado correctamente.")
                : "Día {$dateLabel} registrado como no laborado.";
        } else {
            $message = $wasEditing
                ? "Registro diario del {$dateLabel} actualizado correctamente."
                : "Registro diario del {$dateLabel} creado correctamente.";
        }

        if ($savedLog->date !== null) {
            $savedDate = $savedLog->date->toDateString();

            if ($savedDate < $this->startDate || $savedDate > $this->endDate) {
                $weekStart = $savedLog->date->copy()->startOfWeek(Carbon::MONDAY);
                $this->startDate = $weekStart->toDateString();
                $this->endDate = $weekStart->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
            }
        }

        $this->showFormModal = false;
        $this->resetForm();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function render(): View
    {
        $start = $this->parseDate($this->startDate) ?? Carbon::today()->startOfWeek(Carbon::MONDAY);
        $end = $this->parseDate($this->endDate) ?? $start->copy()->endOfWeek(Carbon::SUNDAY);

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $startDate = $start->toDateString();
        $endDate = $end->toDateString();
        $authenticatedUser = $this->authenticatedUser();
        $selectedUser = $this->resolveSelectedUser($authenticatedUser);
        $canFilterByUser = $authenticatedUser->hasRole('admin');

        $logs = DailyLog::query()
            ->where('user_id', $selectedUser->getKey())
            ->forDateRange($startDate, $endDate)
            ->with(['items.project', 'items.task', 'user'])
            ->orderBy('date')
            ->get();

        $totalMinutes = (int) $logs->sum(fn (DailyLog $log): int => $log->total_minutes);
        $registeredDays = $logs->count();
        $nonWorkingDays = $logs->where('is_non_working_day', true)->count();
        $workedDays = $registeredDays - $nonWorkingDays;
        $totalHours = round($totalMinutes / 60, 2);
        $averageHours = $workedDays > 0 ? round($totalHours / $workedDays, 2) : 0.0;

        $viewingLog = $this->viewingLogId !== null
            ? RecordVisibility::apply(DailyLog::query(), 'user_id')
                ->with(['items.project', 'items.task', 'user'])
                ->find($this->viewingLogId)
            : null;

        $projects = RecordVisibility::apply(Project::query())
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $tasks = RecordVisibility::apply(Task::query())
            ->with('project:id,code,name')
            ->orderBy('code')
            ->get(['id', 'project_id', 'code', 'title']);

        $dailyLogUsers = $canFilterByUser
            ? User::query()
                ->orderBy('name')
                ->get(['id', 'name', 'job_title', 'is_active'])
            : collect();

        return view('livewire.daily-logs.daily-logs-index', [
            'logs' => $logs,
            'weeklyStats' => [
                'total_minutes' => $totalMinutes,
                'total_hours' => $totalHours,
                'registered_days' => $registeredDays,
                'non_working_days' => $nonWorkingDays,
                'worked_days' => $workedDays,
                'average_hours' => $averageHours,
            ],
            'viewingLog' => $viewingLog,
            'projects' => $projects,
            'tasks' => $tasks,
            'dailyLogUsers' => $dailyLogUsers,
            'selectedUser' => $selectedUser,
            'canFilterByUser' => $canFilterByUser,
            'isViewingOwnLogs' => (int) $selectedUser->getKey() === (int) $authenticatedUser->getKey(),
            'rangeStartLabel' => $start->format('d/m/Y'),
            'rangeEndLabel' => $end->format('d/m/Y'),
        ])->extends('layouts.app')->title('| Seguimiento Diario');
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingLogId = null;
        $this->formDate = Carbon::today()->toDateString();
        $this->isNonWorkingDay = false;
        $this->nonWorkingReason = '';
        $this->yesterdaySummary = '';
        $this->todayPlan = '';
        $this->impediments = '';
        $this->items = [];
        $this->itemSequence = 0;

        $this->addItem();
    }

    private function fillForm(DailyLog $log): void
    {
        $this->resetValidation();
        $this->editingLogId = $log->id;
        $this->formDate = $log->date?->format('Y-m-d') ?? Carbon::today()->toDateString();
        $this->isNonWorkingDay = (bool) $log->is_non_working_day;
        $this->nonWorkingReason = (string) ($log->non_working_reason ?? '');
        $this->yesterdaySummary = (string) ($log->yesterday_summary ?? '');
        $this->todayPlan = (string) ($log->today_plan ?? '');
        $this->impediments = (string) ($log->impediments ?? '');
        $this->items = [];
        $this->itemSequence = 0;

        foreach ($log->items as $item) {
            $this->itemSequence++;
            $key = 'item-'.$this->itemSequence;

            $this->items[$key] = [
                'id' => $item->id,
                'project_id' => $item->project_id !== null ? (string) $item->project_id : '',
                'task_id' => $item->task_id !== null ? (string) $item->task_id : '',
                'start_time' => $item->start_time !== null ? substr($item->start_time, 0, 5) : '',
                'end_time' => $item->end_time !== null ? substr($item->end_time, 0, 5) : '',
                'minutes' => (int) $item->minutes,
                'activity' => (string) $item->activity,
                'manual_minutes' => false,
            ];
        }

        if (! $this->isNonWorkingDay && $this->items === []) {
            $this->addItem();
        }
    }

    private function syncItems(DailyLog $log): void
    {
        $existingIds = $log->items()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $keptIds = [];

        foreach ($this->items as $row) {
            if (! is_array($row)) {
                continue;
            }

            $itemData = [
                'project_id' => $row['project_id'] ?? null,
                'task_id' => $row['task_id'] ?? null,
                'start_time' => $row['start_time'] ?? null,
                'end_time' => $row['end_time'] ?? null,
                'minutes' => (int) ($row['minutes'] ?? 0),
                'activity' => (string) ($row['activity'] ?? ''),
            ];

            $rowId = isset($row['id']) ? (int) $row['id'] : null;

            if ($rowId !== null && in_array($rowId, $existingIds, true)) {
                $item = $log->items()->whereKey($rowId)->first();

                if ($item !== null) {
                    $item->update($itemData);
                    $keptIds[] = $item->id;

                    continue;
                }
            }

            $created = $log->items()->create($itemData);
            $keptIds[] = $created->id;
        }

        if ($keptIds === []) {
            $log->items()->delete();
        } else {
            $log->items()->whereNotIn('id', $keptIds)->delete();
        }
    }

    private function parseDate(string $value): ?Carbon
    {
        $value = trim($value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);

            if ($date === null || $date->format('Y-m-d') !== $value) {
                return null;
            }

            return $date;
        } catch (Throwable) {
            return null;
        }
    }

    private function normalizeTimeValue(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    private function resolveSelectedUser(User $authenticatedUser): User
    {
        if (! $authenticatedUser->hasRole('admin') || ! ctype_digit($this->selectedUserId)) {
            return $authenticatedUser;
        }

        return User::query()->find((int) $this->selectedUserId) ?? $authenticatedUser;
    }
}
