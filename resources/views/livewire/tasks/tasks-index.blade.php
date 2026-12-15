@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-2.5 text-sm text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors placeholder-[var(--color-glass-text-muted)]';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
    $smallLabelClass = 'mb-1 block text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]';
    $labelClass = 'mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]';
    $statusOptions = \App\Models\Task::statuses();
    $priorityOptions = \App\Models\Task::priorities();

    $kpis = [
        [
            'label' => 'Total tareas',
            'value' => (string) $stats['total'],
            'hint' => 'Registradas en el sistema',
            'color' => '#2563eb',
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        ],
        [
            'label' => 'Abiertas / En progreso',
            'value' => (string) $stats['open'],
            'hint' => $stats['in_progress'].' en progreso',
            'color' => '#d97706',
            'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'label' => 'Completadas',
            'value' => (string) $stats['completed'],
            'hint' => 'Finalizadas correctamente',
            'color' => '#059669',
            'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'label' => 'Avance general',
            'value' => number_format($stats['progress'], 0).' %',
            'hint' => 'Tareas completadas del total',
            'color' => '#7c3aed',
            'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 002 2z',
        ],
    ];

    $kpiCellBorders = [
        'border-b border-r xl:border-b-0',
        'border-b xl:border-b-0 xl:border-r',
        'border-r',
        '',
    ];
@endphp

<div class="mx-auto max-w-7xl space-y-5">

    {{-- Encabezado --}}
    <div class="relative overflow-hidden rounded-[1.6rem] border border-[var(--color-glass-border)] glass-strong p-6 shadow-[var(--color-glass-shadow-hover)] md:p-7">
        <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-[var(--color-glass-primary)]/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-[var(--color-glass-primary)]">
                    <span class="flex h-5 w-5 items-center justify-center rounded-md bg-[var(--color-glass-primary)]/10">
                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </span>
                    Gestión de tareas
                </div>
                <h1 class="mt-2 text-2xl font-bold leading-tight tracking-tight text-[var(--color-glass-text)] md:text-[28px]">
                    Tareas
                </h1>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-[var(--color-glass-text-muted)]">
                    Administra las tareas de los proyectos, su prioridad y avance. Las propuestas de mejora convertidas también se centralizan aquí.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2 self-start sm:self-auto">
                <a
                    href="{{ $exportUrl }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-[var(--color-glass-border)] bg-white/55 px-4 py-2 text-sm font-medium text-[var(--color-glass-text)] transition-all duration-200 hover:bg-white/85 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Exportar CSV
                </a>

                <x-glass-button variant="primary" wire:click="openCreateModal" class="gap-2">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nueva Tarea
                </x-glass-button>
            </div>
        </div>
    </div>

    {{-- KPIs --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        <div class="grid grid-cols-2 xl:grid-cols-4">
            @foreach($kpis as $index => $kpi)
                <div class="flex items-center gap-3 border-[var(--color-glass-border)]/50 px-4 py-3.5 md:px-5 {{ $kpiCellBorders[$index] ?? '' }}">
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border"
                        style="background-color: {{ $kpi['color'] }}1a; border-color: {{ $kpi['color'] }}33; color: {{ $kpi['color'] }};"
                        aria-hidden="true"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $kpi['icon'] }}" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xl font-bold leading-tight tracking-tight text-[var(--color-glass-text)] md:text-2xl">{{ $kpi['value'] }}</p>
                        <p class="mt-0.5 truncate text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)] md:text-[11px]">{{ $kpi['label'] }}</p>
                        <p class="mt-0.5 hidden truncate text-[10px] text-[var(--color-glass-text-muted)] lg:block">{{ $kpi['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </x-glass-card>

    {{-- Filtros --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        <div class="flex flex-col gap-4 p-4 md:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[var(--color-glass-border)] bg-white/55 text-[var(--color-glass-primary)]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-[var(--color-glass-text)]">Filtros de búsqueda</p>
                        <p class="text-xs text-[var(--color-glass-text-muted)]">Encuentra tareas por código, título, descripción, proyecto, estado o prioridad.</p>
                    </div>
                </div>

                @if($hasActiveFilters)
                    <button
                        type="button"
                        wire:click="clearFilters"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text-muted)] transition-colors hover:bg-white/80 hover:text-[var(--color-glass-text)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Limpiar filtros
                    </button>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-12 xl:items-end">
                <div class="xl:col-span-4">
                    <label for="task-search" class="{{ $smallLabelClass }}">Buscar</label>
                    <div class="relative">
                        <svg
                            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-glass-text-muted)]"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                        </svg>
                        <input
                            id="task-search"
                            type="search"
                            wire:model.live.debounce.350ms="search"
                            placeholder="Código, título o descripción..."
                            autocomplete="off"
                            class="{{ $inputClass }} {{ $inputNormal }} py-2 pl-9 pr-9"
                        >
                        @if($search !== '')
                            <button
                                type="button"
                                wire:click="$set('search', '')"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-lg p-1 text-[var(--color-glass-text-muted)] transition-colors hover:bg-black/5"
                                aria-label="Limpiar búsqueda"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        @endif
                    </div>
                </div>

                <div class="xl:col-span-3">
                    <label for="task-project-filter" class="{{ $smallLabelClass }}">Proyecto</label>
                    <select
                        id="task-project-filter"
                        wire:model.live="projectFilter"
                        class="{{ $inputClass }} {{ $inputNormal }} py-2"
                    >
                        <option value="all">Todos los proyectos</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="xl:col-span-3">
                    <label for="task-status-filter" class="{{ $smallLabelClass }}">Estado</label>
                    <select
                        id="task-status-filter"
                        wire:model.live="statusFilter"
                        class="{{ $inputClass }} {{ $inputNormal }} py-2"
                    >
                        <option value="all">Todos los estados</option>
                        @foreach($statusOptions as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="xl:col-span-2">
                    <label for="task-priority-filter" class="{{ $smallLabelClass }}">Prioridad</label>
                    <select
                        id="task-priority-filter"
                        wire:model.live="priorityFilter"
                        class="{{ $inputClass }} {{ $inputNormal }} py-2"
                    >
                        <option value="all">Todas</option>
                        @foreach($priorityOptions as $priorityValue => $priorityLabel)
                            <option value="{{ $priorityValue }}">{{ $priorityLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </x-glass-card>

    {{-- Listado de tareas --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/50 px-5 py-4 md:px-6">
            <div>
                <h2 class="text-sm font-semibold text-[var(--color-glass-text)]">Tareas registradas</h2>
                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                    @if($hasActiveFilters)
                        Mostrando {{ $tasks->total() }} resultado(s) con los filtros aplicados.
                    @else
                        {{ $tasks->total() }} tarea(s) registradas en el sistema.
                    @endif
                </p>
            </div>
            @if($tasks->count() > 0)
                <span class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                    Página {{ $tasks->currentPage() }} de {{ $tasks->lastPage() }}
                </span>
            @endif
        </div>

        @if($tasks->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-[var(--color-glass-border)] glass-strong" aria-hidden="true">
                    <svg class="h-7 w-7 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-[var(--color-glass-text)]">No hay tareas para mostrar</h3>
                <p class="mt-1 max-w-sm text-sm text-[var(--color-glass-text-muted)]">
                    @if($hasActiveFilters)
                        No se encontraron tareas que coincidan con los filtros aplicados.
                    @else
                        Aún no hay tareas registradas. Crea la primera para organizar el trabajo del proyecto.
                    @endif
                </p>
                <div class="mt-5">
                    @if($hasActiveFilters)
                        <x-glass-button variant="outline" wire:click="clearFilters">Limpiar filtros</x-glass-button>
                    @else
                        <x-glass-button variant="primary" wire:click="openCreateModal" class="gap-2">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nueva Tarea
                        </x-glass-button>
                    @endif
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-glass-border)]/60">
                    <thead class="bg-white/30">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Código</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Proyecto</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Tarea</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Prioridad</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Estado</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Finalizada</th>
                            <th scope="col" class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-glass-border)]/40">
                        @foreach($tasks as $task)
                            <tr wire:key="task-{{ $task->id }}" class="transition-colors hover:bg-white/40">
                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <span class="inline-flex items-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 px-2.5 py-1 font-mono text-[11px] font-bold tracking-wide text-[var(--color-glass-text)]">
                                        {{ $task->code }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 align-top">
                                    @if($task->project)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                            style="background-color: {{ $task->project->accent_color }}1a; color: {{ $task->project->accent_color }}; border: 1px solid {{ $task->project->accent_color }}40;"
                                        >
                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $task->project->accent_color }};"></span>
                                            {{ $task->project->code }} · {{ $task->project->name }}
                                        </span>
                                    @else
                                        <x-glass-badge variant="neutral">Sin proyecto</x-glass-badge>
                                    @endif
                                </td>

                                <td class="min-w-[260px] max-w-md px-5 py-4 align-top">
                                    <p class="text-sm font-semibold leading-snug text-[var(--color-glass-text)]">{{ $task->title }}</p>
                                    <p class="mt-1 text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                                        {{ filled($task->description) ? \Illuminate\Support\Str::limit((string) $task->description, 110) : 'Sin descripción registrada.' }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <x-glass-badge :variant="$task->priority_variant">{{ $task->priority_label }}</x-glass-badge>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <div class="relative inline-flex items-center">
                                        <select
                                            x-on:change="$wire.updateStatus({{ $task->id }}, $event.target.value)"
                                            wire:loading.attr="disabled"
                                            wire:target="updateStatus"
                                            title="Cambiar estado"
                                            aria-label="Cambiar estado de la tarea {{ $task->code }}"
                                            class="cursor-pointer appearance-none rounded-full border py-1 pl-2.5 pr-7 text-[11px] font-semibold transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] disabled:cursor-wait disabled:opacity-60"
                                            style="background-color: {{ $task->status_color }}1a; border-color: {{ $task->status_color }}40; color: {{ $task->status_color }};"
                                        >
                                            @foreach($statusOptions as $statusValue => $statusLabel)
                                                <option value="{{ $statusValue }}" @selected($task->status === $statusValue)>{{ $statusLabel }}</option>
                                            @endforeach
                                        </select>
                                        <svg
                                            class="pointer-events-none absolute right-2 h-3 w-3"
                                            style="color: {{ $task->status_color }};"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                            aria-hidden="true"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top text-xs text-[var(--color-glass-text-muted)]">
                                    {{ $task->completed_at?->format('d/m/Y H:i') ?? '—' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $task->id }})"
                                            title="Ver detalle"
                                            aria-label="Ver detalle de la tarea {{ $task->code }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-primary)]/40 hover:bg-[#dbeafe] hover:text-[var(--color-glass-primary)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="openEditModal({{ $task->id }})"
                                            title="Editar"
                                            aria-label="Editar tarea {{ $task->code }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-warning)]/40 hover:bg-[#fef3c7] hover:text-[var(--color-glass-warning)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-warning)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="confirmDeleteTask({{ $task->id }})"
                                            title="Eliminar"
                                            aria-label="Eliminar tarea {{ $task->code }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:bg-[#fee2e2] hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($tasks->hasPages())
                <div class="border-t border-[var(--color-glass-border)]/50 px-5 py-4">
                    {{ $tasks->links() }}
                </div>
            @endif
        @endif
    </x-glass-card>

    {{-- Modal Ver Detalle de Tarea --}}
    <div x-data="{ open: $wire.entangle('showDetailModal').live }">
        <x-glass-modal title="Detalle de la tarea" width="max-w-3xl">
            @if($viewingTask)
                @php
                    $detailStatusColor = $viewingTask->status_color;
                    $detailPriorityColor = $viewingTask->priority_color;
                @endphp

                <div class="space-y-5">
                    <div class="flex flex-col gap-4 rounded-2xl border border-[var(--color-glass-border)] bg-white/40 p-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                @if($viewingTask->project)
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                        style="background-color: {{ $viewingTask->project->accent_color }}1a; color: {{ $viewingTask->project->accent_color }}; border: 1px solid {{ $viewingTask->project->accent_color }}40;"
                                    >
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $viewingTask->project->accent_color }};"></span>
                                        {{ $viewingTask->project->code }} · {{ $viewingTask->project->name }}
                                    </span>
                                @else
                                    <x-glass-badge variant="neutral">Sin proyecto</x-glass-badge>
                                @endif

                                <span class="inline-flex items-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 px-2.5 py-1 font-mono text-[11px] font-bold tracking-wide text-[var(--color-glass-text)]">
                                    {{ $viewingTask->code }}
                                </span>

                                <x-glass-badge :variant="$viewingTask->priority_variant">
                                    Prioridad {{ $viewingTask->priority_label }}
                                </x-glass-badge>
                            </div>

                            <h4 class="text-lg font-bold leading-snug tracking-tight text-[var(--color-glass-text)]">{{ $viewingTask->title }}</h4>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-[var(--color-glass-text-muted)]">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    Creada: {{ $viewingTask->created_at?->format('d/m/Y H:i') ?? '—' }}
                                </span>
                                @if($viewingTask->completed_at)
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        Finalizada: {{ $viewingTask->completed_at->format('d/m/Y H:i') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="shrink-0 rounded-xl border p-3 sm:w-[200px]" style="background-color: {{ $detailStatusColor }}0d; border-color: {{ $detailStatusColor }}33;">
                            <p class="flex items-center gap-2 text-xs font-bold" style="color: {{ $detailStatusColor }};">
                                <span class="h-2 w-2 rounded-full" style="background-color: {{ $detailStatusColor }};"></span>
                                {{ $viewingTask->status_label }}
                            </p>
                            <p class="mt-1 text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                                @if($viewingTask->status === \App\Models\Task::STATUS_COMPLETED)
                                    Tarea finalizada correctamente.
                                @elseif($viewingTask->status === \App\Models\Task::STATUS_IN_PROGRESS)
                                    Tarea en desarrollo por el equipo.
                                @else
                                    Tarea abierta pendiente de inicio.
                                @endif
                            </p>
                            <p class="mt-2 text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">
                                Prioridad: <span style="color: {{ $detailPriorityColor }};">{{ $viewingTask->priority_label }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Descripción de la tarea</p>
                        <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-[var(--color-glass-text)]">
                            {{ filled($viewingTask->description) ? $viewingTask->description : 'Sin descripción registrada.' }}
                        </p>
                    </div>
                </div>
            @else
                <p class="text-sm text-[var(--color-glass-text-muted)]">No se encontró la información de la tarea.</p>
            @endif

            <x-slot name="footer">
                <x-glass-button variant="ghost" type="button" @click="open = false">Cerrar</x-glass-button>
                @if($viewingTask)
                    <x-glass-button
                        variant="primary"
                        type="button"
                        wire:click="openEditModal({{ $viewingTask->id }})"
                        class="gap-2"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Editar tarea
                    </x-glass-button>
                @endif
            </x-slot>
        </x-glass-modal>
    </div>

    {{-- Modal Crear / Editar Tarea --}}
    <div x-data="{ open: $wire.entangle('showFormModal').live }">
        <x-glass-modal :title="$editingTaskId ? 'Editar tarea' : 'Nueva tarea'" width="max-w-3xl">
            <form id="task-form" wire:submit="save" class="space-y-5" novalidate>
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label for="task-project" class="{{ $labelClass }}">
                            Proyecto <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="task-project"
                            wire:model="projectId"
                            required
                            class="{{ $inputClass }} {{ $errors->has('projectId') ? $inputError : $inputNormal }}"
                            @error('projectId') aria-invalid="true" @enderror
                        >
                            <option value="">Selecciona un proyecto...</option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                            @endforeach
                        </select>
                        @error('projectId')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="task-title" class="{{ $labelClass }}">
                            Título de la tarea <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="task-title"
                            type="text"
                            wire:model="title"
                            maxlength="180"
                            required
                            placeholder="Ej. Revisar la portada del sitio web"
                            autocomplete="off"
                            class="{{ $inputClass }} {{ $errors->has('title') ? $inputError : $inputNormal }}"
                            @error('title') aria-invalid="true" @enderror
                        >
                        @error('title')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label for="task-priority" class="{{ $labelClass }}">
                            Prioridad <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="task-priority"
                            wire:model="priority"
                            required
                            class="{{ $inputClass }} {{ $errors->has('priority') ? $inputError : $inputNormal }}"
                            @error('priority') aria-invalid="true" @enderror
                        >
                            @foreach($priorityOptions as $priorityValue => $priorityLabel)
                                <option value="{{ $priorityValue }}">{{ $priorityLabel }}</option>
                            @endforeach
                        </select>
                        @error('priority')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="task-status" class="{{ $labelClass }}">
                            Estado <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="task-status"
                            wire:model="status"
                            required
                            class="{{ $inputClass }} {{ $errors->has('status') ? $inputError : $inputNormal }}"
                            @error('status') aria-invalid="true" @enderror
                        >
                            @foreach($statusOptions as $statusValue => $statusLabel)
                                <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="task-description" class="{{ $smallLabelClass }}">Descripción</label>
                    <textarea
                        id="task-description"
                        wire:model="description"
                        rows="4"
                        maxlength="10000"
                        placeholder="Detalla el alcance, entregables o criterios de aceptación de la tarea..."
                        class="{{ $inputClass }} {{ $errors->has('description') ? $inputError : $inputNormal }} resize-y"
                        @error('description') aria-invalid="true" @enderror
                    ></textarea>
                    @error('description')
                        <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <p class="flex items-start gap-1.5 rounded-lg border border-[var(--color-glass-border)]/70 bg-white/35 px-3 py-2 text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                    <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[var(--color-glass-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Al cambiar el estado a <strong>Completada</strong> se registra automáticamente la fecha de finalización. El código de la tarea se genera de forma automática al crearla.
                </p>
            </form>

            <x-slot name="footer">
                <x-glass-button
                    variant="ghost"
                    type="button"
                    @click="open = false"
                    wire:loading.attr="disabled"
                    wire:target="save"
                >
                    Cancelar
                </x-glass-button>
                <x-glass-button
                    variant="primary"
                    type="submit"
                    form="task-form"
                    wire:loading.attr="disabled"
                    wire:target="save"
                    class="gap-2"
                >
                    <svg wire:loading.remove wire:target="save" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg wire:loading wire:target="save" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="save">{{ $editingTaskId ? 'Guardar cambios' : 'Crear tarea' }}</span>
                    <span wire:loading wire:target="save">Guardando...</span>
                </x-glass-button>
            </x-slot>
        </x-glass-modal>
    </div>
</div>
