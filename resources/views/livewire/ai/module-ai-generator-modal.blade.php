@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-2.5 text-sm text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors placeholder-[var(--color-glass-text-muted)]';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
    $promptOptional = $isTasksModule && $selectedRequirementSpec !== null;
    $selectedProjectId = trim($projectId);
    $selectedProject = $isTasksModule && $selectedProjectId !== ''
        ? $projects->first(fn ($project) => (string) $project->id === $selectedProjectId)
        : null;
    $selectedTaskCount = count(array_filter(
        $taskProposals,
        static fn ($proposal): bool => is_array($proposal) && (bool) ($proposal['selected'] ?? false),
    ));
    $totalTaskCount = count($taskProposals);
    $taskPriorityLabels = \App\Models\Task::priorities();
    $taskStatusLabels = \App\Models\Task::statuses();
    $requirementTypeLabels = \App\Models\Task::requirementTypes();
    $isDailyLogsModule = $isDailyLogsModule ?? false;
    $previewTasks = $previewTasks ?? collect();
    $selectedDailyLogDayCount = count(array_filter(
        $dailyLogDays,
        static fn ($day): bool => is_array($day) && (bool) ($day['selected'] ?? false),
    ));
    $totalDailyLogDayCount = count($dailyLogDays);
    $selectedDailyLogTaskUpdateCount = count(array_filter(
        $dailyLogTaskUpdates,
        static fn ($update): bool => is_array($update) && (bool) ($update['selected'] ?? false),
    ));
    $totalDailyLogTaskUpdateCount = count($dailyLogTaskUpdates);
@endphp

<div wire:key="module-ai-generator-{{ $module }}">
    <x-glass-modal :title="'✨ Generar con IA · '.$moduleLabel" width="max-w-2xl" open-property="showModal">
        <div class="space-y-4">
            @if($isTasksModule && $hasTaskPreview)
                {{-- Vista previa de tareas generadas --}}
                <div class="space-y-4">
                    <div class="rounded-2xl border border-[var(--color-glass-primary)]/25 bg-[var(--color-glass-primary)]/[0.06] px-4 py-3.5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[var(--color-glass-text)]">
                                    Se generaron {{ $totalTaskCount }} {{ $totalTaskCount === 1 ? 'propuesta de tarea' : 'propuestas de tareas' }}
                                </p>
                                <p class="mt-1 text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                                    Revisa y selecciona las tareas que deseas crear. Después podrás ajustar sus datos desde el módulo de Tareas.
                                </p>
                                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-[var(--color-glass-text-muted)]">
                                    @if($selectedProject)
                                        <span>
                                            <span class="font-semibold text-[var(--color-glass-text)]">Proyecto:</span>
                                            {{ $selectedProject->code }} · {{ $selectedProject->name }}
                                        </span>
                                    @endif
                                    @if($selectedRequirementSpec)
                                        <span>
                                            <span class="font-semibold text-[var(--color-glass-text)]">ERS:</span>
                                            {{ $selectedRequirementSpec->code }} · {{ $selectedRequirementSpec->version }}
                                        </span>
                                    @else
                                        <span>
                                            <span class="font-semibold text-[var(--color-glass-text)]">ERS:</span>
                                            sin ERS asociado
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex shrink-0 flex-wrap gap-1.5">
                                <button
                                    type="button"
                                    wire:click="selectAllTaskProposals"
                                    class="rounded-lg border border-[var(--color-glass-border)] bg-white/70 px-2.5 py-1 text-[11px] font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white"
                                >
                                    Seleccionar todas
                                </button>
                                <button
                                    type="button"
                                    wire:click="selectAllTaskProposals(false)"
                                    class="rounded-lg border border-[var(--color-glass-border)] bg-white/70 px-2.5 py-1 text-[11px] font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white"
                                >
                                    Ninguna
                                </button>
                            </div>
                        </div>
                    </div>

                    @error('taskProposals')
                        <p class="rounded-xl border border-red-200 bg-red-50/80 px-3.5 py-2.5 text-xs text-red-700">{{ $message }}</p>
                    @enderror

                    <div class="space-y-2.5">
                        @foreach($taskProposals as $index => $proposal)
                            @php
                                $isSelectedProposal = (bool) ($proposal['selected'] ?? false);
                                $proposalPriority = (string) ($proposal['priority'] ?? '');
                                $proposalStatus = (string) ($proposal['status'] ?? '');
                                $proposalRequirementType = (string) ($proposal['requirement_type'] ?? '');
                                $proposalRequirementCode = trim((string) ($proposal['requirement_code'] ?? ''));
                                $proposalRequirementName = trim((string) ($proposal['requirement_name'] ?? ''));
                                $proposalDueDate = trim((string) ($proposal['dueDate'] ?? ''));
                                $priorityVariant = match ($proposalPriority) {
                                    \App\Models\Task::PRIORITY_HIGH => 'danger',
                                    \App\Models\Task::PRIORITY_LOW => 'neutral',
                                    default => 'warning',
                                };
                            @endphp
                            <label
                                wire:key="ai-task-proposal-{{ $module }}-{{ $index }}"
                                class="flex cursor-pointer gap-3 rounded-2xl border p-3.5 transition-colors {{ $isSelectedProposal ? 'border-[var(--color-glass-primary)]/45 bg-[var(--color-glass-primary)]/[0.05]' : 'border-[var(--color-glass-border)] bg-white/45 hover:bg-white/70' }}"
                            >
                                <input
                                    type="checkbox"
                                    wire:model.live="taskProposals.{{ $index }}.selected"
                                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-[var(--color-glass-border)] accent-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]"
                                />
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($proposalRequirementType !== '' && $proposalRequirementCode !== '')
                                            <x-glass-badge variant="info">Del ERS</x-glass-badge>
                                            <x-glass-badge variant="neutral">
                                                {{ $requirementTypeLabels[$proposalRequirementType] ?? $proposalRequirementType }} · {{ $proposalRequirementCode }}
                                            </x-glass-badge>
                                        @else
                                            <x-glass-badge variant="primary">Adicional</x-glass-badge>
                                        @endif
                                        @if($proposalPriority !== '')
                                            <x-glass-badge :variant="$priorityVariant">
                                                Prioridad {{ $taskPriorityLabels[$proposalPriority] ?? $proposalPriority }}
                                            </x-glass-badge>
                                        @endif
                                        @if($proposalStatus !== '')
                                            <x-glass-badge variant="neutral">
                                                {{ $taskStatusLabels[$proposalStatus] ?? $proposalStatus }}
                                            </x-glass-badge>
                                        @endif
                                        @if($proposalDueDate !== '')
                                            <span class="text-[11px] text-[var(--color-glass-text-muted)]">Vence: {{ $proposalDueDate }}</span>
                                        @endif
                                    </div>
                                    <p class="text-sm font-semibold leading-snug text-[var(--color-glass-text)]">
                                        {{ $proposal['title'] ?? 'Sin título' }}
                                    </p>
                                    @if($proposalRequirementName !== '')
                                        <p class="text-[11px] text-[var(--color-glass-text-muted)]">
                                            Requisito: {{ $proposalRequirementName }}
                                        </p>
                                    @endif
                                    @if(filled($proposal['description'] ?? null))
                                        <p class="max-h-24 overflow-y-auto whitespace-pre-line pr-1 text-xs leading-relaxed text-[var(--color-glass-text-muted)]">{{ $proposal['description'] }}</p>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @elseif($isDailyLogsModule && $hasDailyLogPreview)
                {{-- Vista previa de seguimiento diario generado --}}
                @php
                    $weekdayLabels = [0 => 'Domingo', 1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado'];
                    $previewLabelClass = 'mb-1 block text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]';
                @endphp
                <div class="space-y-4">
                    <div class="rounded-2xl border border-[var(--color-glass-primary)]/25 bg-[var(--color-glass-primary)]/[0.06] px-4 py-3.5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[var(--color-glass-text)]">
                                    Se generaron {{ $totalDailyLogDayCount }} {{ $totalDailyLogDayCount === 1 ? 'día' : 'días' }} para el seguimiento diario
                                </p>
                                <p class="mt-1 text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                                    Revisa y ajusta los días, los bloques de actividad, los resúmenes y los cambios de estado antes de guardar. Los días ya registrados se actualizarán reemplazando sus bloques actuales.
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-wrap gap-1.5">
                                <button
                                    type="button"
                                    wire:click="selectAllDailyLogDays"
                                    class="rounded-lg border border-[var(--color-glass-border)] bg-white/70 px-2.5 py-1 text-[11px] font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white"
                                >
                                    Seleccionar todos
                                </button>
                                <button
                                    type="button"
                                    wire:click="selectAllDailyLogDays(false)"
                                    class="rounded-lg border border-[var(--color-glass-border)] bg-white/70 px-2.5 py-1 text-[11px] font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white"
                                >
                                    Ninguno
                                </button>
                            </div>
                        </div>
                    </div>

                    @if($errorMessage)
                        <div class="rounded-xl border border-red-200 bg-red-50/80 px-3.5 py-2.5 text-xs leading-relaxed text-red-700">
                            {{ $errorMessage }}
                        </div>
                    @endif

                    @error('dailyLogDays')
                        <p class="rounded-xl border border-red-200 bg-red-50/80 px-3.5 py-2.5 text-xs text-red-700">{{ $message }}</p>
                    @enderror

                    <div class="space-y-3">
                        @foreach($dailyLogDays as $dayIndex => $day)
                            @php
                                $daySelected = (bool) ($day['selected'] ?? false);
                                $dayDate = (string) ($day['date'] ?? '');
                                $dayDateObject = $dayDate !== '' ? \Illuminate\Support\Carbon::parse($dayDate) : null;
                                $dayDateLabel = $dayDateObject !== null ? $dayDateObject->format('d/m/Y') : 'Sin fecha';
                                $dayWeekdayLabel = $dayDateObject !== null ? ($weekdayLabels[$dayDateObject->dayOfWeek] ?? '') : '';
                                $isNonWorking = (bool) ($day['isNonWorkingDay'] ?? false);
                                $dayItems = is_array($day['items'] ?? null) ? $day['items'] : [];
                                $daySelectedItems = array_values(array_filter(
                                    $dayItems,
                                    static fn ($item): bool => is_array($item) && (bool) ($item['selected'] ?? true),
                                ));
                                $dayItemsCount = count($dayItems);
                                $daySelectedItemsCount = count($daySelectedItems);
                                $dayBlocksLabel = $daySelectedItemsCount === $dayItemsCount
                                    ? $dayItemsCount.' '.($dayItemsCount === 1 ? 'bloque' : 'bloques')
                                    : $daySelectedItemsCount.' de '.$dayItemsCount.' bloques';
                                $dayTotalMinutes = (int) array_sum(array_map(
                                    static fn (array $item): int => max(0, (int) ($item['minutes'] ?? 0)),
                                    $daySelectedItems,
                                ));
                                $isExistingDay = ($day['existing_log_id'] ?? null) !== null;
                                $existingItemsCount = (int) ($day['existing_items_count'] ?? 0);
                                $existingTotalMinutes = (int) ($day['existing_total_minutes'] ?? 0);
                            @endphp
                            <div
                                wire:key="ai-daily-log-day-{{ $dayIndex }}-{{ $dayDate }}"
                                class="rounded-2xl border p-4 transition-colors {{ $daySelected ? 'border-[var(--color-glass-primary)]/40 bg-[var(--color-glass-primary)]/[0.04]' : 'border-[var(--color-glass-border)] bg-white/35 opacity-70' }}"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <label class="flex min-w-0 cursor-pointer items-start gap-3">
                                        <input
                                            type="checkbox"
                                            wire:model.live="dailyLogDays.{{ $dayIndex }}.selected"
                                            class="mt-0.5 h-4 w-4 shrink-0 rounded border-[var(--color-glass-border)] accent-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]"
                                        />
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-[var(--color-glass-text)]">
                                                {{ $dayWeekdayLabel !== '' ? $dayWeekdayLabel.' ' : '' }}{{ $dayDateLabel }}
                                            </span>
                                            <span class="mt-1 flex flex-wrap items-center gap-1.5">
                                                @if($isNonWorking)
                                                    <x-glass-badge variant="warning">Día no laborado</x-glass-badge>
                                                @else
                                                    <x-glass-badge variant="neutral">{{ $dayBlocksLabel }}</x-glass-badge>
                                                    <x-glass-badge variant="info">{{ $dayTotalMinutes }} min · {{ number_format(round($dayTotalMinutes / 60, 2), 2) }} h</x-glass-badge>
                                                @endif
                                                @if($isExistingDay)
                                                    <x-glass-badge variant="warning">Ya registrado · se actualizará ({{ $existingItemsCount }} bloques, {{ $existingTotalMinutes }} min)</x-glass-badge>
                                                @else
                                                    <x-glass-badge variant="success">Nuevo</x-glass-badge>
                                                @endif
                                            </span>
                                        </span>
                                    </label>
                                </div>

                                @if($isExistingDay)
                                    <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2 text-[11px] leading-relaxed text-amber-800">
                                        Ya existe un registro para esta fecha. Al guardar se actualizarán el resumen y el plan del día, y sus bloques actuales se reemplazarán por los bloques seleccionados en esta propuesta.
                                    </p>
                                @endif

                                @if($isNonWorking)
                                    <div class="mt-3">
                                        <label for="ai-daily-non-working-reason-{{ $dayIndex }}" class="{{ $previewLabelClass }}">Motivo del día no laborado</label>
                                        <input
                                            id="ai-daily-non-working-reason-{{ $dayIndex }}"
                                            type="text"
                                            wire:model="dailyLogDays.{{ $dayIndex }}.nonWorkingReason"
                                            maxlength="180"
                                            placeholder="Ej. Día festivo o ausencia"
                                            class="{{ $inputClass }} {{ $inputNormal }} py-2 text-xs"
                                        />
                                    </div>
                                @endif

                                <div class="mt-3 grid gap-2.5 md:grid-cols-2">
                                    <div class="md:col-span-2">
                                        <label for="ai-daily-summary-{{ $dayIndex }}" class="{{ $previewLabelClass }}">Resumen del día</label>
                                        <textarea
                                            id="ai-daily-summary-{{ $dayIndex }}"
                                            wire:model="dailyLogDays.{{ $dayIndex }}.yesterdaySummary"
                                            rows="2"
                                            placeholder="Resumen de lo realizado este día..."
                                            class="{{ $inputClass }} {{ $inputNormal }} py-2 text-xs"
                                        ></textarea>
                                    </div>
                                    <div>
                                        <label for="ai-daily-plan-{{ $dayIndex }}" class="{{ $previewLabelClass }}">Plan siguiente</label>
                                        <textarea
                                            id="ai-daily-plan-{{ $dayIndex }}"
                                            wire:model="dailyLogDays.{{ $dayIndex }}.todayPlan"
                                            rows="2"
                                            placeholder="Plan o siguientes pasos (opcional)..."
                                            class="{{ $inputClass }} {{ $inputNormal }} py-2 text-xs"
                                        ></textarea>
                                    </div>
                                    <div>
                                        <label for="ai-daily-impediments-{{ $dayIndex }}" class="{{ $previewLabelClass }}">Impedimentos</label>
                                        <textarea
                                            id="ai-daily-impediments-{{ $dayIndex }}"
                                            wire:model="dailyLogDays.{{ $dayIndex }}.impediments"
                                            rows="2"
                                            placeholder="Impedimentos o bloqueos (opcional)..."
                                            class="{{ $inputClass }} {{ $inputNormal }} py-2 text-xs"
                                        ></textarea>
                                    </div>
                                </div>

                                @if(! $isNonWorking)
                                    <div class="mt-4 space-y-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">
                                                Bloques de actividad
                                            </p>
                                            <span class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                                                Total seleccionado: {{ $dayTotalMinutes }} min · {{ number_format(round($dayTotalMinutes / 60, 2), 2) }} h
                                            </span>
                                        </div>

                                        @if($dayItems === [])
                                            <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-3 py-4 text-center text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                                                Este día no tiene bloques de actividad en la propuesta. Marca el día como no laborado o vuelve a generar la propuesta con más detalle.
                                            </p>
                                        @else
                                            @foreach($dayItems as $itemIndex => $item)
                                                @php
                                                    $itemSelected = (bool) ($item['selected'] ?? true);
                                                    $itemProjectId = trim((string) ($item['project_id'] ?? ''));
                                                    $itemTaskId = trim((string) ($item['task_id'] ?? ''));
                                                    $itemMinutes = max(0, (int) ($item['minutes'] ?? 0));
                                                    $itemTasks = $itemProjectId !== ''
                                                        ? $previewTasks->filter(static fn ($taskOption): bool => (int) $taskOption->project_id === (int) $itemProjectId)->values()
                                                        : $previewTasks;
                                                    if ($itemTaskId !== '' && ! $itemTasks->contains(static fn ($taskOption): bool => (string) $taskOption->id === $itemTaskId)) {
                                                        $selectedItemTask = $previewTasks->first(static fn ($taskOption): bool => (string) $taskOption->id === $itemTaskId);
                                                        if ($selectedItemTask !== null) {
                                                            $itemTasks = $itemTasks->push($selectedItemTask)->values();
                                                        }
                                                    }
                                                @endphp
                                                <div
                                                    wire:key="ai-daily-log-day-{{ $dayIndex }}-item-{{ $itemIndex }}"
                                                    class="rounded-xl border p-3 transition-colors {{ $itemSelected ? 'border-[var(--color-glass-border)] bg-white/55' : 'border-[var(--color-glass-border)]/60 bg-white/25 opacity-65' }}"
                                                >
                                                    <div class="flex items-start gap-2.5">
                                                        <input
                                                            type="checkbox"
                                                            wire:model.live="dailyLogDays.{{ $dayIndex }}.items.{{ $itemIndex }}.selected"
                                                            aria-label="Incluir bloque {{ $itemIndex + 1 }} en el guardado"
                                                            class="mt-1 h-4 w-4 shrink-0 rounded border-[var(--color-glass-border)] accent-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]"
                                                        />
                                                        <div class="min-w-0 flex-1 space-y-3">
                                                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                                                <div>
                                                                    <label for="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-project" class="{{ $previewLabelClass }}">Proyecto</label>
                                                                    <select
                                                                        id="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-project"
                                                                        wire:model.live="dailyLogDays.{{ $dayIndex }}.items.{{ $itemIndex }}.project_id"
                                                                        class="{{ $inputClass }} {{ $inputNormal }} py-2 text-xs"
                                                                    >
                                                                        <option value="">Sin proyecto</option>
                                                                        @foreach($projects as $project)
                                                                            <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                                <div>
                                                                    <label for="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-task" class="{{ $previewLabelClass }}">Tarea</label>
                                                                    <select
                                                                        id="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-task"
                                                                        wire:model.live="dailyLogDays.{{ $dayIndex }}.items.{{ $itemIndex }}.task_id"
                                                                        class="{{ $inputClass }} {{ $inputNormal }} py-2 text-xs"
                                                                    >
                                                                        <option value="">Sin tarea (actividad general o reunión)</option>
                                                                        @foreach($itemTasks as $taskOption)
                                                                            <option value="{{ $taskOption->id }}">[{{ $taskOption->code }}] {{ $taskOption->title }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                    @if(trim((string) ($item['task_hint'] ?? '')) !== '')
                                                                        <p class="mt-1 text-[10px] leading-snug text-amber-700">
                                                                            Tarea mencionada no encontrada en el catálogo: {{ $item['task_hint'] }}
                                                                        </p>
                                                                    @endif
                                                                </div>
                                                            </div>

                                                            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                                                <div>
                                                                    <label for="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-start" class="{{ $previewLabelClass }}">Inicio</label>
                                                                    <input
                                                                        id="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-start"
                                                                        type="time"
                                                                        wire:model.live="dailyLogDays.{{ $dayIndex }}.items.{{ $itemIndex }}.start_time"
                                                                        class="{{ $inputClass }} {{ $inputNormal }} py-2 text-xs"
                                                                    />
                                                                </div>
                                                                <div>
                                                                    <label for="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-end" class="{{ $previewLabelClass }}">Fin</label>
                                                                    <input
                                                                        id="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-end"
                                                                        type="time"
                                                                        wire:model.live="dailyLogDays.{{ $dayIndex }}.items.{{ $itemIndex }}.end_time"
                                                                        class="{{ $inputClass }} {{ $inputNormal }} py-2 text-xs"
                                                                    />
                                                                </div>
                                                                <div>
                                                                    <label for="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-minutes" class="{{ $previewLabelClass }}">Minutos</label>
                                                                    <input
                                                                        id="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-minutes"
                                                                        type="number"
                                                                        min="0"
                                                                        max="1440"
                                                                        step="1"
                                                                        inputmode="numeric"
                                                                        wire:model.live.debounce.250ms="dailyLogDays.{{ $dayIndex }}.items.{{ $itemIndex }}.minutes"
                                                                        class="{{ $inputClass }} {{ $inputNormal }} py-2 text-xs"
                                                                    />
                                                                </div>
                                                                <div class="flex items-end pb-2">
                                                                    <span class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                                                                        {{ number_format(round($itemMinutes / 60, 2), 2) }} h
                                                                    </span>
                                                                </div>
                                                            </div>

                                                            <div>
                                                                <label for="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-activity" class="{{ $previewLabelClass }}">Actividad</label>
                                                                <textarea
                                                                    id="ai-daily-day-{{ $dayIndex }}-item-{{ $itemIndex }}-activity"
                                                                    wire:model="dailyLogDays.{{ $dayIndex }}.items.{{ $itemIndex }}.activity"
                                                                    rows="2"
                                                                    placeholder="Describe la actividad realizada..."
                                                                    class="{{ $inputClass }} {{ $inputNormal }} py-2 text-xs"
                                                                ></textarea>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if($totalDailyLogTaskUpdateCount > 0)
                        <div class="rounded-2xl border border-[var(--color-glass-border)] bg-white/40 p-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-[var(--color-glass-text)]">
                                        Cambios de estado de tareas
                                    </p>
                                    <p class="mt-1 text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                                        Marca las tareas cuyo estado debe actualizarse al guardar. Solo se aplicarán los cambios seleccionados.
                                    </p>
                                </div>
                                <div class="flex shrink-0 flex-wrap gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="selectAllDailyLogTaskUpdates"
                                        class="rounded-lg border border-[var(--color-glass-border)] bg-white/70 px-2.5 py-1 text-[11px] font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white"
                                    >
                                        Seleccionar todas
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="selectAllDailyLogTaskUpdates(false)"
                                        class="rounded-lg border border-[var(--color-glass-border)] bg-white/70 px-2.5 py-1 text-[11px] font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white"
                                    >
                                        Ninguna
                                    </button>
                                </div>
                            </div>

                            @error('dailyLogTaskUpdates')
                                <p class="mt-2 rounded-xl border border-red-200 bg-red-50/80 px-3.5 py-2.5 text-xs text-red-700">{{ $message }}</p>
                            @enderror

                            <div class="mt-3 space-y-2">
                                @foreach($dailyLogTaskUpdates as $updateIndex => $update)
                                    @php
                                        $updateSelected = (bool) ($update['selected'] ?? false);
                                        $currentStatus = (string) ($update['current_status'] ?? '');
                                        $newStatus = (string) ($update['status'] ?? '');
                                    @endphp
                                    <div
                                        wire:key="ai-daily-log-task-update-{{ $updateIndex }}-{{ $update['task_id'] ?? $updateIndex }}"
                                        class="flex flex-col gap-2 rounded-xl border p-3 transition-colors sm:flex-row sm:items-center sm:justify-between {{ $updateSelected ? 'border-[var(--color-glass-primary)]/35 bg-[var(--color-glass-primary)]/[0.04]' : 'border-[var(--color-glass-border)] bg-white/30 opacity-70' }}"
                                    >
                                        <label class="flex min-w-0 cursor-pointer items-start gap-2.5">
                                            <input
                                                type="checkbox"
                                                wire:model.live="dailyLogTaskUpdates.{{ $updateIndex }}.selected"
                                                class="mt-0.5 h-4 w-4 shrink-0 rounded border-[var(--color-glass-border)] accent-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]"
                                            />
                                            <span class="min-w-0">
                                                <span class="block text-xs font-semibold text-[var(--color-glass-text)]">
                                                    {{ $update['task_code'] ?? '' }} · {{ $update['task_title'] ?? '' }}
                                                </span>
                                                @if(trim((string) ($update['note'] ?? '')) !== '')
                                                    <span class="mt-0.5 block text-[11px] leading-snug text-[var(--color-glass-text-muted)]">{{ $update['note'] }}</span>
                                                @endif
                                            </span>
                                        </label>
                                        <div class="flex shrink-0 flex-wrap items-center gap-2 pl-7 sm:pl-0">
                                            <x-glass-badge variant="neutral">{{ $taskStatusLabels[$currentStatus] ?? $currentStatus }}</x-glass-badge>
                                            <span class="text-xs text-[var(--color-glass-text-muted)]" aria-hidden="true">→</span>
                                            <label class="sr-only" for="ai-daily-task-status-{{ $updateIndex }}">Nuevo estado</label>
                                            <select
                                                id="ai-daily-task-status-{{ $updateIndex }}"
                                                wire:model="dailyLogTaskUpdates.{{ $updateIndex }}.status"
                                                class="{{ $inputClass }} {{ $inputNormal }} w-auto min-w-[8.5rem] py-1.5 text-xs"
                                            >
                                                @foreach($taskStatusLabels as $statusKey => $statusLabel)
                                                    <option value="{{ $statusKey }}">{{ $statusLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @else
            {{-- Ayuda --}}
            <div class="rounded-2xl border border-[var(--color-glass-primary)]/25 bg-[var(--color-glass-primary)]/[0.06] px-4 py-3">
                @if($isTasksModule)
                    <p class="text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                        Selecciona un proyecto y la IA leerá automáticamente su documento ERS para proponer una tarea por cada requisito funcional y no funcional, además de las tareas adicionales que describas. Podrás revisar y elegir cuáles crear antes de guardarlas.
                    </p>
                @elseif($isDailyLogsModule)
                    <p class="text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                        Escribe o pega un resumen narrativo de tus actividades, de un día o de toda la semana. La IA lo dividirá en días, asociará proyectos, tareas y horas, detectará actividades generales como reuniones y propondrá cambios de estado de las tareas. Podrás revisar y ajustar todo antes de guardar.
                    </p>
                @else
                    <p class="text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                        Describe lo que necesitas y la IA preparará una propuesta con los datos del módulo.
                        Podrás revisarla y ajustarla en el formulario antes de guardarla.
                    </p>
                @endif
                <p class="mt-1.5 text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                    <span class="font-semibold text-[var(--color-glass-primary)]">Ejemplo:</span> {{ $hint }}
                </p>
            </div>

            {{-- Proyecto y modelo --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @if($allowsProject)
                    <div>
                        <label for="ai-generator-project-{{ $module }}" class="mb-1.5 block text-xs font-semibold text-[var(--color-glass-text)]">
                            Proyecto asociado
                            @if($requiresProject)
                                <span class="text-[var(--color-glass-danger)]">*</span>
                            @else
                                <span class="font-normal text-[var(--color-glass-text-muted)]">(opcional)</span>
                            @endif
                        </label>
                        <select
                            id="ai-generator-project-{{ $module }}"
                            @if($isTasksModule)
                                wire:model.live="projectId"
                            @else
                                wire:model="projectId"
                            @endif
                            class="{{ $inputClass }} {{ $errors->has('projectId') ? $inputError : $inputNormal }}"
                        >
                            <option value="">{{ $requiresProject ? 'Selecciona un proyecto' : 'Sin proyecto específico' }}</option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                            @endforeach
                        </select>
                        @error('projectId')
                            <p class="mt-1 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div>
                    <label for="ai-generator-model-{{ $module }}" class="mb-1.5 block text-xs font-semibold text-[var(--color-glass-text)]">
                        Modelo IA
                    </label>
                    @if($models !== [] || true)
                        <div
                            x-data="{
                                open: false,
                                search: '',
                                models: @js($models),
                                filteredModels: @js($models),
                                selected: @js($model),
                                filterModels() {
                                    const query = this.search.trim().toLowerCase();
                                    this.filteredModels = query === ''
                                        ? this.models
                                        : this.models.filter(model => (model === 'openrouter/free' ? 'Free Models Router' : model).toLowerCase().includes(query));
                                },
                                selectModel(model) {
                                    this.selected = model;
                                    this.search = '';
                                    this.filteredModels = this.models;
                                    this.open = false;
                                    $wire.set('model', model, false);
                                },
                            }"
                            x-init="
                                $watch('search', () => filterModels());
                                $watch(() => $wire.models, (newModels) => {
                                    models = Array.isArray(newModels) ? newModels : [];
                                    filteredModels = models;
                                    if (models.length > 0 && selected === '') {
                                        selected = models[0];
                                    }
                                });
                                $watch(() => $wire.model, (newModel) => {
                                    if (typeof newModel === 'string' && newModel !== '') {
                                        selected = newModel;
                                    }
                                });
                            "
                            @keydown.escape="open = false"
                            @click.outside="open = false"
                            class="relative"
                        >
                            <!-- Trigger del select -->
                            <button
                                id="ai-generator-model-{{ $module }}"
                                type="button"
                                @click.stop="
                                    open = !open;
                                    if (open) {
                                        search = '';
                                        filteredModels = models;
                                        $nextTick(() => $refs.modelSearch && $refs.modelSearch.focus());
                                    }
                                "
                                :aria-expanded="open"
                                aria-haspopup="listbox"
                                class="{{ $inputClass }} {{ $errors->has('model') ? $inputError : $inputNormal }} cursor-pointer flex items-center justify-between transition-colors"
                                x-bind:class="{
                                    'border-[var(--color-glass-primary)]': open,
                                    'border-[var(--color-glass-border)]': !open,
                                }"
                            >
                                <span x-text="selected === '' ? 'Seleccionar modelo' : (selected === 'openrouter/free' ? 'Free Models Router' : selected)" class="truncate"></span>
                                <svg class="w-4 h-4 text-[var(--color-glass-text-muted)]" x-bind:class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <!-- Dropdown con buscador integrado -->
                            <div
                                x-show="open"
                                role="listbox"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 translate-y-1"
                                @click.stop
                                class="absolute z-50 w-full mt-1 rounded-lg border border-[var(--color-glass-border)] bg-white shadow-[var(--color-glass-shadow-hover)] max-h-64 overflow-hidden flex flex-col"
                            >
                                <!-- Buscador dentro del dropdown -->
                                <div class="p-2 border-b border-[var(--color-glass-border)]/50">
                                    <div class="relative">
                                        <svg class="w-4 h-4 absolute left-2.5 top-2.5 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                        </svg>
                                        <input
                                            x-ref="modelSearch"
                                            type="text"
                                            x-model="search"
                                            placeholder="Buscar modelo..."
                                            @keydown.enter.prevent="if (filteredModels.length > 0) selectModel(filteredModels[0])"
                                            class="w-full pl-9 pr-3 py-1.5 text-xs border-none focus:outline-none bg-transparent text-[var(--color-glass-text)] placeholder-[var(--color-glass-text-muted)]"
                                        />
                                    </div>
                                </div>

                                <!-- Opciones filtradas -->
                                <div class="overflow-y-auto max-h-52">
                                    <template x-for="m in filteredModels" :key="m">
                                        <div
                                            role="option"
                                            @click.stop="selectModel(m)"
                                            x-text="m === 'openrouter/free' ? 'Free Models Router' : m"
                                            class="px-3 py-2 text-xs cursor-pointer hover:bg-[var(--color-glass-primary)]/10 text-[var(--color-glass-text)] transition-colors"
                                            x-bind:class="{
                                                'bg-[var(--color-glass-primary)]/20 text-[var(--color-glass-primary)] font-medium': m === selected,
                                            }"
                                        ></div>
                                    </template>
                                    <template x-if="filteredModels.length === 0">
                                        <div class="px-3 py-2 text-xs text-[var(--color-glass-text-muted)] italic">No se encontraron modelos</div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    @else
                        <input
                            id="ai-generator-model-{{ $module }}"
                            type="text"
                            wire:model="model"
                            placeholder="Nombre del modelo"
                            class="{{ $inputClass }} {{ $errors->has('model') ? $inputError : $inputNormal }}"
                        />
                    @endif
                    @error('model')
                        <p class="mt-1 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if($modelsError)
                <div class="flex items-start justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50/80 px-3 py-2 text-xs leading-snug text-amber-800">
                    <span class="min-w-0 break-words">{{ $modelsError }}</span>
                    <button
                        type="button"
                        wire:click="refreshModels"
                        wire:loading.attr="disabled"
                        wire:target="refreshModels"
                        class="shrink-0 rounded-lg border border-amber-300 bg-white/70 px-2.5 py-1 text-[11px] font-semibold text-amber-800 hover:bg-white"
                    >
                        <span wire:loading.remove wire:target="refreshModels">Reintentar</span>
                        <span wire:loading wire:target="refreshModels">Cargando...</span>
                    </button>
                </div>
            @endif

            @if($isTasksModule)
                @if($selectedProject !== null)
                    @if($requirementSpecs->isEmpty())
                        <div class="rounded-2xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs leading-relaxed text-amber-800">
                            <p class="font-semibold">Sin documentos ERS disponibles para este proyecto</p>
                            <p class="mt-0.5">
                                La IA generará las tareas con el contexto del proyecto y tu solicitud. Si necesitas una tarea por requisito, crea primero el ERS del proyecto.
                            </p>
                        </div>
                    @else
                        <div class="space-y-3 rounded-2xl border border-[var(--color-glass-border)] bg-[var(--color-glass-surface)]/45 p-4">
                            <div>
                                <label for="ai-generator-requirement-spec-{{ $module }}" class="mb-1.5 block text-xs font-semibold text-[var(--color-glass-text)]">
                                    ERS del proyecto <span class="text-[var(--color-glass-danger)]">*</span>
                                </label>
                                <select
                                    id="ai-generator-requirement-spec-{{ $module }}"
                                    wire:model.live="requirementSpecId"
                                    class="{{ $inputClass }} {{ $errors->has('requirementSpecId') ? $inputError : $inputNormal }}"
                                >
                                    @foreach($requirementSpecs as $spec)
                                        <option value="{{ $spec->id }}">
                                            {{ $spec->code }} · {{ $spec->version }} · {{ $spec->functional_requirements_count }} RF / {{ $spec->non_functional_requirements_count }} RNF — {{ $spec->title }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('requirementSpecId')
                                    <p class="mt-1 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                                @enderror
                                <p class="mt-1.5 text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                                    La IA leerá automáticamente los requisitos funcionales y no funcionales de este documento para proponer una tarea por requisito.
                                </p>
                            </div>

                            @if($selectedRequirementSpec !== null)
                                @php
                                    $requirementGroupsPreview = [
                                        [
                                            'title' => 'Requisitos funcionales',
                                            'variant' => 'primary',
                                            'rows' => is_array($selectedRequirementSpec->functional_requirements) ? $selectedRequirementSpec->functional_requirements : [],
                                            'count' => (int) $selectedRequirementSpec->functional_requirements_count,
                                        ],
                                        [
                                            'title' => 'Requisitos no funcionales',
                                            'variant' => 'info',
                                            'rows' => is_array($selectedRequirementSpec->non_functional_requirements) ? $selectedRequirementSpec->non_functional_requirements : [],
                                            'count' => (int) $selectedRequirementSpec->non_functional_requirements_count,
                                        ],
                                    ];
                                @endphp
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @foreach($requirementGroupsPreview as $group)
                                        <div class="min-w-0 rounded-xl border border-[var(--color-glass-border)]/70 bg-white/55 p-3">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="text-[11px] font-semibold uppercase tracking-wide text-[var(--color-glass-text-muted)]">{{ $group['title'] }}</p>
                                                <x-glass-badge :variant="$group['variant']">{{ $group['count'] }}</x-glass-badge>
                                            </div>
                                            @if($group['rows'] === [])
                                                <p class="mt-1.5 text-[11px] italic text-[var(--color-glass-text-muted)]">Sin requisitos registrados en el ERS.</p>
                                            @else
                                                <ul class="mt-1.5 max-h-32 space-y-1 overflow-y-auto pr-1 text-[11px] leading-snug text-[var(--color-glass-text-muted)]">
                                                    @foreach($group['rows'] as $requirementRow)
                                                        @if(is_array($requirementRow))
                                                            <li class="flex min-w-0 gap-1.5">
                                                                <span class="shrink-0 font-semibold text-[var(--color-glass-primary)]">{{ $requirementRow['code'] ?? '—' }}</span>
                                                                <span class="min-w-0 truncate" title="{{ $requirementRow['name'] ?? '' }}">{{ $requirementRow['name'] ?? 'Sin nombre' }}</span>
                                                            </li>
                                                        @endif
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                @else
                    <div class="rounded-2xl border border-dashed border-[var(--color-glass-border)] bg-[var(--color-glass-surface)]/35 px-4 py-3 text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                        Selecciona un proyecto para cargar automáticamente su documento ERS y los requisitos funcionales y no funcionales que la IA leerá.
                    </div>
                @endif
            @endif

            {{-- Prompt --}}
            <div>
                @if($isTasksModule)
                    <label for="ai-generator-prompt-{{ $module }}" class="mb-1.5 block text-xs font-semibold text-[var(--color-glass-text)]">
                        Instrucciones adicionales
                        @if($promptOptional)
                            <span class="font-normal text-[var(--color-glass-text-muted)]">(opcional: la IA ya leerá el ERS seleccionado)</span>
                        @else
                            <span class="text-[var(--color-glass-danger)]">*</span>
                        @endif
                    </label>
                    <textarea
                        id="ai-generator-prompt-{{ $module }}"
                        wire:model="prompt"
                        rows="4"
                        placeholder="{{ $promptOptional ? 'Ej.: Agrega tareas de pruebas, despliegue y capacitación con fecha límite el 20 de diciembre de 2026.' : 'Ej.: Genera las tareas necesarias para iniciar el proyecto: análisis, configuración, desarrollo y pruebas.' }}"
                        class="{{ $inputClass }} {{ $errors->has('prompt') ? $inputError : $inputNormal }} resize-y"
                    ></textarea>
                @else
                    <label for="ai-generator-prompt-{{ $module }}" class="mb-1.5 block text-xs font-semibold text-[var(--color-glass-text)]">
                        @if($isDailyLogsModule)
                            Resumen narrativo de actividades
                            <span class="font-normal text-[var(--color-glass-text-muted)]">(uno o varios días)</span>
                        @else
                            Indica qué deseas generar
                        @endif
                        <span class="text-[var(--color-glass-danger)]">*</span>
                    </label>
                    <textarea
                        id="ai-generator-prompt-{{ $module }}"
                        wire:model="prompt"
                        rows="5"
                        placeholder="{{ $hint }}"
                        class="{{ $inputClass }} {{ $errors->has('prompt') ? $inputError : $inputNormal }} resize-y"
                    ></textarea>
                @endif
                @error('prompt')
                    <p class="mt-1 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Archivos de contexto --}}
            <div>
                <label for="ai-generator-files-{{ $module }}" class="mb-1.5 block text-xs font-semibold text-[var(--color-glass-text)]">
                    Archivos de contexto <span class="font-normal text-[var(--color-glass-text-muted)]">(opcional)</span>
                </label>
                <label
                    for="ai-generator-files-{{ $module }}"
                    class="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-2xl border border-dashed border-[var(--color-glass-border)] bg-[var(--color-glass-surface)]/40 px-4 py-5 text-center transition-colors hover:bg-[var(--color-glass-surface)]/70"
                >
                    <svg class="h-6 w-6 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    <span class="text-xs font-medium text-[var(--color-glass-text)]">Haz clic para adjuntar archivos</span>
                    <span class="text-[11px] text-[var(--color-glass-text-muted)]">
                        PDF, MD, TXT o JSON · máx. {{ (int) config('ai.uploads.max_files', 5) }} archivos
                    </span>
                    <span wire:loading wire:target="contextFiles" class="text-[11px] font-medium text-[var(--color-glass-primary)]">
                        Validando archivos...
                    </span>
                </label>
                <input
                    id="ai-generator-files-{{ $module }}"
                    key="ai-generator-files-{{ $module }}-{{ $contextInputKey }}"
                    type="file"
                    wire:model="contextFiles"
                    multiple
                    accept=".pdf,.md,.txt,.json,application/pdf,text/plain,text/markdown,application/json"
                    class="sr-only"
                />

                @if($contextFiles !== [])
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @foreach($contextFiles as $fileIndex => $file)
                            <span
                                wire:key="ai-generator-file-{{ $module }}-{{ $fileIndex }}"
                                class="inline-flex max-w-full items-center gap-1.5 rounded-full border border-[var(--color-glass-border)] bg-white/75 py-1 pl-3 pr-1.5 text-[11px] text-[var(--color-glass-text)]"
                            >
                                <span class="max-w-[220px] truncate">{{ method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : 'Archivo' }}</span>
                                <button
                                    type="button"
                                    wire:click="removeContextFile({{ $fileIndex }})"
                                    class="rounded-full p-0.5 text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.08)]"
                                    title="Quitar archivo"
                                    aria-label="Quitar archivo"
                                >
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </span>
                        @endforeach
                    </div>
                @endif

                @error('contextFiles')
                    <p class="mt-1.5 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                @enderror
                @error('contextFiles.*')
                    <p class="mt-1.5 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                @enderror
            </div>
            @endif

            @if($errorMessage && ! ($isDailyLogsModule && $hasDailyLogPreview))
                <div class="rounded-xl border border-red-200 bg-red-50/80 px-3.5 py-2.5 text-xs leading-relaxed text-red-700">
                    {{ $errorMessage }}
                </div>
            @endif
        </div>

        <x-slot name="footer">
            @if($isTasksModule && $hasTaskPreview)
                <span class="mr-auto self-center text-xs text-[var(--color-glass-text-muted)]">
                    {{ $selectedTaskCount }} de {{ $totalTaskCount }} {{ $selectedTaskCount === 1 ? 'seleccionada' : 'seleccionadas' }}
                </span>
                <x-glass-button
                    variant="ghost"
                    type="button"
                    wire:click="backToTaskForm"
                    wire:loading.attr="disabled"
                    wire:target="backToTaskForm"
                >
                    Volver
                </x-glass-button>
                <x-glass-button
                    variant="primary"
                    type="button"
                    wire:click="createGeneratedTasks"
                    wire:loading.attr="disabled"
                    wire:target="createGeneratedTasks"
                    class="gap-2"
                >
                    <svg wire:loading.remove wire:target="createGeneratedTasks" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <svg wire:loading wire:target="createGeneratedTasks" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="createGeneratedTasks">Crear tareas seleccionadas ({{ $selectedTaskCount }})</span>
                    <span wire:loading wire:target="createGeneratedTasks">Creando tareas...</span>
                </x-glass-button>
            @elseif($isDailyLogsModule && $hasDailyLogPreview)
                <span class="mr-auto self-center text-xs text-[var(--color-glass-text-muted)]">
                    {{ $selectedDailyLogDayCount }} de {{ $totalDailyLogDayCount }} {{ $selectedDailyLogDayCount === 1 ? 'día seleccionado' : 'días seleccionados' }}
                    @if($totalDailyLogTaskUpdateCount > 0)
                        · {{ $selectedDailyLogTaskUpdateCount }} de {{ $totalDailyLogTaskUpdateCount }} {{ $selectedDailyLogTaskUpdateCount === 1 ? 'cambio de estado' : 'cambios de estado' }}
                    @endif
                </span>
                <x-glass-button
                    variant="ghost"
                    type="button"
                    wire:click="backToDailyLogForm"
                    wire:loading.attr="disabled"
                    wire:target="backToDailyLogForm"
                >
                    Volver
                </x-glass-button>
                <x-glass-button
                    variant="primary"
                    type="button"
                    wire:click="createGeneratedDailyLogs"
                    wire:loading.attr="disabled"
                    wire:target="createGeneratedDailyLogs"
                    class="gap-2"
                >
                    <svg wire:loading.remove wire:target="createGeneratedDailyLogs" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <svg wire:loading wire:target="createGeneratedDailyLogs" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="createGeneratedDailyLogs">Guardar seguimiento ({{ $selectedDailyLogDayCount }})</span>
                    <span wire:loading wire:target="createGeneratedDailyLogs">Guardando...</span>
                </x-glass-button>
            @else
                <x-glass-button variant="ghost" type="button" wire:click="close" wire:loading.attr="disabled" wire:target="generate">
                    Cancelar
                </x-glass-button>
                <x-glass-button
                    variant="primary"
                    type="button"
                    wire:click="generate"
                    wire:loading.attr="disabled"
                    wire:target="generate"
                    class="gap-2"
                >
                    <svg wire:loading.remove wire:target="generate" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                    </svg>
                    <svg wire:loading wire:target="generate" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="generate">Generar propuesta</span>
                    <span wire:loading wire:target="generate">Generando con IA...</span>
                </x-glass-button>
            @endif
        </x-slot>
    </x-glass-modal>
</div>
