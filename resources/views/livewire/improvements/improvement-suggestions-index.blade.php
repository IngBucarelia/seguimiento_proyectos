@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-2.5 text-sm text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors placeholder-[var(--color-glass-text-muted)]';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
    $smallLabelClass = 'mb-1 block text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]';
    $labelClass = 'mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]';
    $statusOptions = \App\Models\ImprovementSuggestion::statuses();
    $priorityOptions = \App\Models\ImprovementSuggestion::priorities();

    $kpis = [
        [
            'label' => 'Total propuestas',
            'value' => $stats['total'],
            'hint' => 'Registradas en el sistema',
            'color' => '#2563eb',
            'icon' => 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z',
        ],
        [
            'label' => 'Pendientes / En revisión',
            'value' => $stats['pending_review'],
            'hint' => 'Esperando revisión o respuesta',
            'color' => '#d97706',
            'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'label' => 'Aprobadas',
            'value' => $stats['approved'],
            'hint' => 'Listas para convertir en tarea',
            'color' => '#059669',
            'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'label' => 'Convertidas en tarea',
            'value' => $stats['converted'],
            'hint' => 'Vinculadas a una tarea real',
            'color' => '#7c3aed',
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                        </svg>
                    </span>
                    Bandeja de mejoras
                </div>
                <h1 class="mt-2 text-2xl font-bold leading-tight tracking-tight text-[var(--color-glass-text)] md:text-[28px]">
                    Propuestas de Mejora
                </h1>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-[var(--color-glass-text-muted)]">
                    Administra propuestas de mejora de los proyectos y revisa su avance. La bandeja queda preparada para recibir propuestas de colaboradores cuando se habilite su flujo.
                </p>
            </div>

            @php
                $improvementReportQuery = array_filter([
                    'status' => $statusFilter !== 'all' ? $statusFilter : null,
                    'priority' => $priorityFilter !== 'all' ? $priorityFilter : null,
                    'project_id' => $projectFilter !== 'all' ? $projectFilter : null,
                    'search' => trim($search) !== '' ? trim($search) : null,
                ], static fn ($value): bool => $value !== null && $value !== '');
            @endphp
            <div class="flex shrink-0 flex-wrap items-center gap-2 self-start sm:self-auto">
                <a
                    href="{{ route('improvements-report.generate', $improvementReportQuery) }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-[var(--color-glass-border)] bg-transparent px-4 py-2 text-sm font-medium text-[var(--color-glass-text)] transition-all duration-200 hover:bg-[#f8fafc] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] focus-visible:ring-offset-2"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Vista previa PDF
                </a>
                <a
                    href="{{ route('improvements-report.generate', $improvementReportQuery + ['download' => 1]) }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-[var(--color-glass-border)] bg-transparent px-4 py-2 text-sm font-medium text-[var(--color-glass-text)] transition-all duration-200 hover:bg-[#f8fafc] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] focus-visible:ring-offset-2"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Descargar PDF
                </a>
                <x-glass-button variant="primary" wire:click="openCreateModal" class="gap-2">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nueva Propuesta
                </x-glass-button>
                <x-glass-button variant="success" wire:click="$dispatch('open-ai-generator', { module: 'improvements' })" class="gap-2">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4M5 7v4l4 4m0-4V4m4 4v12m-4-4h12" />
                    </svg>
                    ✨ Generar con IA
                </x-glass-button>
                <livewire:ai.module-ai-generator-modal module="improvements" />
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
                        <p class="text-xs text-[var(--color-glass-text-muted)]">Encuentra propuestas por título, descripción, notas, proyecto, estado o prioridad.</p>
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
                    <label for="improvement-search" class="{{ $smallLabelClass }}">Buscar</label>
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
                            id="improvement-search"
                            type="search"
                            wire:model.live.debounce.350ms="search"
                            placeholder="Título, descripción o notas de revisión..."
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
                    <label for="improvement-project-filter" class="{{ $smallLabelClass }}">Proyecto</label>
                    <select
                        id="improvement-project-filter"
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
                    <label for="improvement-status-filter" class="{{ $smallLabelClass }}">Estado</label>
                    <select
                        id="improvement-status-filter"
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
                    <label for="improvement-priority-filter" class="{{ $smallLabelClass }}">Prioridad</label>
                    <select
                        id="improvement-priority-filter"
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

    {{-- Listado de propuestas de mejora --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/50 px-5 py-4 md:px-6">
            <div>
                <h2 class="text-sm font-semibold text-[var(--color-glass-text)]">Propuestas de mejora registradas</h2>
                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                    @if($hasActiveFilters)
                        Mostrando {{ $suggestions->total() }} resultado(s) con los filtros aplicados.
                    @else
                        {{ $suggestions->total() }} propuesta(s) de mejora registradas.
                    @endif
                </p>
            </div>
            @if($suggestions->count() > 0)
                <span class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                    Página {{ $suggestions->currentPage() }} de {{ $suggestions->lastPage() }}
                </span>
            @endif
        </div>

        @if($suggestions->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-[var(--color-glass-border)] glass-strong" aria-hidden="true">
                    <svg class="h-7 w-7 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-[var(--color-glass-text)]">No hay propuestas de mejora para mostrar</h3>
                <p class="mt-1 max-w-sm text-sm text-[var(--color-glass-text-muted)]">
                    @if($hasActiveFilters)
                        No se encontraron propuestas que coincidan con los filtros aplicados.
                    @else
                        Aún no hay propuestas registradas. Crea la primera para documentar oportunidades de mejora en tus proyectos.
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
                            Nueva Propuesta
                        </x-glass-button>
                    @endif
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-glass-border)]/60">
                    <thead class="bg-white/30">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Proyecto</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Propuesta</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Propuesta por</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Prioridad</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Estado</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Tarea vinculada</th>
                            <th scope="col" class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-glass-border)]/40">
                        @foreach($suggestions as $suggestion)
                            <tr wire:key="improvement-suggestion-{{ $suggestion->id }}" class="transition-colors hover:bg-white/40">
                                <td class="px-5 py-4 align-top">
                                    @if($suggestion->project)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                            style="background-color: {{ $suggestion->project->accent_color }}1a; color: {{ $suggestion->project->accent_color }}; border: 1px solid {{ $suggestion->project->accent_color }}40;"
                                        >
                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $suggestion->project->accent_color }};"></span>
                                            {{ $suggestion->project->code }} · {{ $suggestion->project->name }}
                                        </span>
                                    @else
                                        <x-glass-badge variant="neutral">Proyecto no disponible</x-glass-badge>
                                    @endif
                                </td>

                                <td class="min-w-[260px] max-w-md px-5 py-4 align-top">
                                    <p class="text-sm font-semibold leading-snug text-[var(--color-glass-text)]">{{ $suggestion->title }}</p>
                                    <p class="mt-1 text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                                        @if(filled($suggestion->expected_benefit))
                                            <span class="font-semibold text-[var(--color-glass-text)]">Beneficio:</span>
                                            {{ \Illuminate\Support\Str::limit((string) $suggestion->expected_benefit, 110) }}
                                        @else
                                            {{ \Illuminate\Support\Str::limit((string) $suggestion->description, 110) }}
                                        @endif
                                    </p>
                                </td>

                                <td class="min-w-[150px] px-5 py-4 align-top">
                                    <p class="text-sm font-medium text-[var(--color-glass-text)]">{{ $suggestion->author?->name ?? 'Usuario no disponible' }}</p>
                                    <p class="mt-0.5 text-[11px] text-[var(--color-glass-text-muted)]">
                                        {{ $suggestion->created_at?->format('d/m/Y') ?? '—' }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <x-glass-badge :variant="$suggestion->priority_variant">{{ $suggestion->priority_label }}</x-glass-badge>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <div class="relative inline-flex items-center">
                                        <select
                                            x-on:change="$wire.updateStatus({{ $suggestion->id }}, $event.target.value)"
                                            wire:loading.attr="disabled"
                                            wire:target="updateStatus"
                                            title="Cambiar estado"
                                            aria-label="Cambiar estado de la propuesta {{ $suggestion->title }}"
                                            class="cursor-pointer appearance-none rounded-full border py-1 pl-2.5 pr-7 text-[11px] font-semibold transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] disabled:cursor-wait disabled:opacity-60"
                                            style="background-color: {{ $suggestion->status_color }}1a; border-color: {{ $suggestion->status_color }}40; color: {{ $suggestion->status_color }};"
                                        >
                                            @foreach($statusOptions as $statusValue => $statusLabel)
                                                <option value="{{ $statusValue }}" @selected($suggestion->status === $statusValue)>{{ $statusLabel }}</option>
                                            @endforeach
                                        </select>
                                        <svg
                                            class="pointer-events-none absolute right-2 h-3 w-3"
                                            style="color: {{ $suggestion->status_color }};"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                            aria-hidden="true"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </td>

                                <td class="px-5 py-4 align-top">
                                    @if($suggestion->convertedTask)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-[#7c3aed]/20 bg-[#ede9fe]/70 px-2.5 py-1 font-mono text-[11px] font-bold tracking-wide text-[#7c3aed]"
                                            title="{{ $suggestion->convertedTask->title }}"
                                        >
                                            <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                            </svg>
                                            {{ $suggestion->convertedTask->code }}
                                        </span>
                                        <p class="mt-1 max-w-[180px] truncate text-[11px] text-[var(--color-glass-text-muted)]">{{ $suggestion->convertedTask->title }}</p>
                                    @elseif($suggestion->converted_task_id !== null)
                                        <span class="text-[11px] text-[var(--color-glass-text-muted)]">Tarea eliminada</span>
                                    @else
                                        <span class="text-xs text-[var(--color-glass-text-muted)]">No convertida</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $suggestion->id }})"
                                            title="Ver detalle"
                                            aria-label="Ver detalle de la propuesta {{ $suggestion->title }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-primary)]/40 hover:bg-[#dbeafe] hover:text-[var(--color-glass-primary)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="openEditModal({{ $suggestion->id }})"
                                            title="Editar"
                                            aria-label="Editar propuesta {{ $suggestion->title }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-warning)]/40 hover:bg-[#fef3c7] hover:text-[var(--color-glass-warning)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-warning)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="confirmDeleteSuggestion({{ $suggestion->id }})"
                                            title="Eliminar"
                                            aria-label="Eliminar propuesta {{ $suggestion->title }}"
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

            @if($suggestions->hasPages())
                <div class="border-t border-[var(--color-glass-border)]/50 px-5 py-4">
                    {{ $suggestions->links() }}
                </div>
            @endif
        @endif
    </x-glass-card>

    {{-- Modal Ver Detalle de Propuesta de Mejora --}}
    <div x-data="{ open: $wire.entangle('showDetailModal').live }">
        <x-glass-modal title="Detalle de la propuesta de mejora" width="max-w-4xl">
            @if($viewingSuggestion)
                @php
                    $detailStatusColor = $viewingSuggestion->status_color;
                    $detailPriorityColor = $viewingSuggestion->priority_color;
                @endphp

                <div class="space-y-5">
                    <div class="flex flex-col gap-4 rounded-2xl border border-[var(--color-glass-border)] bg-white/40 p-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                @if($viewingSuggestion->project)
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                        style="background-color: {{ $viewingSuggestion->project->accent_color }}1a; color: {{ $viewingSuggestion->project->accent_color }}; border: 1px solid {{ $viewingSuggestion->project->accent_color }}40;"
                                    >
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $viewingSuggestion->project->accent_color }};"></span>
                                        {{ $viewingSuggestion->project->code }} · {{ $viewingSuggestion->project->name }}
                                    </span>
                                @else
                                    <x-glass-badge variant="neutral">Proyecto no disponible</x-glass-badge>
                                @endif

                                <x-glass-badge :variant="$viewingSuggestion->priority_variant">
                                    Prioridad {{ $viewingSuggestion->priority_label }}
                                </x-glass-badge>

                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold"
                                    style="background-color: {{ $detailStatusColor }}1a; border-color: {{ $detailStatusColor }}40; color: {{ $detailStatusColor }};"
                                >
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $detailStatusColor }};"></span>
                                    {{ $viewingSuggestion->status_label }}
                                </span>
                            </div>

                            <h4 class="text-lg font-bold leading-snug tracking-tight text-[var(--color-glass-text)]">{{ $viewingSuggestion->title }}</h4>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-[var(--color-glass-text-muted)]">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    Propuesta por <span class="font-medium text-[var(--color-glass-text)]">{{ $viewingSuggestion->author?->name ?? 'Usuario no disponible' }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    Enviada: {{ $viewingSuggestion->created_at?->format('d/m/Y H:i') ?? '—' }}
                                </span>
                                @if($viewingSuggestion->reviewed_at)
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        Revisada: <span class="font-medium text-[var(--color-glass-text)]">{{ $viewingSuggestion->reviewed_at->format('d/m/Y H:i') }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="shrink-0 rounded-xl border p-3 lg:w-[235px]" style="background-color: {{ $detailStatusColor }}0d; border-color: {{ $detailStatusColor }}33;">
                            <div class="flex items-start gap-2.5">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-white" style="background-color: {{ $detailStatusColor }};" aria-hidden="true">
                                    @if($viewingSuggestion->status === \App\Models\ImprovementSuggestion::STATUS_APPROVED)
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    @elseif($viewingSuggestion->status === \App\Models\ImprovementSuggestion::STATUS_REJECTED)
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    @elseif($viewingSuggestion->status === \App\Models\ImprovementSuggestion::STATUS_CONVERTED)
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    @elseif($viewingSuggestion->status === \App\Models\ImprovementSuggestion::STATUS_UNDER_REVIEW)
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    @else
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold" style="color: {{ $detailStatusColor }};">{{ $viewingSuggestion->status_label }}</p>
                                    <p class="mt-0.5 text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                                        @switch($viewingSuggestion->status)
                                            @case(\App\Models\ImprovementSuggestion::STATUS_PENDING)
                                                Pendiente de revisión por administración.
                                                @break
                                            @case(\App\Models\ImprovementSuggestion::STATUS_UNDER_REVIEW)
                                                En revisión técnica o de alcance.
                                                @break
                                            @case(\App\Models\ImprovementSuggestion::STATUS_APPROVED)
                                                Aprobada y lista para convertirse en tarea.
                                                @break
                                            @case(\App\Models\ImprovementSuggestion::STATUS_REJECTED)
                                                Rechazada; revisa las notas del administrador.
                                                @break
                                            @case(\App\Models\ImprovementSuggestion::STATUS_CONVERTED)
                                                Convertida en una tarea del proyecto.
                                                @break
                                            @default
                                                Estado registrado en la propuesta.
                                        @endswitch
                                    </p>
                                    @if($viewingSuggestion->reviewer)
                                        <p class="mt-1.5 text-[10px] text-[var(--color-glass-text-muted)]">
                                            Revisor: <span class="font-semibold text-[var(--color-glass-text)]">{{ $viewingSuggestion->reviewer->name }}</span>
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Proyecto</p>
                            <p class="mt-1 text-sm font-semibold text-[var(--color-glass-text)]">
                                {{ $viewingSuggestion->project ? $viewingSuggestion->project->code.' · '.$viewingSuggestion->project->name : 'No disponible' }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Propuesta por</p>
                            <p class="mt-1 text-sm font-semibold text-[var(--color-glass-text)]">{{ $viewingSuggestion->author?->name ?? 'Usuario no disponible' }}</p>
                            <p class="mt-0.5 text-[11px] text-[var(--color-glass-text-muted)]">Enviada el {{ $viewingSuggestion->created_at?->format('d/m/Y H:i') ?? '—' }}</p>
                        </div>

                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Prioridad</p>
                            <div class="mt-1.5 flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full" style="background-color: {{ $detailPriorityColor }};"></span>
                                <span class="text-sm font-semibold text-[var(--color-glass-text)]">{{ $viewingSuggestion->priority_label }}</span>
                            </div>
                        </div>

                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Estado actual</p>
                            <p class="mt-1 text-sm font-semibold" style="color: {{ $detailStatusColor }};">{{ $viewingSuggestion->status_label }}</p>
                        </div>

                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Revisión</p>
                            @if($viewingSuggestion->reviewed_at || $viewingSuggestion->reviewer)
                                <p class="mt-1 text-sm font-semibold text-[var(--color-glass-text)]">{{ $viewingSuggestion->reviewer?->name ?? 'Administrador' }}</p>
                                <p class="mt-0.5 text-[11px] text-[var(--color-glass-text-muted)]">
                                    {{ $viewingSuggestion->reviewed_at?->format('d/m/Y H:i') ?? 'Fecha no registrada' }}
                                </p>
                            @else
                                <p class="mt-1 text-sm font-medium text-[var(--color-glass-text-muted)]">Sin revisión registrada</p>
                            @endif
                        </div>

                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Tarea vinculada</p>
                            @if($viewingSuggestion->convertedTask)
                                <p class="mt-1 font-mono text-sm font-bold text-[#7c3aed]">{{ $viewingSuggestion->convertedTask->code }}</p>
                                <p class="mt-0.5 text-[11px] text-[var(--color-glass-text-muted)]">{{ $viewingSuggestion->convertedTask->title }}</p>
                            @elseif($viewingSuggestion->converted_task_id !== null)
                                <p class="mt-1 text-sm font-medium text-[var(--color-glass-text-muted)]">Tarea eliminada</p>
                            @else
                                <p class="mt-1 text-sm font-medium text-[var(--color-glass-text-muted)]">Aún no convertida</p>
                            @endif
                        </div>
                    </div>

                    <section class="space-y-3">
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Descripción de la mejora</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-[var(--color-glass-text)]">{{ filled($viewingSuggestion->description) ? $viewingSuggestion->description : 'Sin descripción registrada.' }}</p>
                        </div>

                        <div class="grid gap-3 lg:grid-cols-2">
                            <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Beneficio esperado</p>
                                <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-[var(--color-glass-text)]">{{ filled($viewingSuggestion->expected_benefit) ? $viewingSuggestion->expected_benefit : 'Sin beneficio esperado registrado.' }}</p>
                            </div>

                            <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Notas de revisión del administrador</p>
                                <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-[var(--color-glass-text)]">{{ filled($viewingSuggestion->admin_notes) ? $viewingSuggestion->admin_notes : 'Sin notas de revisión registradas.' }}</p>
                            </div>
                        </div>
                    </section>

                    {{-- Acción clave: convertir en tarea --}}
                    @if($viewingSuggestion->converted_task_id === null)
                        <div class="rounded-2xl border border-[#7c3aed]/25 bg-[#ede9fe]/35 p-4">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#7c3aed]">
                                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                        </svg>
                                        Convertir en tarea
                                    </div>
                                    <p class="mt-1 max-w-xl text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                                        Crea una tarea real en el proyecto seleccionado heredando el título, la descripción/beneficio y la prioridad de esta propuesta. Se generará un código sugerido y la propuesta pasará a «Convertida en tarea».
                                    </p>
                                </div>

                                <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-end lg:w-auto">
                                    <div class="sm:w-64">
                                        <label for="improvement-conversion-project" class="{{ $smallLabelClass }}">Proyecto destino</label>
                                        <select
                                            id="improvement-conversion-project"
                                            wire:model.live="conversionProjectId"
                                            class="{{ $inputClass }} {{ $errors->has('conversionProjectId') ? $inputError : $inputNormal }} py-2"
                                            @error('conversionProjectId') aria-invalid="true" @enderror
                                        >
                                            <option value="">Selecciona un proyecto...</option>
                                            @foreach($projects as $project)
                                                <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <x-glass-button
                                        variant="primary"
                                        type="button"
                                        wire:click="convertToTask({{ $viewingSuggestion->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="convertToTask"
                                        class="shrink-0 gap-2"
                                    >
                                        <svg wire:loading.remove wire:target="convertToTask" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                        </svg>
                                        <svg wire:loading wire:target="convertToTask" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                        </svg>
                                        <span wire:loading.remove wire:target="convertToTask">Convertir en tarea</span>
                                        <span wire:loading wire:target="convertToTask">Convirtiendo...</span>
                                    </x-glass-button>
                                </div>
                            </div>
                            @error('conversionProjectId')
                                <p class="mt-2 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    @elseif($viewingSuggestion->convertedTask)
                        <div class="flex flex-col gap-3 rounded-2xl border border-[#7c3aed]/25 bg-[#ede9fe]/40 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7c3aed] text-white" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-[#7c3aed]">Propuesta convertida en tarea</p>
                                    <p class="mt-0.5 text-sm font-semibold text-[var(--color-glass-text)]">
                                        <span class="font-mono">{{ $viewingSuggestion->convertedTask->code }}</span> · {{ $viewingSuggestion->convertedTask->title }}
                                    </p>
                                </div>
                            </div>
                            <x-glass-badge variant="primary">Tarea vinculada</x-glass-badge>
                        </div>
                    @else
                        <div class="rounded-2xl border border-dashed border-[#7c3aed]/30 bg-[#ede9fe]/20 p-4 text-sm text-[var(--color-glass-text-muted)]">
                            La tarea vinculada a esta propuesta ya no existe en el sistema.
                        </div>
                    @endif
                </div>
            @else
                <p class="text-sm text-[var(--color-glass-text-muted)]">No se encontró la información de la propuesta de mejora.</p>
            @endif

            <x-slot name="footer">
                <x-glass-button variant="ghost" type="button" @click="open = false">Cerrar</x-glass-button>
                @if($viewingSuggestion)
                    <x-glass-button
                        variant="primary"
                        type="button"
                        wire:click="openEditModal({{ $viewingSuggestion->id }})"
                        class="gap-2"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Editar propuesta
                    </x-glass-button>
                @endif
            </x-slot>
        </x-glass-modal>
    </div>

    {{-- Modal Crear / Editar Propuesta de Mejora --}}
    <div x-data="{ open: $wire.entangle('showFormModal').live }">
        <x-glass-modal :title="$editingSuggestionId ? 'Editar propuesta de mejora' : 'Nueva propuesta de mejora'" width="max-w-4xl">
            <form id="improvement-suggestion-form" wire:submit="save" class="space-y-6" novalidate>
                {{-- 1. Contexto de la propuesta --}}
                <section>
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">1</span>
                        <div>
                            <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Contexto de la propuesta</h4>
                            <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Proyecto, título, prioridad y estado de revisión de la mejora.</p>
                        </div>
                    </div>

                    <div class="mt-3 space-y-3">
                        <div class="grid gap-3 md:grid-cols-2">
                            <div>
                                <label for="improvement-project" class="{{ $labelClass }}">
                                    Proyecto <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                </label>
                                <select
                                    id="improvement-project"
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
                                <label for="improvement-priority" class="{{ $labelClass }}">
                                    Prioridad <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                </label>
                                <select
                                    id="improvement-priority"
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
                        </div>

                        <div>
                            <label for="improvement-title" class="{{ $labelClass }}">
                                Título de la propuesta <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="improvement-title"
                                type="text"
                                wire:model="title"
                                maxlength="180"
                                required
                                placeholder="Ej. Optimizar la carga de imágenes en la galería institucional"
                                autocomplete="off"
                                class="{{ $inputClass }} {{ $errors->has('title') ? $inputError : $inputNormal }}"
                                @error('title') aria-invalid="true" @enderror
                            >
                            @error('title')
                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-3 md:grid-cols-2">
                            <div>
                                <label for="improvement-status" class="{{ $labelClass }}">
                                    Estado <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                </label>
                                <select
                                    id="improvement-status"
                                    wire:model="status"
                                    required
                                    aria-describedby="improvement-status-hint"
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

                            <div class="flex items-end">
                                <p id="improvement-status-hint" class="flex w-full items-start gap-1.5 rounded-lg border border-[var(--color-glass-border)]/70 bg-white/35 px-3 py-2 text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                                    <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[var(--color-glass-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Al cambiar el estado a <strong>Aprobada</strong> o <strong>Rechazada</strong> se registran automáticamente el revisor y la fecha de revisión. En estados iniciales esa información se limpia.
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 2. Problema y beneficio --}}
                <section class="border-t border-[var(--color-glass-border)]/50 pt-5">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">2</span>
                        <div>
                            <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Problema y beneficio</h4>
                            <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Describe la situación actual, la mejora propuesta y el impacto esperado.</p>
                        </div>
                    </div>

                    <div class="mt-3 space-y-3">
                        <div>
                            <label for="improvement-description" class="{{ $smallLabelClass }}">
                                Descripción de la mejora <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                            </label>
                            <textarea
                                id="improvement-description"
                                wire:model="description"
                                rows="4"
                                maxlength="10000"
                                required
                                placeholder="Describe el problema actual o necesidad identificada y la propuesta de mejora..."
                                class="{{ $inputClass }} {{ $errors->has('description') ? $inputError : $inputNormal }} resize-y"
                                @error('description') aria-invalid="true" @enderror
                            ></textarea>
                            @error('description')
                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="improvement-expected-benefit" class="{{ $smallLabelClass }}">Beneficio esperado</label>
                            <textarea
                                id="improvement-expected-benefit"
                                wire:model="expectedBenefit"
                                rows="3"
                                maxlength="10000"
                                placeholder="Impacto, ahorro de tiempo, mejora de calidad o resultado esperado..."
                                class="{{ $inputClass }} {{ $errors->has('expectedBenefit') ? $inputError : $inputNormal }} resize-y"
                                @error('expectedBenefit') aria-invalid="true" @enderror
                            ></textarea>
                            @error('expectedBenefit')
                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- 3. Revisión --}}
                <section class="border-t border-[var(--color-glass-border)]/50 pt-5">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">3</span>
                        <div>
                            <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Revisión del administrador</h4>
                            <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Respuesta, condiciones o comentarios internos sobre la propuesta.</p>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label for="improvement-admin-notes" class="{{ $smallLabelClass }}">Notas de revisión</label>
                        <textarea
                            id="improvement-admin-notes"
                            wire:model="adminNotes"
                            rows="4"
                            maxlength="20000"
                            placeholder="Observaciones, condiciones de aprobación o motivos de rechazo..."
                            class="{{ $inputClass }} {{ $errors->has('adminNotes') ? $inputError : $inputNormal }} resize-y"
                            @error('adminNotes') aria-invalid="true" @enderror
                        ></textarea>
                        @error('adminNotes')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </section>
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
                    form="improvement-suggestion-form"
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
                    <span wire:loading.remove wire:target="save">{{ $editingSuggestionId ? 'Guardar cambios' : 'Crear propuesta' }}</span>
                    <span wire:loading wire:target="save">Guardando...</span>
                </x-glass-button>
            </x-slot>
        </x-glass-modal>
    </div>

</div>
