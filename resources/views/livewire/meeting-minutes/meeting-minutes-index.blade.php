@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-2.5 text-sm text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors placeholder-[var(--color-glass-text-muted)]';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
    $smallLabelClass = 'mb-1 block text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]';
    $labelClass = 'mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]';

    $kpis = [
        [
            'label' => 'Total de actas',
            'value' => $stats['total'],
            'hint' => 'Registradas en el sistema',
            'color' => '#2563eb',
            'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        ],
        [
            'label' => 'Actas este mes',
            'value' => $stats['this_month'],
            'hint' => 'Durante el mes en curso',
            'color' => '#059669',
            'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        ],
        [
            'label' => 'Compromisos registrados',
            'value' => $stats['action_items'],
            'hint' => 'En todas las actas',
            'color' => '#d97706',
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        ],
        [
            'label' => 'Actas vinculadas a proyecto',
            'value' => $stats['with_project'],
            'hint' => 'Con proyecto asociado',
            'color' => '#7c3aed',
            'icon' => 'M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z',
        ],
    ];

    $kpiCellBorders = [
        'border-b border-r xl:border-b-0',
        'border-b xl:border-b-0 xl:border-r',
        'border-r',
        '',
    ];

    $attendeesCount = fn ($minute): int => is_array($minute->attendees) ? count($minute->attendees) : 0;
    $actionItemsCount = fn ($minute): int => is_array($minute->action_items) ? count($minute->action_items) : 0;
    $convertedCount = fn ($minute): int => collect(is_array($minute->action_items) ? $minute->action_items : [])
        ->filter(fn ($item): bool => is_array($item) && ! empty($item['converted_task_id']))
        ->count();

    $attendeesSummary = function ($minute): string {
        $names = collect(is_array($minute->attendees) ? $minute->attendees : [])
            ->filter(fn ($attendee): bool => is_array($attendee) && trim((string) ($attendee['name'] ?? '')) !== '')
            ->map(fn ($attendee): string => trim((string) $attendee['name']))
            ->values();

        if ($names->isEmpty()) {
            return 'Sin asistentes';
        }

        $visible = $names->take(2)->implode(', ');

        return $names->count() > 2 ? $visible.' +'.($names->count() - 2) : $visible;
    };

    $formatDueDate = function ($value): string {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return 'Sin fecha';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return $value;
        }

        try {
            return \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', $value)?->format('d/m/Y') ?? $value;
        } catch (\Throwable) {
            return $value;
        }
    };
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
                    Módulo de actas
                </div>
                <h1 class="mt-2 text-2xl font-bold leading-tight tracking-tight text-[var(--color-glass-text)] md:text-[28px]">
                    Actas de Reunión
                </h1>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-[var(--color-glass-text-muted)]">
                    Documenta reuniones, asistentes, acuerdos y compromisos vinculados a tus proyectos.
                </p>
            </div>

            <x-glass-button variant="primary" wire:click="openCreateModal" class="shrink-0 gap-2 self-start sm:self-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Nueva Acta de Reunión
            </x-glass-button>
            <x-glass-button variant="success" wire:click="$dispatch('open-ai-generator', { module: 'meeting_minutes' })" class="shrink-0 gap-2 self-start sm:self-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4M5 7v4l4 4m0-4V4m4 4v12m-4-4h12" />
                </svg>
                ✨ Generar con IA
            </x-glass-button>
            <livewire:ai.module-ai-generator-modal module="meeting_minutes" />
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
                        <p class="mt-0.5 hidden truncate text-[10px] text-[var(--color-glass-text-muted)] md:block">{{ $kpi['hint'] }}</p>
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
                        <p class="text-xs text-[var(--color-glass-text-muted)]">Encuentra actas por código, título, asistentes, proyecto o fechas.</p>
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

            <div class="grid grid-cols-1 gap-3 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-5">
                    <label for="meeting-search" class="{{ $smallLabelClass }}">Buscar</label>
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
                            id="meeting-search"
                            type="search"
                            wire:model.live.debounce.350ms="search"
                            placeholder="Código, título, acuerdos o asistentes..."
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

                <div class="lg:col-span-3">
                    <label for="meeting-project-filter" class="{{ $smallLabelClass }}">Proyecto</label>
                    <select
                        id="meeting-project-filter"
                        wire:model.live="projectFilter"
                        class="{{ $inputClass }} {{ $inputNormal }} py-2"
                    >
                        <option value="all">Todos los proyectos</option>
                        <option value="general">Generales / Sin proyecto</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="meeting-date-from" class="{{ $smallLabelClass }}">Desde</label>
                    <input
                        id="meeting-date-from"
                        type="date"
                        wire:model.live="dateFrom"
                        class="{{ $inputClass }} {{ $inputNormal }} py-2"
                    >
                </div>

                <div class="lg:col-span-2">
                    <label for="meeting-date-to" class="{{ $smallLabelClass }}">Hasta</label>
                    <input
                        id="meeting-date-to"
                        type="date"
                        wire:model.live="dateTo"
                        class="{{ $inputClass }} {{ $inputNormal }} py-2"
                    >
                </div>
            </div>
        </div>
    </x-glass-card>

    {{-- Listado de actas --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/50 px-5 py-4 md:px-6">
            <div>
                <h2 class="text-sm font-semibold text-[var(--color-glass-text)]">Actas registradas</h2>
                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                    @if($hasActiveFilters)
                        Mostrando {{ $minutes->total() }} resultado(s) con los filtros aplicados.
                    @else
                        {{ $minutes->total() }} acta(s) de reunión registradas.
                    @endif
                </p>
            </div>
            @if($minutes->count() > 0)
                <span class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                    Página {{ $minutes->currentPage() }} de {{ $minutes->lastPage() }}
                </span>
            @endif
        </div>

        @if($minutes->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-[var(--color-glass-border)] glass-strong" aria-hidden="true">
                    <svg class="h-7 w-7 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-[var(--color-glass-text)]">No hay actas de reunión para mostrar</h3>
                <p class="mt-1 max-w-sm text-sm text-[var(--color-glass-text-muted)]">
                    @if($hasActiveFilters)
                        No se encontraron actas que coincidan con los filtros aplicados.
                    @else
                        Aún no hay actas registradas. Crea la primera para documentar acuerdos y compromisos.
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
                            Nueva Acta de Reunión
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
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Fecha y horario</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Título</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Proyecto</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Asistentes</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Compromisos</th>
                            <th scope="col" class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-glass-border)]/40">
                        @foreach($minutes as $minute)
                            <tr wire:key="meeting-minute-{{ $minute->id }}" class="transition-colors hover:bg-white/40">
                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <span class="inline-flex items-center rounded-lg border border-[var(--color-glass-primary)]/20 bg-[#dbeafe]/70 px-2.5 py-1 font-mono text-[11px] font-bold tracking-wide text-[var(--color-glass-primary)]">
                                        {{ $minute->code }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <p class="text-sm font-semibold text-[var(--color-glass-text)]">{{ $minute->meeting_date?->format('d/m/Y') ?? '—' }}</p>
                                    <p class="mt-0.5 flex items-center gap-1 text-[11px] text-[var(--color-glass-text-muted)]">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        @if($minute->start_time || $minute->end_time)
                                            {{ $minute->start_time ? substr((string) $minute->start_time, 0, 5) : '--:--' }}
                                            –
                                            {{ $minute->end_time ? substr((string) $minute->end_time, 0, 5) : '--:--' }}
                                        @else
                                            Sin horario
                                        @endif
                                    </p>
                                </td>

                                <td class="min-w-[220px] max-w-sm px-5 py-4 align-top">
                                    <p class="text-sm font-semibold leading-snug text-[var(--color-glass-text)]">{{ $minute->title }}</p>
                                    @if($minute->location_or_link)
                                        <p class="mt-1 flex items-start gap-1 text-xs text-[var(--color-glass-text-muted)]">
                                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <span class="line-clamp-1">{{ $minute->location_or_link }}</span>
                                        </p>
                                    @endif
                                </td>

                                <td class="px-5 py-4 align-top">
                                    @if($minute->project)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                            style="background-color: {{ $minute->project->accent_color }}1a; color: {{ $minute->project->accent_color }}; border: 1px solid {{ $minute->project->accent_color }}40;"
                                        >
                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $minute->project->accent_color }};"></span>
                                            {{ $minute->project->code }} · {{ $minute->project->name }}
                                        </span>
                                    @else
                                        <x-glass-badge variant="neutral">General</x-glass-badge>
                                    @endif
                                </td>

                                <td class="px-5 py-4 align-top">
                                    <div class="flex items-start gap-2">
                                        <span class="inline-flex h-6 min-w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 px-1.5 text-[11px] font-bold text-[var(--color-glass-text)]">
                                            {{ $attendeesCount($minute) }}
                                        </span>
                                        <p class="max-w-[160px] text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                                            {{ $attendeesSummary($minute) }}
                                        </p>
                                    </div>
                                </td>

                                <td class="px-5 py-4 align-top">
                                    @php
                                        $totalActions = $actionItemsCount($minute);
                                        $convertedActions = $convertedCount($minute);
                                    @endphp
                                    @if($totalActions > 0)
                                        <span class="inline-flex items-center rounded-full border border-[rgba(217,119,6,0.20)] bg-[#fef3c7]/80 px-2.5 py-0.5 text-[11px] font-semibold text-[var(--color-glass-warning)]">
                                            {{ $totalActions }}
                                        </span>
                                        @if($convertedActions > 0)
                                            <p class="mt-1 text-[10px] text-[var(--color-glass-text-muted)]">{{ $convertedActions }} convertido(s)</p>
                                        @endif
                                    @else
                                        <span class="text-xs text-[var(--color-glass-text-muted)]">Sin compromisos</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $minute->id }})"
                                            title="Ver detalle"
                                            aria-label="Ver detalle del acta {{ $minute->code }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-primary)]/40 hover:bg-[#dbeafe] hover:text-[var(--color-glass-primary)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="openEditModal({{ $minute->id }})"
                                            title="Editar"
                                            aria-label="Editar acta {{ $minute->code }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-warning)]/40 hover:bg-[#fef3c7] hover:text-[var(--color-glass-warning)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-warning)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>

                                        <a
                                            href="{{ route('meeting-minute.generate', $minute) }}"
                                            target="_blank"
                                            rel="noopener"
                                            title="Vista previa PDF"
                                            aria-label="Ver vista previa PDF del acta {{ $minute->code }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[#7c3aed]/40 hover:bg-[#ede9fe] hover:text-[#7c3aed] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7c3aed]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                        </a>

                                        <a
                                            href="{{ route('meeting-minute.generate', ['minute' => $minute, 'download' => 1]) }}"
                                            title="Descargar PDF"
                                            aria-label="Descargar PDF del acta {{ $minute->code }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[#059669]/40 hover:bg-[#d1fae5] hover:text-[#059669] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#059669]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                        </a>

                                        <button
                                            type="button"
                                            wire:click="confirmDeleteMinute({{ $minute->id }})"
                                            title="Eliminar"
                                            aria-label="Eliminar acta {{ $minute->code }}"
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

            @if($minutes->hasPages())
                <div class="border-t border-[var(--color-glass-border)]/50 px-5 py-4">
                    {{ $minutes->links() }}
                </div>
            @endif
        @endif
    </x-glass-card>

    {{-- Modal Ver Detalle --}}
    <div x-data="{ open: $wire.entangle('showDetailModal').live }">
        <x-glass-modal title="Detalle del acta de reunión" width="max-w-3xl">
            @if($viewingMinute)
                @php
                    $detailAttendees = is_array($viewingMinute->attendees) ? $viewingMinute->attendees : [];
                    $detailActionItems = is_array($viewingMinute->action_items) ? $viewingMinute->action_items : [];
                    $pendingActionItems = collect($detailActionItems)
                        ->filter(fn ($item): bool => is_array($item) && empty($item['converted_task_id']))
                        ->count();
                    $detailSections = [
                        ['label' => 'Agenda / Temas', 'value' => $viewingMinute->agenda, 'empty' => 'Sin agenda registrada.'],
                        ['label' => 'Desarrollo / Notas', 'value' => $viewingMinute->notes, 'empty' => 'Sin notas registradas.'],
                        ['label' => 'Acuerdos y decisiones', 'value' => $viewingMinute->agreements, 'empty' => 'Sin acuerdos registrados.'],
                    ];
                @endphp

                <div class="space-y-5">
                    <div class="flex flex-col gap-4 rounded-2xl border border-[var(--color-glass-border)] bg-white/40 p-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-lg border border-[var(--color-glass-primary)]/20 bg-[#dbeafe]/70 px-2.5 py-1 font-mono text-[11px] font-bold tracking-wide text-[var(--color-glass-primary)]">
                                    {{ $viewingMinute->code }}
                                </span>
                                @if($viewingMinute->project)
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                        style="background-color: {{ $viewingMinute->project->accent_color }}1a; color: {{ $viewingMinute->project->accent_color }}; border: 1px solid {{ $viewingMinute->project->accent_color }}40;"
                                    >
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $viewingMinute->project->accent_color }};"></span>
                                        {{ $viewingMinute->project->code }} · {{ $viewingMinute->project->name }}
                                    </span>
                                @else
                                    <x-glass-badge variant="neutral">General / Sin proyecto</x-glass-badge>
                                @endif
                            </div>

                            <h4 class="text-lg font-bold leading-snug tracking-tight text-[var(--color-glass-text)]">{{ $viewingMinute->title }}</h4>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-[var(--color-glass-text-muted)]">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    {{ $viewingMinute->meeting_date?->format('d/m/Y') ?? '—' }}
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    @if($viewingMinute->start_time || $viewingMinute->end_time)
                                        {{ $viewingMinute->start_time ? substr((string) $viewingMinute->start_time, 0, 5) : '--:--' }}
                                        –
                                        {{ $viewingMinute->end_time ? substr((string) $viewingMinute->end_time, 0, 5) : '--:--' }}
                                    @else
                                        Sin horario
                                    @endif
                                </span>
                                @if($viewingMinute->location_or_link)
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        {{ $viewingMinute->location_or_link }}
                                    </span>
                                @endif
                            </div>
                            @if($viewingMinute->creator)
                                <p class="text-[11px] text-[var(--color-glass-text-muted)]">
                                    Registrada por <span class="font-medium text-[var(--color-glass-text)]">{{ $viewingMinute->creator->name }}</span>
                                </p>
                            @endif
                        </div>

                        <div class="grid shrink-0 grid-cols-2 gap-2 sm:w-[190px]">
                            <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 px-3 py-2 text-center">
                                <p class="text-base font-bold text-[var(--color-glass-text)]">{{ count($detailAttendees) }}</p>
                                <p class="text-[9px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Asistentes</p>
                            </div>
                            <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 px-3 py-2 text-center">
                                <p class="text-base font-bold text-[var(--color-glass-text)]">{{ count($detailActionItems) }}</p>
                                <p class="text-[9px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Compromisos</p>
                            </div>
                        </div>
                    </div>

                    <section>
                        <h5 class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Asistentes</h5>
                        @if($detailAttendees === [])
                            <p class="mt-2 text-sm text-[var(--color-glass-text-muted)]">Sin asistentes registrados.</p>
                        @else
                            <div class="mt-2 divide-y divide-[var(--color-glass-border)]/50 overflow-hidden rounded-xl border border-[var(--color-glass-border)] bg-white/35">
                                @foreach($detailAttendees as $attendee)
                                    @continue(! is_array($attendee))
                                    <div class="flex items-center justify-between gap-3 px-3.5 py-2.5">
                                        <div class="flex min-w-0 items-center gap-2.5">
                                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--color-glass-primary)]/10 text-[11px] font-bold text-[var(--color-glass-primary)]">
                                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) ($attendee['name'] ?? 'A')), 0, 1)) }}
                                            </span>
                                            <span class="truncate text-sm font-medium text-[var(--color-glass-text)]">{{ $attendee['name'] ?? 'Sin nombre' }}</span>
                                        </div>
                                        @if(! empty($attendee['role']))
                                            <span class="shrink-0 text-xs text-[var(--color-glass-text-muted)]">{{ $attendee['role'] }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <section class="space-y-2">
                        @foreach($detailSections as $section)
                            <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">{{ $section['label'] }}</p>
                                <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-[var(--color-glass-text)]">{{ $section['value'] ?: $section['empty'] }}</p>
                            </div>
                        @endforeach
                    </section>

                    <section>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h5 class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Compromisos y tareas acordadas</h5>
                            @if($detailActionItems !== [])
                                <span class="text-[11px] text-[var(--color-glass-text-muted)]">
                                    {{ $pendingActionItems }} pendiente(s) · {{ count($detailActionItems) - $pendingActionItems }} convertido(s)
                                </span>
                            @endif
                        </div>

                        @if($detailActionItems === [])
                            <p class="mt-2 text-sm text-[var(--color-glass-text-muted)]">Sin compromisos registrados en esta acta.</p>
                        @else
                            @if($pendingActionItems > 0)
                                <div class="mt-2 rounded-xl border border-[var(--color-glass-primary)]/20 bg-[#dbeafe]/35 p-3.5">
                                    <div class="grid gap-3 sm:grid-cols-[1fr_minmax(180px,240px)] sm:items-end">
                                        <div>
                                            <label for="meeting-conversion-project" class="{{ $smallLabelClass }}">Proyecto destino para convertir compromisos</label>
                                            <select
                                                id="meeting-conversion-project"
                                                wire:model.live="conversionProjectId"
                                                class="{{ $inputClass }} {{ $errors->has('conversionProjectId') ? $inputError : $inputNormal }} py-2"
                                                @error('conversionProjectId') aria-invalid="true" @enderror
                                            >
                                                <option value="">Selecciona un proyecto...</option>
                                                @foreach($projects as $project)
                                                    <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                                                @endforeach
                                            </select>
                                            @error('conversionProjectId')
                                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <p class="text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                                            Los compromisos pendientes se crearán como tareas reales en el proyecto seleccionado.
                                        </p>
                                    </div>
                                </div>
                            @endif

                            <div class="mt-2 space-y-2">
                                @foreach($detailActionItems as $itemIndex => $actionItem)
                                    @continue(! is_array($actionItem))
                                    @php
                                        $convertedTaskId = ! empty($actionItem['converted_task_id']) ? (int) $actionItem['converted_task_id'] : null;
                                        $convertedTask = $convertedTaskId !== null ? $convertedTasks->get($convertedTaskId) : null;
                                    @endphp
                                    <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/40 p-3.5">
                                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                            <div class="min-w-0">
                                                <div class="flex items-start gap-2">
                                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-[var(--color-glass-primary)]/10 text-[10px] font-bold text-[var(--color-glass-primary)]">
                                                        {{ $loop->iteration }}
                                                    </span>
                                                    <p class="text-sm font-medium leading-relaxed text-[var(--color-glass-text)]">{{ $actionItem['description'] ?? 'Sin descripción' }}</p>
                                                </div>
                                                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 pl-7 text-xs text-[var(--color-glass-text-muted)]">
                                                    <span class="inline-flex items-center gap-1">
                                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                        </svg>
                                                        Responsable:
                                                        <span class="font-medium text-[var(--color-glass-text)]">{{ ! empty($actionItem['responsible']) ? $actionItem['responsible'] : 'Sin asignar' }}</span>
                                                    </span>
                                                    <span class="inline-flex items-center gap-1">
                                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                        </svg>
                                                        Fecha límite:
                                                        <span class="font-medium text-[var(--color-glass-text)]">{{ $formatDueDate($actionItem['due_date'] ?? null) }}</span>
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="flex shrink-0 flex-col items-start gap-1.5 sm:items-end">
                                                @if($convertedTaskId !== null)
                                                    <x-glass-badge variant="success">
                                                        Convertido en tarea {{ $convertedTask ? $convertedTask->code : '#'.$convertedTaskId }}
                                                    </x-glass-badge>
                                                @else
                                                    <button
                                                        type="button"
                                                        wire:click="convertActionItemToTask({{ $itemIndex }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="convertActionItemToTask"
                                                        @disabled(trim((string) $conversionProjectId) === '')
                                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/60 px-3 py-1.5 text-[11px] font-semibold text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-primary)]/40 hover:bg-[#dbeafe] hover:text-[var(--color-glass-primary)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] disabled:cursor-not-allowed disabled:opacity-50"
                                                    >
                                                        <svg wire:loading.remove wire:target="convertActionItemToTask" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                        </svg>
                                                        <svg wire:loading wire:target="convertActionItemToTask" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                                        </svg>
                                                        <span wire:loading.remove wire:target="convertActionItemToTask">Convertir en tarea</span>
                                                        <span wire:loading wire:target="convertActionItemToTask">Convirtiendo...</span>
                                                    </button>
                                                    @if(trim((string) $conversionProjectId) === '')
                                                        <span class="text-[10px] text-[var(--color-glass-text-muted)]">Selecciona un proyecto para convertir</span>
                                                    @endif
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                </div>
            @else
                <p class="text-sm text-[var(--color-glass-text-muted)]">No se encontró la información del acta de reunión.</p>
            @endif

            <x-slot name="footer">
                <x-glass-button variant="ghost" type="button" @click="open = false">Cerrar</x-glass-button>
                @if($viewingMinute)
                    <a
                        href="{{ route('meeting-minute.generate', $viewingMinute) }}"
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
                        href="{{ route('meeting-minute.generate', ['minute' => $viewingMinute, 'download' => 1]) }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-[var(--color-glass-border)] bg-transparent px-4 py-2 text-sm font-medium text-[var(--color-glass-text)] transition-all duration-200 hover:bg-[#f8fafc] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] focus-visible:ring-offset-2"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Descargar PDF
                    </a>
                    <x-glass-button
                        variant="primary"
                        type="button"
                        wire:click="openEditModal({{ $viewingMinute->id }})"
                        class="gap-2"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Editar acta
                    </x-glass-button>
                @endif
            </x-slot>
        </x-glass-modal>
    </div>

    {{-- Modal Crear / Editar Acta --}}
    <div x-data="{ open: $wire.entangle('showFormModal').live }">
        <x-glass-modal :title="$editingMinuteId ? 'Editar acta de reunión' : 'Nueva acta de reunión'" width="max-w-4xl">
            <form id="meeting-minute-form" wire:submit="save" class="space-y-6" novalidate>
                {{-- 1. Datos generales --}}
                <section>
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">1</span>
                        <div>
                            <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Datos generales de la reunión</h4>
                            <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Código, proyecto, título, fecha y lugar o enlace de la reunión.</p>
                        </div>
                    </div>

                    <div class="mt-3 space-y-3">
                        <div class="grid gap-3 md:grid-cols-2">
                            <div>
                                <label for="meeting-code" class="{{ $labelClass }}">
                                    Código <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="meeting-code"
                                    type="text"
                                    wire:model.blur="code"
                                    x-on:input="$el.value = $el.value.toUpperCase()"
                                    maxlength="30"
                                    required
                                    placeholder="ACT-MIN-2026-0001"
                                    autocomplete="off"
                                    class="{{ $inputClass }} {{ $errors->has('code') ? $inputError : $inputNormal }} font-mono uppercase tracking-wide"
                                    @error('code') aria-invalid="true" @enderror
                                >
                                <p class="mt-1 text-[11px] text-[var(--color-glass-text-muted)]">Sugerencia automática editable; debe ser único.</p>
                                @error('code')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="meeting-project" class="{{ $labelClass }}">Proyecto <span class="text-xs font-normal text-[var(--color-glass-text-muted)]">(opcional)</span></label>
                                <select
                                    id="meeting-project"
                                    wire:model="projectId"
                                    class="{{ $inputClass }} {{ $errors->has('projectId') ? $inputError : $inputNormal }}"
                                    @error('projectId') aria-invalid="true" @enderror
                                >
                                    <option value="">General / Sin proyecto</option>
                                    @foreach($projects as $project)
                                        <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                                    @endforeach
                                </select>
                                @error('projectId')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="meeting-title" class="{{ $labelClass }}">
                                Título de la reunión <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="meeting-title"
                                type="text"
                                wire:model="title"
                                maxlength="180"
                                required
                                placeholder="Ej. Reunión de seguimiento de avances del proyecto"
                                autocomplete="off"
                                class="{{ $inputClass }} {{ $errors->has('title') ? $inputError : $inputNormal }}"
                                @error('title') aria-invalid="true" @enderror
                            >
                            @error('title')
                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label for="meeting-date" class="{{ $labelClass }}">
                                    Fecha <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="meeting-date"
                                    type="date"
                                    wire:model="meetingDate"
                                    required
                                    class="{{ $inputClass }} {{ $errors->has('meetingDate') ? $inputError : $inputNormal }}"
                                    @error('meetingDate') aria-invalid="true" @enderror
                                >
                                @error('meetingDate')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="meeting-start-time" class="{{ $labelClass }}">Hora de inicio</label>
                                <input
                                    id="meeting-start-time"
                                    type="time"
                                    wire:model="startTime"
                                    class="{{ $inputClass }} {{ $errors->has('startTime') ? $inputError : $inputNormal }}"
                                    @error('startTime') aria-invalid="true" @enderror
                                >
                                @error('startTime')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="meeting-end-time" class="{{ $labelClass }}">Hora fin</label>
                                <input
                                    id="meeting-end-time"
                                    type="time"
                                    wire:model="endTime"
                                    class="{{ $inputClass }} {{ $errors->has('endTime') ? $inputError : $inputNormal }}"
                                    @error('endTime') aria-invalid="true" @enderror
                                >
                                @error('endTime')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="meeting-location" class="{{ $labelClass }}">Lugar o enlace <span class="text-xs font-normal text-[var(--color-glass-text-muted)]">(opcional)</span></label>
                            <input
                                id="meeting-location"
                                type="text"
                                wire:model="locationOrLink"
                                maxlength="180"
                                placeholder="Ej. Sala de reuniones, Planta / Campo, Google Meet..."
                                autocomplete="off"
                                class="{{ $inputClass }} {{ $errors->has('locationOrLink') ? $inputError : $inputNormal }}"
                                @error('locationOrLink') aria-invalid="true" @enderror
                            >
                            @error('locationOrLink')
                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- 2. Asistentes --}}
                <section class="border-t border-[var(--color-glass-border)]/50 pt-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">2</span>
                            <div>
                                <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Asistentes</h4>
                                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Agrega el nombre y el rol o área de cada participante.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-glass-badge variant="primary">{{ count($attendees) }} asistente(s)</x-glass-badge>
                            <x-glass-button variant="outline" size="sm" type="button" wire:click="addAttendee" class="gap-1.5">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Agregar asistente
                            </x-glass-button>
                        </div>
                    </div>

                    @if($attendees === [])
                        <div class="mt-3 rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-5 text-center text-sm text-[var(--color-glass-text-muted)]">
                            No hay asistentes agregados. Usa «Agregar asistente» para agregar el primero.
                        </div>
                    @else
                        <div class="mt-3 space-y-2.5">
                            @foreach($attendees as $index => $attendee)
                                <div wire:key="meeting-attendee-{{ $index }}" class="overflow-hidden rounded-xl border border-[var(--color-glass-border)] bg-white/40">
                                    <div class="flex items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/50 bg-white/30 px-3.5 py-2">
                                        <span class="flex items-center gap-2 text-xs font-semibold text-[var(--color-glass-text)]">
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-[var(--color-glass-primary)]/10 text-[10px] font-bold text-[var(--color-glass-primary)]">{{ $loop->iteration }}</span>
                                            Asistente {{ $loop->iteration }}
                                        </span>
                                        <button
                                            type="button"
                                            wire:click="removeAttendee({{ $index }})"
                                            title="Quitar asistente"
                                            aria-label="Quitar asistente {{ $loop->iteration }}"
                                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[var(--color-glass-text-muted)] transition-colors hover:bg-[#fee2e2] hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="grid gap-3 p-3.5 sm:grid-cols-2">
                                        <div>
                                            <label for="meeting-attendee-name-{{ $index }}" class="{{ $smallLabelClass }}">Nombre</label>
                                            <input
                                                id="meeting-attendee-name-{{ $index }}"
                                                type="text"
                                                wire:model="attendees.{{ $index }}.name"
                                                maxlength="120"
                                                placeholder="Nombre del asistente"
                                                autocomplete="off"
                                                class="{{ $inputClass }} {{ $errors->has("attendees.$index.name") ? $inputError : $inputNormal }} py-2"
                                                @error("attendees.$index.name") aria-invalid="true" @enderror
                                            >
                                            @error("attendees.$index.name")
                                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="meeting-attendee-role-{{ $index }}" class="{{ $smallLabelClass }}">Rol / Área</label>
                                            <input
                                                id="meeting-attendee-role-{{ $index }}"
                                                type="text"
                                                wire:model="attendees.{{ $index }}.role"
                                                maxlength="120"
                                                placeholder="Ej. Compras, Operaciones, Gerencia..."
                                                autocomplete="off"
                                                class="{{ $inputClass }} {{ $errors->has("attendees.$index.role") ? $inputError : $inputNormal }} py-2"
                                                @error("attendees.$index.role") aria-invalid="true" @enderror
                                            >
                                            @error("attendees.$index.role")
                                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- 3. Compromisos --}}
                <section class="border-t border-[var(--color-glass-border)]/50 pt-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">3</span>
                            <div>
                                <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Compromisos y tareas acordadas</h4>
                                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Define cada compromiso, su responsable y fecha límite.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-glass-badge variant="warning">{{ count($actionItems) }} compromiso(s)</x-glass-badge>
                            <x-glass-button variant="outline" size="sm" type="button" wire:click="addActionItem" class="gap-1.5">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Agregar compromiso
                            </x-glass-button>
                        </div>
                    </div>

                    @if($actionItems === [])
                        <div class="mt-3 rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-5 text-center text-sm text-[var(--color-glass-text-muted)]">
                            No hay compromisos agregados. Usa «Agregar compromiso» para registrar el primero.
                        </div>
                    @else
                        <div class="mt-3 space-y-2.5">
                            @foreach($actionItems as $index => $item)
                                <div wire:key="meeting-action-{{ $index }}" class="overflow-hidden rounded-xl border border-[var(--color-glass-border)] bg-white/40">
                                    <div class="flex items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/50 bg-white/30 px-3.5 py-2">
                                        <div class="flex min-w-0 items-center gap-2">
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-[var(--color-glass-warning)]/10 text-[10px] font-bold text-[var(--color-glass-warning)]">{{ $loop->iteration }}</span>
                                            <span class="text-xs font-semibold text-[var(--color-glass-text)]">Compromiso {{ $loop->iteration }}</span>
                                            @if(! empty($item['converted_task_id']))
                                                <x-glass-badge variant="success">Convertido en tarea</x-glass-badge>
                                            @endif
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="removeActionItem({{ $index }})"
                                            title="Quitar compromiso"
                                            aria-label="Quitar compromiso {{ $loop->iteration }}"
                                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[var(--color-glass-text-muted)] transition-colors hover:bg-[#fee2e2] hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="space-y-3 p-3.5">
                                        <div>
                                            <label for="meeting-action-description-{{ $index }}" class="{{ $smallLabelClass }}">
                                                Descripción del compromiso <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                            </label>
                                            <textarea
                                                id="meeting-action-description-{{ $index }}"
                                                wire:model="actionItems.{{ $index }}.description"
                                                rows="2"
                                                maxlength="500"
                                                placeholder="Describe el compromiso o tarea acordada..."
                                                class="{{ $inputClass }} {{ $errors->has("actionItems.$index.description") ? $inputError : $inputNormal }} resize-y py-2"
                                                @error("actionItems.$index.description") aria-invalid="true" @enderror
                                            ></textarea>
                                            @error("actionItems.$index.description")
                                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <div>
                                                <label for="meeting-action-responsible-{{ $index }}" class="{{ $smallLabelClass }}">Responsable</label>
                                                <input
                                                    id="meeting-action-responsible-{{ $index }}"
                                                    type="text"
                                                    wire:model="actionItems.{{ $index }}.responsible"
                                                    maxlength="120"
                                                    placeholder="Nombre o área responsable"
                                                    autocomplete="off"
                                                    class="{{ $inputClass }} {{ $errors->has("actionItems.$index.responsible") ? $inputError : $inputNormal }} py-2"
                                                    @error("actionItems.$index.responsible") aria-invalid="true" @enderror
                                                >
                                                @error("actionItems.$index.responsible")
                                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                                @enderror
                                            </div>

                                            <div>
                                                <label for="meeting-action-due-date-{{ $index }}" class="{{ $smallLabelClass }}">Fecha límite</label>
                                                <input
                                                    id="meeting-action-due-date-{{ $index }}"
                                                    type="date"
                                                    wire:model="actionItems.{{ $index }}.due_date"
                                                    class="{{ $inputClass }} {{ $errors->has("actionItems.$index.due_date") ? $inputError : $inputNormal }} py-2"
                                                    @error("actionItems.$index.due_date") aria-invalid="true" @enderror
                                                >
                                                @error("actionItems.$index.due_date")
                                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- 4. Contenido del acta --}}
                <section class="border-t border-[var(--color-glass-border)]/50 pt-5">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">4</span>
                        <div>
                            <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Contenido del acta</h4>
                            <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Temas tratados, desarrollo de la reunión y acuerdos tomados.</p>
                        </div>
                    </div>

                    <div class="mt-3 grid gap-3 lg:grid-cols-2">
                        <div>
                            <label for="meeting-agenda" class="{{ $smallLabelClass }}">Agenda / Temas</label>
                            <textarea
                                id="meeting-agenda"
                                wire:model="agenda"
                                rows="3"
                                maxlength="10000"
                                placeholder="Temas previstos o tratados en la reunión..."
                                class="{{ $inputClass }} {{ $errors->has('agenda') ? $inputError : $inputNormal }} resize-y"
                                @error('agenda') aria-invalid="true" @enderror
                            ></textarea>
                            @error('agenda')
                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="meeting-agreements" class="{{ $smallLabelClass }}">Acuerdos y decisiones</label>
                            <textarea
                                id="meeting-agreements"
                                wire:model="agreements"
                                rows="3"
                                maxlength="20000"
                                placeholder="Acuerdos, decisiones y conclusiones de la reunión..."
                                class="{{ $inputClass }} {{ $errors->has('agreements') ? $inputError : $inputNormal }} resize-y"
                                @error('agreements') aria-invalid="true" @enderror
                            ></textarea>
                            @error('agreements')
                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="meeting-notes" class="{{ $smallLabelClass }}">Desarrollo / Notas</label>
                            <textarea
                                id="meeting-notes"
                                wire:model="notes"
                                rows="4"
                                maxlength="20000"
                                placeholder="Detalle de la reunión, observaciones y puntos relevantes..."
                                class="{{ $inputClass }} {{ $errors->has('notes') ? $inputError : $inputNormal }} resize-y"
                                @error('notes') aria-invalid="true" @enderror
                            ></textarea>
                            @error('notes')
                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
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
                    form="meeting-minute-form"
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
                    <span wire:loading.remove wire:target="save">{{ $editingMinuteId ? 'Guardar cambios' : 'Crear acta' }}</span>
                    <span wire:loading wire:target="save">Guardando...</span>
                </x-glass-button>
            </x-slot>
        </x-glass-modal>
    </div>

</div>
