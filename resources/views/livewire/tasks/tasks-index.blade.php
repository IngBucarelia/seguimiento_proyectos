@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-2.5 text-sm text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors placeholder-[var(--color-glass-text-muted)]';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
    $labelClass = 'mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]';
    $statusOptions = \App\Models\Task::statuses();
    $priorityOptions = \App\Models\Task::priorities();

    $kpis = [
        [
            'label' => 'Total tareas',
            'value' => (string) $stats['total'],
            'hint' => 'Registradas',
            'color' => '#2563eb',
        ],
        [
            'label' => 'Pendientes',
            'value' => (string) $stats['pending'],
            'hint' => 'Sin iniciar',
            'color' => '#64748b',
        ],
        [
            'label' => 'En progreso',
            'value' => (string) $stats['in_progress'],
            'hint' => 'Activas',
            'color' => '#d97706',
        ],
        [
            'label' => 'En revisión',
            'value' => (string) $stats['review'],
            'hint' => 'Pendientes revisión',
            'color' => '#2563eb',
        ],
        [
            'label' => 'Completadas',
            'value' => (string) $stats['done'],
            'hint' => 'Finalizadas',
            'color' => '#059669',
        ],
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
                    Módulo de gestión
                </div>
                <h1 class="mt-2 text-2xl font-bold leading-tight tracking-tight text-[var(--color-glass-text)] md:text-[28px]">
                    Tareas
                </h1>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-[var(--color-glass-text-muted)]">
                    Gestiona las tareas de cada proyecto con prioridades, estados y fechas límite.
                </p>
            </div>

            <x-glass-button variant="primary" wire:click="openCreateModal" class="shrink-0 gap-2 self-start sm:self-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Nueva Tarea
            </x-glass-button>
            <x-glass-button variant="success" wire:click="$dispatch('open-ai-generator', { module: 'tasks' })" class="shrink-0 gap-2 self-start sm:self-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4M5 7v4l4 4m0-4V4m4 4v12m-4-4h12" />
                </svg>
                ✨ Generar con IA
            </x-glass-button>
            <livewire:ai.module-ai-generator-modal module="tasks" />
        </div>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-5">
        @foreach($kpis as $kpi)
            <x-glass-card class="group relative overflow-hidden">
                <div
                    class="pointer-events-none absolute -right-5 -top-5 h-20 w-20 rounded-full opacity-[0.08] blur-xl transition-transform duration-300 group-hover:scale-125"
                    style="background-color: {{ $kpi['color'] }}"
                    aria-hidden="true"
                ></div>
                <div class="relative">
                    <div class="mb-4 h-1 w-9 rounded-full" style="background-color: {{ $kpi['color'] }}" aria-hidden="true"></div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-glass-600 dark:text-glass-400">
                        {{ $kpi['label'] }}
                    </p>
                    <div class="mt-1 text-3xl font-bold tracking-tight text-glass-800 dark:text-glass-100">
                        {{ $kpi['value'] }}
                    </div>
                    <p class="mt-1 text-xs text-glass-600 dark:text-glass-400">
                        {{ $kpi['hint'] }}
                    </p>
                </div>
            </x-glass-card>
        @endforeach
    </div>

    {{-- Filtros --}}
    <x-glass-card>
        <div class="flex flex-col gap-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                {{-- Buscador --}}
                <div class="md:col-span-1">
                    <label for="search-tasks" class="{{ $labelClass }}">Buscar</label>
                    <input
                        id="search-tasks"
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Código o título..."
                        class="{{ $inputClass }} {{ $inputNormal }}"
                    >
                </div>

                {{-- Filtro por Proyecto --}}
                <div>
                    <label for="filter-project" class="{{ $labelClass }}">Proyecto</label>
                    <select
                        id="filter-project"
                        wire:model.live="projectFilter"
                        class="{{ $inputClass }} {{ $inputNormal }}"
                    >
                        <option value="all">Todos los proyectos</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}">[{{ $project->code }}] {{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Filtro por Estado --}}
                <div>
                    <label for="filter-status" class="{{ $labelClass }}">Estado</label>
                    <select
                        id="filter-status"
                        wire:model.live="statusFilter"
                        class="{{ $inputClass }} {{ $inputNormal }}"
                    >
                        <option value="all">Todos los estados</option>
                        @foreach($statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Filtro por Prioridad --}}
                <div>
                    <label for="filter-priority" class="{{ $labelClass }}">Prioridad</label>
                    <select
                        id="filter-priority"
                        wire:model.live="priorityFilter"
                        class="{{ $inputClass }} {{ $inputNormal }}"
                    >
                        <option value="all">Todas las prioridades</option>
                        @foreach($priorityOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if($hasActiveFilters)
                <div class="flex items-center justify-between pt-2 border-t border-glass-200 dark:border-glass-700">
                    <p class="text-sm text-glass-600 dark:text-glass-400">
                        Filtros activos
                    </p>
                    <x-glass-button variant="outline" size="sm" wire:click="clearFilters">
                        Limpiar filtros
                    </x-glass-button>
                </div>
            @endif
        </div>
    </x-glass-card>

    {{-- Grid de Tareas (Diseño tipo Cards) --}}
    <div class="grid grid-cols-1 items-stretch gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse($tasks as $task)
            <article
                wire:key="task-card-{{ $task->id }}"
                class="group relative flex min-w-0 flex-col overflow-hidden rounded-3xl border border-slate-200/70 bg-white/80 p-5 shadow-[0_8px_24px_rgba(15,23,42,0.06)] backdrop-blur-xl transition duration-300 hover:-translate-y-0.5 hover:border-slate-300/80 hover:shadow-[0_16px_40px_rgba(15,23,42,0.11)] dark:border-slate-700/60 dark:bg-slate-900/70"
            >
                <div
                    class="absolute inset-y-5 left-0 w-1 rounded-r-full"
                    style="background-color: {{ $task->project?->color ?? '#2563eb' }}"
                    aria-hidden="true"
                ></div>

                {{-- Header con código, prioridad y acciones --}}
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="inline-flex shrink-0 rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-[11px] font-bold tracking-[0.08em] text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            {{ $task->code }}
                        </span>
                        <x-glass-badge :variant="$task->priority_variant" class="shrink-0 px-2.5 text-[11px]">
                            {{ $task->priority_label }}
                        </x-glass-badge>
                    </div>

                    <div class="flex shrink-0 items-center gap-0.5">
                        <button
                            type="button"
                            wire:click="openDetailModal({{ $task->id }})"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-transparent text-slate-400 transition-all hover:border-blue-100 hover:bg-blue-50 hover:text-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 dark:hover:border-blue-900/60 dark:hover:bg-blue-950/40 dark:hover:text-blue-300"
                            title="Ver detalle"
                            aria-label="Ver detalle de {{ $task->title }}"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            wire:click="openEditModal({{ $task->id }})"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-transparent text-slate-400 transition-all hover:border-amber-100 hover:bg-amber-50 hover:text-amber-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 dark:hover:border-amber-900/60 dark:hover:bg-amber-950/40 dark:hover:text-amber-300"
                            title="Editar"
                            aria-label="Editar {{ $task->title }}"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            wire:click="confirmDelete({{ $task->id }})"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-transparent text-slate-400 transition-all hover:border-red-100 hover:bg-red-50 hover:text-red-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 dark:hover:border-red-900/60 dark:hover:bg-red-950/40 dark:hover:text-red-300"
                            title="Eliminar"
                            aria-label="Eliminar {{ $task->title }}"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Título --}}
                <h3 class="mt-4 line-clamp-2 min-h-[2.9rem] text-[17px] font-bold leading-snug tracking-[-0.015em] text-slate-900 dark:text-white">
                    {{ $task->title }}
                </h3>

                {{-- Descripción (preview) --}}
                <p class="mt-1.5 line-clamp-2 min-h-[2.6rem] text-sm leading-relaxed {{ $task->description ? 'text-slate-500 dark:text-slate-400' : 'italic text-slate-400 dark:text-slate-500' }}">
                    {{ $task->description ?: 'Sin descripción' }}
                </p>

                {{-- Proyecto y requerimiento (siempre ambos, para igualar la altura de las tarjetas) --}}
                <div class="mt-4 space-y-2">
                    @if($task->project)
                        <div class="flex items-center gap-3 rounded-2xl bg-slate-50 px-3 py-2.5 dark:bg-slate-800/60">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                                style="color: {{ $task->project->color }}; background-color: {{ $task->project->color }}1f"
                                aria-hidden="true"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400 dark:text-slate-500">Proyecto</p>
                                <p class="flex items-baseline gap-1.5 text-[13px] font-semibold text-slate-700 dark:text-slate-200">
                                    <span class="shrink-0 font-mono text-xs" style="color: {{ $task->project->color }}">{{ $task->project->code }}</span>
                                    <span class="min-w-0 truncate" title="{{ $task->project->name }}">{{ $task->project->name }}</span>
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-3 rounded-2xl bg-slate-50 px-3 py-2.5 dark:bg-slate-800/60">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-200/70 text-slate-400 dark:bg-slate-700/60" aria-hidden="true">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                                </svg>
                            </div>
                            <p class="text-[13px] italic text-slate-400 dark:text-slate-500">Sin proyecto</p>
                        </div>
                    @endif

                    @if($task->linked_requirement)
                        <div class="flex items-center gap-3 rounded-2xl bg-violet-50/70 px-3 py-2.5 dark:bg-violet-950/25">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-600 dark:bg-violet-900/40 dark:text-violet-300" aria-hidden="true">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M9 8h2m5-3H8a2 2 0 00-2 2v12a2 2 0 002 2h8a2 2 0 002-2V7l-2-2z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-violet-400 dark:text-violet-400/80">Requerimiento</p>
                                <p class="flex items-baseline gap-1.5 text-[13px] font-semibold text-slate-700 dark:text-slate-200">
                                    <span class="shrink-0 font-mono text-xs text-violet-600 dark:text-violet-300">{{ $task->linked_requirement['code'] }}</span>
                                    <span class="min-w-0 truncate" title="{{ $task->linked_requirement['name'] ?? $task->linked_requirement['type_label'] }}">
                                        {{ $task->linked_requirement['name'] ?? $task->linked_requirement['type_label'] }}
                                    </span>
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-3 rounded-2xl border border-dashed border-slate-200 px-3 py-2.5 dark:border-slate-700">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-300 dark:bg-slate-800 dark:text-slate-600" aria-hidden="true">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M9 8h2m5-3H8a2 2 0 00-2 2v12a2 2 0 002 2h8a2 2 0 002-2V7l-2-2z" />
                                </svg>
                            </div>
                            <p class="text-[13px] italic text-slate-400 dark:text-slate-500">Sin requerimiento asociado</p>
                        </div>
                    @endif
                </div>

                {{-- Estado y fecha límite --}}
                <div class="mt-auto grid grid-cols-2 items-center gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <div class="relative flex items-center">
                        <select
                            x-on:change="$wire.quickUpdateStatus({{ $task->id }}, $event.target.value)"
                            wire:loading.attr="disabled"
                            wire:target="quickUpdateStatus({{ $task->id }})"
                            title="Cambiar estado"
                            aria-label="Cambiar estado de la tarea {{ $task->code }}"
                            class="w-full cursor-pointer appearance-none rounded-full border py-1.5 pl-3 pr-7 text-[11px] font-bold transition-colors focus:outline-none focus-visible:ring-2 disabled:cursor-wait disabled:opacity-60 {{ $task->status_variant === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 focus-visible:ring-emerald-500 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300 dark:hover:bg-emerald-950/60' : ($task->status_variant === 'warning' ? 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 focus-visible:ring-amber-500 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300 dark:hover:bg-amber-950/60' : ($task->status_variant === 'primary' ? 'border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 focus-visible:ring-blue-500 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-300 dark:hover:bg-blue-950/60' : 'border-slate-200 bg-slate-100 text-slate-700 hover:bg-slate-200 focus-visible:ring-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700')) }}"
                        >
                            @foreach($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected($task->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <svg
                            class="pointer-events-none absolute right-2.5 h-3 w-3 text-current opacity-70"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>

                    {{-- Fecha límite --}}
                    <div class="flex items-center justify-end gap-2 text-xs {{ $task->due_date ? ($task->is_overdue ? 'text-red-600 dark:text-red-400' : 'text-slate-600 dark:text-slate-300') : 'text-slate-400 dark:text-slate-500' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        @if($task->due_date)
                            <span class="font-bold">{{ $task->due_date->format('d/m/Y') }}</span>
                            @if($task->is_overdue)
                                <span class="rounded-full bg-red-50 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-red-600 dark:bg-red-950/40 dark:text-red-300">Vencida</span>
                            @endif
                        @else
                            <span>Sin fecha</span>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full">
                <x-glass-card class="text-center py-12">
                    <svg class="mx-auto h-12 w-12 text-glass-400 dark:text-glass-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    <p class="mt-4 text-glass-500 dark:text-glass-500">
                        @if($hasActiveFilters)
                            No se encontraron tareas con los filtros aplicados
                        @else
                            No hay tareas registradas. Crea tu primera tarea.
                        @endif
                    </p>
                    @if(!$hasActiveFilters)
                        <x-glass-button variant="primary" wire:click="openCreateModal" class="mt-4 gap-2">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Crear Primera Tarea
                        </x-glass-button>
                    @endif
                </x-glass-card>
            </div>
        @endforelse
    </div>

    {{-- Paginación --}}
    @if($tasks->hasPages())
        <div class="flex justify-center">
            {{ $tasks->links() }}
        </div>
    @endif

    {{-- Modal Crear/Editar --}}
    <div>
        <x-glass-modal
            :title="$editingTaskId ? 'Editar Tarea' : 'Nueva Tarea'"
            width="max-w-2xl"
            open-property="showFormModal"
        >
            <form id="task-form" wire:submit="save" class="space-y-4">
                {{-- Proyecto --}}
                <div>
                    <label for="task-project" class="{{ $labelClass }}">
                        Proyecto <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="task-project"
                        wire:model.live="projectId"
                        class="{{ $inputClass }} {{ $errors->has('projectId') ? $inputError : $inputNormal }}"
                    >
                        <option value="">Seleccione un proyecto</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}">[{{ $project->code }}] {{ $project->name }}</option>
                        @endforeach
                    </select>
                    @error('projectId')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Requisito ERS --}}
                <div>
                    <label for="task-requirement" class="{{ $labelClass }}">
                        Requisito asociado
                        <span class="font-normal text-[var(--color-glass-text-muted)]">(opcional)</span>
                    </label>
                    <select
                        id="task-requirement"
                        wire:key="task-requirement-{{ $projectId ?: 'none' }}"
                        wire:model="requirementReference"
                        @disabled($projectId === '' || $requirementGroups === [])
                        class="{{ $inputClass }} {{ $errors->has('requirementReference') ? $inputError : $inputNormal }} disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <option value="">Solo asociar al proyecto</option>
                        @foreach($requirementGroups as $group)
                            <optgroup label="{{ $group['label'] }}">
                                @foreach($group['options'] as $option)
                                    <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @if($projectId === '')
                        <p class="mt-1.5 text-xs text-[var(--color-glass-text-muted)]">
                            Selecciona primero un proyecto para consultar sus requisitos.
                        </p>
                    @elseif($requirementGroups === [])
                        <p class="mt-1.5 text-xs text-[var(--color-glass-text-muted)]">
                            Este proyecto no tiene requisitos funcionales o no funcionales disponibles. Puedes continuar asociando la tarea únicamente al proyecto.
                        </p>
                    @else
                        <p class="mt-1.5 text-xs text-[var(--color-glass-text-muted)]">
                            Selecciona un requisito funcional o no funcional del ERS, o deja la tarea asociada solo al proyecto.
                        </p>
                    @endif
                    @error('requirementReference')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Código --}}
                <div>
                    <label for="task-code" class="{{ $labelClass }}">
                        Código <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="task-code"
                        type="text"
                        wire:model="code"
                        placeholder="PW-1"
                        class="{{ $inputClass }} {{ $errors->has('code') ? $inputError : $inputNormal }} uppercase"
                    >
                    @error('code')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Título --}}
                <div>
                    <label for="task-title" class="{{ $labelClass }}">
                        Título <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="task-title"
                        type="text"
                        wire:model="title"
                        placeholder="Título de la tarea"
                        class="{{ $inputClass }} {{ $errors->has('title') ? $inputError : $inputNormal }}"
                    >
                    @error('title')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Descripción --}}
                <div>
                    <label for="task-description" class="{{ $labelClass }}">
                        Descripción
                    </label>
                    <textarea
                        id="task-description"
                        wire:model="description"
                        rows="4"
                        placeholder="Descripción detallada de la tarea..."
                        class="{{ $inputClass }} {{ $errors->has('description') ? $inputError : $inputNormal }} resize-none"
                    ></textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    {{-- Estado --}}
                    <div>
                        <label for="task-status" class="{{ $labelClass }}">
                            Estado <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="task-status"
                            wire:model="status"
                            class="{{ $inputClass }} {{ $errors->has('status') ? $inputError : $inputNormal }}"
                        >
                            @foreach($statusOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Prioridad --}}
                    <div>
                        <label for="task-priority" class="{{ $labelClass }}">
                            Prioridad <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="task-priority"
                            wire:model="priority"
                            class="{{ $inputClass }} {{ $errors->has('priority') ? $inputError : $inputNormal }}"
                        >
                            @foreach($priorityOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('priority')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Fecha límite --}}
                    <div>
                        <label for="task-due-date" class="{{ $labelClass }}">
                            Fecha límite
                        </label>
                        <input
                            id="task-due-date"
                            type="date"
                            wire:model="dueDate"
                            class="{{ $inputClass }} {{ $errors->has('dueDate') ? $inputError : $inputNormal }}"
                        >
                        @error('dueDate')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

            </form>

            <x-slot name="footer">
                <x-glass-button
                    type="button"
                    variant="outline"
                    wire:click="$set('showFormModal', false)"
                >
                    Cancelar
                </x-glass-button>
                <x-glass-button
                    type="submit"
                    form="task-form"
                    variant="primary"
                    wire:loading.attr="disabled"
                    wire:target="save"
                >
                    <span wire:loading.remove wire:target="save">
                        {{ $editingTaskId ? 'Actualizar' : 'Crear' }} Tarea
                    </span>
                    <span wire:loading wire:target="save">
                        Guardando...
                    </span>
                </x-glass-button>
            </x-slot>
        </x-glass-modal>
    </div>

    {{-- Modal Ver Detalle --}}
    <div>
        <x-glass-modal
            :title="$viewingTask ? 'Detalle de Tarea · '.$viewingTask->code : 'Detalle de Tarea'"
            width="max-w-2xl"
            open-property="showDetailModal"
        >
            @if($viewingTask)
                <div class="space-y-4">
                    @if($viewingTask->project)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-glass-600 dark:text-glass-400 mb-1">
                                Proyecto
                            </p>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium text-white"
                                  style="background-color: {{ $viewingTask->project->color }}">
                                [{{ $viewingTask->project->code }}] {{ $viewingTask->project->name }}
                            </span>
                        </div>
                    @endif

                    @if($viewingTask->linked_requirement)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-glass-600 dark:text-glass-400 mb-1">
                                Requisito asociado
                            </p>
                            <div class="rounded-xl border border-violet-200 bg-violet-50/70 p-3 dark:border-violet-800 dark:bg-violet-950/30">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-md bg-violet-100 px-2 py-1 font-mono text-xs font-bold text-violet-700 dark:bg-violet-900/60 dark:text-violet-200">
                                        {{ $viewingTask->linked_requirement['code'] }}
                                    </span>
                                    <x-glass-badge variant="primary">
                                        {{ $viewingTask->linked_requirement['type_label'] }}
                                    </x-glass-badge>
                                    <span class="text-xs text-glass-500 dark:text-glass-400">
                                        {{ $viewingTask->linked_requirement['spec_code'] }} · {{ $viewingTask->linked_requirement['spec_version'] }}
                                    </span>
                                </div>
                                @if($viewingTask->linked_requirement['name'])
                                    <p class="mt-2 text-sm font-semibold text-glass-800 dark:text-glass-100">
                                        {{ $viewingTask->linked_requirement['name'] }}
                                    </p>
                                @endif
                                @if($viewingTask->linked_requirement['description'])
                                    <p class="mt-1 text-sm leading-relaxed text-glass-600 dark:text-glass-400">
                                        {{ $viewingTask->linked_requirement['description'] }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-glass-600 dark:text-glass-400 mb-1">
                            Título
                        </p>
                        <p class="text-base font-medium text-glass-800 dark:text-glass-100">
                            {{ $viewingTask->title }}
                        </p>
                    </div>

                    @if($viewingTask->description)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-glass-600 dark:text-glass-400 mb-1">
                                Descripción
                            </p>
                            <p class="text-sm text-glass-700 dark:text-glass-300 whitespace-pre-wrap">
                                {{ $viewingTask->description }}
                            </p>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-glass-600 dark:text-glass-400 mb-1">
                                Estado
                            </p>
                            <x-glass-badge :variant="$viewingTask->status_variant">
                                {{ $viewingTask->status_label }}
                            </x-glass-badge>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-glass-600 dark:text-glass-400 mb-1">
                                Prioridad
                            </p>
                            <x-glass-badge :variant="$viewingTask->priority_variant">
                                {{ $viewingTask->priority_label }}
                            </x-glass-badge>
                        </div>
                    </div>

                    @if($viewingTask->due_date)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-glass-600 dark:text-glass-400 mb-1">
                                Fecha límite
                            </p>
                            <p class="text-sm {{ $viewingTask->is_overdue ? 'text-red-600 dark:text-red-400 font-semibold' : 'text-glass-700 dark:text-glass-300' }}">
                                {{ $viewingTask->due_date->format('d/m/Y') }}
                                @if($viewingTask->is_overdue)
                                    (Vencida)
                                @endif
                            </p>
                        </div>
                    @endif

                    @if($viewingTask->completed_at)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-glass-600 dark:text-glass-400 mb-1">
                                Fecha de completado
                            </p>
                            <p class="text-sm text-glass-700 dark:text-glass-300">
                                {{ $viewingTask->completed_at->format('d/m/Y H:i') }}
                            </p>
                        </div>
                    @endif
                </div>
            @else
                <p class="text-sm text-[var(--color-glass-text-muted)]">No se encontró la información de la tarea.</p>
            @endif

            <x-slot name="footer">
                <x-glass-button variant="ghost" type="button" wire:click="$set('showDetailModal', false)">
                    Cerrar
                </x-glass-button>
                @if($viewingTask)
                    <x-glass-button variant="primary" type="button" wire:click="editFromDetail">
                        Editar
                    </x-glass-button>
                @endif
            </x-slot>
        </x-glass-modal>
    </div>
</div>
