@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-2.5 text-sm text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors placeholder-[var(--color-glass-text-muted)]';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
    $smallLabelClass = 'mb-1 block text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]';
    $labelClass = 'mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]';
    $statusOptions = \App\Models\DeliveryAct::statuses();

    $kpis = [
        [
            'label' => 'Total de actas',
            'value' => $stats['total'],
            'hint' => 'Registradas en el sistema',
            'color' => '#2563eb',
            'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        ],
        [
            'label' => 'Borradores',
            'value' => $stats['draft'],
            'hint' => 'Pendientes de entrega',
            'color' => '#64748b',
            'icon' => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
        ],
        [
            'label' => 'Entregadas',
            'value' => $stats['delivered'],
            'hint' => 'En espera de aceptación',
            'color' => '#0891b2',
            'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'label' => 'Aceptadas',
            'value' => $stats['accepted'],
            'hint' => 'Con aceptación formal',
            'color' => '#059669',
            'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        ],
    ];

    $kpiCellBorders = [
        'border-b border-r xl:border-b-0',
        'border-b xl:border-b-0 xl:border-r',
        'border-r',
        '',
    ];

    $deliverablesCount = fn ($act): int => is_array($act->deliverables) ? count($act->deliverables) : 0;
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </span>
                    Módulo de entregas
                </div>
                <h1 class="mt-2 text-2xl font-bold leading-tight tracking-tight text-[var(--color-glass-text)] md:text-[28px]">
                    Actas de Entrega
                </h1>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-[var(--color-glass-text-muted)]">
                    Documenta entregas, versiones, entregables y la aceptación formal de cada proyecto.
                </p>
            </div>

            <x-glass-button variant="primary" wire:click="openCreateModal" class="shrink-0 gap-2 self-start sm:self-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Nueva Acta de Entrega
            </x-glass-button>
            <x-glass-button variant="success" wire:click="$dispatch('open-ai-generator', { module: 'delivery_acts' })" class="shrink-0 gap-2 self-start sm:self-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4M5 7v4l4 4m0-4V4m4 4v12m-4-4h12" />
                </svg>
                ✨ Generar con IA
            </x-glass-button>
            <livewire:ai.module-ai-generator-modal module="delivery_acts" />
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
                        <p class="text-xs text-[var(--color-glass-text-muted)]">Encuentra actas por código, título, versión, entregador, entregables, proyecto o estado.</p>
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
                <div class="lg:col-span-6">
                    <label for="delivery-search" class="{{ $smallLabelClass }}">Buscar</label>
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
                            id="delivery-search"
                            type="search"
                            wire:model.live.debounce.350ms="search"
                            placeholder="Código, título, versión, entregador o entregables..."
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
                    <label for="delivery-project-filter" class="{{ $smallLabelClass }}">Proyecto</label>
                    <select
                        id="delivery-project-filter"
                        wire:model.live="projectFilter"
                        class="{{ $inputClass }} {{ $inputNormal }} py-2"
                    >
                        <option value="all">Todos los proyectos</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="delivery-status-filter" class="{{ $smallLabelClass }}">Estado</label>
                    <select
                        id="delivery-status-filter"
                        wire:model.live="statusFilter"
                        class="{{ $inputClass }} {{ $inputNormal }} py-2"
                    >
                        <option value="all">Todos los estados</option>
                        @foreach($statusOptions as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </x-glass-card>

    {{-- Listado de actas de entrega --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/50 px-5 py-4 md:px-6">
            <div>
                <h2 class="text-sm font-semibold text-[var(--color-glass-text)]">Actas de entrega registradas</h2>
                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                    @if($hasActiveFilters)
                        Mostrando {{ $acts->total() }} resultado(s) con los filtros aplicados.
                    @else
                        {{ $acts->total() }} acta(s) de entrega registradas.
                    @endif
                </p>
            </div>
            @if($acts->count() > 0)
                <span class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                    Página {{ $acts->currentPage() }} de {{ $acts->lastPage() }}
                </span>
            @endif
        </div>

        @if($acts->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-[var(--color-glass-border)] glass-strong" aria-hidden="true">
                    <svg class="h-7 w-7 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-[var(--color-glass-text)]">No hay actas de entrega para mostrar</h3>
                <p class="mt-1 max-w-sm text-sm text-[var(--color-glass-text-muted)]">
                    @if($hasActiveFilters)
                        No se encontraron actas de entrega que coincidan con los filtros aplicados.
                    @else
                        Aún no hay actas de entrega registradas. Crea la primera para documentar entregables y su aceptación.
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
                            Nueva Acta de Entrega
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
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Fecha de entrega</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Título y versión</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Proyecto</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Entregado / Recibido</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Entregables</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Estado</th>
                            <th scope="col" class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-glass-border)]/40">
                        @foreach($acts as $act)
                            <tr wire:key="delivery-act-{{ $act->id }}" class="transition-colors hover:bg-white/40">
                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <span class="inline-flex items-center rounded-lg border border-[var(--color-glass-primary)]/20 bg-[#dbeafe]/70 px-2.5 py-1 font-mono text-[11px] font-bold tracking-wide text-[var(--color-glass-primary)]">
                                        {{ $act->code }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <p class="text-sm font-semibold text-[var(--color-glass-text)]">{{ $act->delivery_date?->format('d/m/Y') ?? '—' }}</p>
                                    @if($act->status === \App\Models\DeliveryAct::STATUS_ACCEPTED)
                                        <p class="mt-0.5 text-[11px] text-[var(--color-glass-text-muted)]">
                                            Aceptada {{ $act->accepted_at?->format('d/m/Y') ?? 'sin fecha' }}
                                        </p>
                                    @elseif($act->creator)
                                        <p class="mt-0.5 text-[11px] text-[var(--color-glass-text-muted)]">
                                            Registra {{ $act->creator->name }}
                                        </p>
                                    @endif
                                </td>

                                <td class="min-w-[220px] max-w-sm px-5 py-4 align-top">
                                    <p class="text-sm font-semibold leading-snug text-[var(--color-glass-text)]">{{ $act->title }}</p>
                                    @if($act->version_or_milestone)
                                        <p class="mt-1 inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/50 px-2 py-0.5 text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                                            <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5a1.99 1.99 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.99 1.99 0 013 12V7a4 4 0 014-4z" />
                                            </svg>
                                            {{ $act->version_or_milestone }}
                                        </p>
                                    @else
                                        <p class="mt-1 text-[11px] text-[var(--color-glass-text-muted)]">Sin versión o hito</p>
                                    @endif
                                </td>

                                <td class="px-5 py-4 align-top">
                                    @if($act->project)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                            style="background-color: {{ $act->project->accent_color }}1a; color: {{ $act->project->accent_color }}; border: 1px solid {{ $act->project->accent_color }}40;"
                                        >
                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $act->project->accent_color }};"></span>
                                            {{ $act->project->code }} · {{ $act->project->name }}
                                        </span>
                                    @else
                                        <x-glass-badge variant="neutral">Proyecto no disponible</x-glass-badge>
                                    @endif
                                </td>

                                <td class="min-w-[190px] px-5 py-4 align-top">
                                    <p class="text-xs leading-relaxed text-[var(--color-glass-text)]">
                                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Entregado por</span>
                                        <span class="font-medium">{{ $act->delivered_by ?: 'Sin asignar' }}</span>
                                    </p>
                                    <p class="mt-2 text-xs leading-relaxed text-[var(--color-glass-text)]">
                                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Recibido por</span>
                                        <span class="font-medium">{{ $act->received_by ?: 'Sin asignar' }}</span>
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    @php $totalDeliverables = $deliverablesCount($act); @endphp
                                    @if($totalDeliverables > 0)
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 px-1.5 text-[11px] font-bold text-[var(--color-glass-text)]">
                                                {{ $totalDeliverables }}
                                            </span>
                                            <span class="text-[11px] text-[var(--color-glass-text-muted)]">entregable(s)</span>
                                        </div>
                                    @else
                                        <span class="text-xs text-[var(--color-glass-text-muted)]">Sin entregables</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <div class="relative inline-flex items-center">
                                        <select
                                            x-on:change="$wire.updateStatus({{ $act->id }}, $event.target.value)"
                                            wire:loading.attr="disabled"
                                            wire:target="updateStatus"
                                            title="Cambiar estado"
                                            aria-label="Cambiar estado del acta {{ $act->code }}"
                                            class="cursor-pointer appearance-none rounded-full border py-1 pl-2.5 pr-7 text-[11px] font-semibold transition-opacity focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] disabled:cursor-wait disabled:opacity-60"
                                            style="background-color: {{ $act->status_color }}1a; border-color: {{ $act->status_color }}40; color: {{ $act->status_color }};"
                                        >
                                            @foreach($statusOptions as $statusValue => $statusLabel)
                                                <option value="{{ $statusValue }}" @selected($act->status === $statusValue)>{{ $statusLabel }}</option>
                                            @endforeach
                                        </select>
                                        <svg
                                            class="pointer-events-none absolute right-2 h-3 w-3"
                                            style="color: {{ $act->status_color }};"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                            aria-hidden="true"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                    @if($act->status === \App\Models\DeliveryAct::STATUS_ACCEPTED && $act->accepted_at)
                                        <p class="mt-1.5 flex items-center gap-1 text-[10px] text-[var(--color-glass-text-muted)]">
                                            <svg class="h-3 w-3 shrink-0 text-[var(--color-glass-success)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                            {{ $act->accepted_at->format('d/m/Y H:i') }}
                                        </p>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $act->id }})"
                                            title="Ver detalle"
                                            aria-label="Ver detalle del acta de entrega {{ $act->code }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-primary)]/40 hover:bg-[#dbeafe] hover:text-[var(--color-glass-primary)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="openEditModal({{ $act->id }})"
                                            title="Editar"
                                            aria-label="Editar acta de entrega {{ $act->code }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-warning)]/40 hover:bg-[#fef3c7] hover:text-[var(--color-glass-warning)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-warning)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>

                                        <a
                                            href="{{ route('delivery-act.generate', $act) }}"
                                            target="_blank"
                                            rel="noopener"
                                            title="Vista previa PDF"
                                            aria-label="Ver vista previa PDF del acta de entrega {{ $act->code }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[#7c3aed]/40 hover:bg-[#ede9fe] hover:text-[#7c3aed] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7c3aed]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                        </a>

                                        <a
                                            href="{{ route('delivery-act.generate', ['deliveryAct' => $act, 'download' => 1]) }}"
                                            title="Descargar PDF"
                                            aria-label="Descargar PDF del acta de entrega {{ $act->code }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[#059669]/40 hover:bg-[#d1fae5] hover:text-[#059669] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#059669]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                        </a>

                                        <button
                                            type="button"
                                            wire:click="confirmDeleteAct({{ $act->id }})"
                                            title="Eliminar"
                                            aria-label="Eliminar acta de entrega {{ $act->code }}"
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

            @if($acts->hasPages())
                <div class="border-t border-[var(--color-glass-border)]/50 px-5 py-4">
                    {{ $acts->links() }}
                </div>
            @endif
        @endif
    </x-glass-card>

    {{-- Modal Ver Detalle --}}
    <div x-data="{ open: $wire.entangle('showDetailModal').live }">
        <x-glass-modal title="Detalle del acta de entrega" width="max-w-4xl">
            @if($viewingAct)
                @php
                    $detailDeliverables = is_array($viewingAct->deliverables) ? $viewingAct->deliverables : [];
                    $detailStatusColor = $viewingAct->status_color;
                    $detailSections = [
                        [
                            'label' => 'Resumen de la entrega',
                            'value' => $viewingAct->summary,
                            'empty' => 'Sin resumen registrado.',
                            'full' => true,
                        ],
                        [
                            'label' => 'Criterios de aceptación / Pruebas',
                            'value' => $viewingAct->acceptance_criteria,
                            'empty' => 'Sin criterios de aceptación registrados.',
                            'full' => false,
                        ],
                        [
                            'label' => 'Observaciones',
                            'value' => $viewingAct->observations,
                            'empty' => 'Sin observaciones registradas.',
                            'full' => false,
                        ],
                    ];
                @endphp

                <div class="space-y-5">
                    <div class="flex flex-col gap-4 rounded-2xl border border-[var(--color-glass-border)] bg-white/40 p-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-lg border border-[var(--color-glass-primary)]/20 bg-[#dbeafe]/70 px-2.5 py-1 font-mono text-[11px] font-bold tracking-wide text-[var(--color-glass-primary)]">
                                    {{ $viewingAct->code }}
                                </span>

                                @if($viewingAct->project)
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                        style="background-color: {{ $viewingAct->project->accent_color }}1a; color: {{ $viewingAct->project->accent_color }}; border: 1px solid {{ $viewingAct->project->accent_color }}40;"
                                    >
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $viewingAct->project->accent_color }};"></span>
                                        {{ $viewingAct->project->code }} · {{ $viewingAct->project->name }}
                                    </span>
                                @endif

                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold"
                                    style="background-color: {{ $detailStatusColor }}1a; border-color: {{ $detailStatusColor }}40; color: {{ $detailStatusColor }};"
                                >
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $detailStatusColor }};"></span>
                                    {{ $viewingAct->status_label }}
                                </span>
                            </div>

                            <h4 class="text-lg font-bold leading-snug tracking-tight text-[var(--color-glass-text)]">{{ $viewingAct->title }}</h4>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-[var(--color-glass-text-muted)]">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    Entrega: {{ $viewingAct->delivery_date?->format('d/m/Y') ?? '—' }}
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5a1.99 1.99 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.99 1.99 0 013 12V7a4 4 0 014-4z" />
                                    </svg>
                                    Versión / Hito: <span class="font-medium text-[var(--color-glass-text)]">{{ $viewingAct->version_or_milestone ?: 'No especificado' }}</span>
                                </span>
                                @if($viewingAct->creator)
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        Registrada por <span class="font-medium text-[var(--color-glass-text)]">{{ $viewingAct->creator->name }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="shrink-0 rounded-xl border p-3 lg:w-[235px]" style="background-color: {{ $detailStatusColor }}0d; border-color: {{ $detailStatusColor }}33;">
                            @if($viewingAct->status === \App\Models\DeliveryAct::STATUS_ACCEPTED)
                                <div class="flex items-start gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-white" style="background-color: {{ $detailStatusColor }};" aria-hidden="true">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold" style="color: {{ $detailStatusColor }};">Aceptación formal</p>
                                        <p class="mt-0.5 text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                                            @if($viewingAct->accepted_at)
                                                Aceptada el <span class="font-semibold text-[var(--color-glass-text)]">{{ $viewingAct->accepted_at->format('d/m/Y') }}</span> a las <span class="font-semibold text-[var(--color-glass-text)]">{{ $viewingAct->accepted_at->format('H:i') }}</span>
                                            @else
                                                Acta marcada como aceptada.
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            @elseif($viewingAct->status === \App\Models\DeliveryAct::STATUS_DELIVERED)
                                <div class="flex items-start gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-white" style="background-color: {{ $detailStatusColor }};" aria-hidden="true">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold" style="color: {{ $detailStatusColor }};">Pendiente de aceptación</p>
                                        <p class="mt-0.5 text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                                            La entrega fue registrada y está a la espera de la aceptación formal.
                                        </p>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-start gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-white" style="background-color: {{ $detailStatusColor }};" aria-hidden="true">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold" style="color: {{ $detailStatusColor }};">Acta en borrador</p>
                                        <p class="mt-0.5 text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                                            La entrega aún no ha sido marcada como entregada.
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="flex items-start gap-3 rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[var(--color-glass-border)] bg-white/60 text-[var(--color-glass-text-muted)]" aria-hidden="true">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Entregado por</p>
                                <p class="mt-0.5 text-sm font-semibold text-[var(--color-glass-text)]">{{ $viewingAct->delivered_by ?: 'Sin asignar' }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[var(--color-glass-border)] bg-white/60 text-[var(--color-glass-text-muted)]" aria-hidden="true">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Recibido por</p>
                                <p class="mt-0.5 text-sm font-semibold text-[var(--color-glass-text)]">{{ $viewingAct->received_by ?: 'Sin asignar' }}</p>
                            </div>
                        </div>
                    </div>

                    <section>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h5 class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Entregables</h5>
                            <span class="text-[11px] text-[var(--color-glass-text-muted)]">{{ count($detailDeliverables) }} entregable(s)</span>
                        </div>

                        @if($detailDeliverables === [])
                            <p class="mt-2 rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/25 px-3.5 py-4 text-sm text-[var(--color-glass-text-muted)]">
                                Sin entregables registrados en esta acta.
                            </p>
                        @else
                            <div class="mt-2 overflow-x-auto rounded-xl border border-[var(--color-glass-border)] bg-white/35">
                                <table class="min-w-full divide-y divide-[var(--color-glass-border)]/50">
                                    <thead class="bg-white/30">
                                        <tr>
                                            <th scope="col" class="w-10 px-3.5 py-2.5 text-left text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">#</th>
                                            <th scope="col" class="px-3.5 py-2.5 text-left text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Entregable</th>
                                            <th scope="col" class="px-3.5 py-2.5 text-left text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Tipo / Categoría</th>
                                            <th scope="col" class="px-3.5 py-2.5 text-left text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Observación / Detalle</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[var(--color-glass-border)]/40">
                                        @foreach($detailDeliverables as $deliverable)
                                            @continue(! is_array($deliverable))
                                            <tr>
                                                <td class="px-3.5 py-3 align-top text-[11px] font-bold text-[var(--color-glass-text-muted)]">{{ $loop->iteration }}</td>
                                                <td class="min-w-[160px] px-3.5 py-3 align-top text-sm font-medium text-[var(--color-glass-text)]">{{ $deliverable['name'] ?? 'Sin nombre' }}</td>
                                                <td class="px-3.5 py-3 align-top">
                                                    @if(! empty($deliverable['type']))
                                                        <x-glass-badge variant="neutral">{{ $deliverable['type'] }}</x-glass-badge>
                                                    @else
                                                        <span class="text-xs text-[var(--color-glass-text-muted)]">—</span>
                                                    @endif
                                                </td>
                                                <td class="min-w-[160px] px-3.5 py-3 align-top text-xs leading-relaxed text-[var(--color-glass-text-muted)] whitespace-pre-line">{{ ! empty($deliverable['notes']) ? $deliverable['notes'] : 'Sin observación' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>

                    <section class="space-y-2">
                        @foreach($detailSections as $section)
                            <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">{{ $section['label'] }}</p>
                                <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-[var(--color-glass-text)]">{{ filled($section['value']) ? $section['value'] : $section['empty'] }}</p>
                            </div>
                        @endforeach
                    </section>
                </div>
            @else
                <p class="text-sm text-[var(--color-glass-text-muted)]">No se encontró la información del acta de entrega.</p>
            @endif

            <x-slot name="footer">
                <x-glass-button variant="ghost" type="button" @click="open = false">Cerrar</x-glass-button>
                @if($viewingAct)
                    <a
                        href="{{ route('delivery-act.generate', $viewingAct) }}"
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
                        href="{{ route('delivery-act.generate', ['deliveryAct' => $viewingAct, 'download' => 1]) }}"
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
                        wire:click="openEditModal({{ $viewingAct->id }})"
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

    {{-- Modal Crear / Editar Acta de Entrega --}}
    <div x-data="{ open: $wire.entangle('showFormModal').live }">
        <x-glass-modal :title="$editingActId ? 'Editar acta de entrega' : 'Nueva acta de entrega'" width="max-w-4xl">
            <form id="delivery-act-form" wire:submit="save" class="space-y-6" novalidate>
                {{-- 1. Datos generales --}}
                <section>
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">1</span>
                        <div>
                            <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Datos generales de la entrega</h4>
                            <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Código, proyecto, título, fecha, versión, estado y responsables.</p>
                        </div>
                    </div>

                    <div class="mt-3 space-y-3">
                        <div class="grid gap-3 md:grid-cols-2">
                            <div>
                                <label for="delivery-code" class="{{ $labelClass }}">
                                    Código <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="delivery-code"
                                    type="text"
                                    wire:model.blur="code"
                                    x-on:input="$el.value = $el.value.toUpperCase()"
                                    maxlength="30"
                                    required
                                    placeholder="ACT-ENT-2026-0001"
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
                                <label for="delivery-project" class="{{ $labelClass }}">
                                    Proyecto <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                </label>
                                <select
                                    id="delivery-project"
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
                        </div>

                        <div>
                            <label for="delivery-title" class="{{ $labelClass }}">
                                Título de la entrega <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="delivery-title"
                                type="text"
                                wire:model="title"
                                maxlength="180"
                                required
                                placeholder="Ej. Entrega de módulos actualizados y documentación README.md"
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
                                <label for="delivery-date" class="{{ $labelClass }}">
                                    Fecha de entrega <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="delivery-date"
                                    type="date"
                                    wire:model="deliveryDate"
                                    required
                                    class="{{ $inputClass }} {{ $errors->has('deliveryDate') ? $inputError : $inputNormal }}"
                                    @error('deliveryDate') aria-invalid="true" @enderror
                                >
                                @error('deliveryDate')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="delivery-version" class="{{ $labelClass }}">
                                    Versión / Hito <span class="text-xs font-normal text-[var(--color-glass-text-muted)]">(opcional)</span>
                                </label>
                                <input
                                    id="delivery-version"
                                    type="text"
                                    wire:model="versionOrMilestone"
                                    maxlength="80"
                                    placeholder="Ej. v1.0, Sprint 14, Módulo NFC"
                                    autocomplete="off"
                                    class="{{ $inputClass }} {{ $errors->has('versionOrMilestone') ? $inputError : $inputNormal }}"
                                    @error('versionOrMilestone') aria-invalid="true" @enderror
                                >
                                @error('versionOrMilestone')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="delivery-status" class="{{ $labelClass }}">
                                    Estado <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                </label>
                                <select
                                    id="delivery-status"
                                    wire:model="status"
                                    required
                                    aria-describedby="delivery-status-hint"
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

                        <p id="delivery-status-hint" class="flex items-start gap-1.5 rounded-lg border border-[var(--color-glass-border)]/70 bg-white/35 px-3 py-2 text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[var(--color-glass-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Al seleccionar <strong>Aceptada</strong> se registra automáticamente la fecha de aceptación. Si el acta vuelve a <strong>Borrador</strong> o <strong>Entregada</strong>, esa fecha se limpia.
                        </p>

                        <div class="grid gap-3 md:grid-cols-2">
                            <div>
                                <label for="delivery-delivered-by" class="{{ $labelClass }}">Entregado por</label>
                                <input
                                    id="delivery-delivered-by"
                                    type="text"
                                    wire:model="deliveredBy"
                                    maxlength="150"
                                    placeholder="Nombre de quien entrega"
                                    autocomplete="off"
                                    class="{{ $inputClass }} {{ $errors->has('deliveredBy') ? $inputError : $inputNormal }}"
                                    @error('deliveredBy') aria-invalid="true" @enderror
                                >
                                <p class="mt-1 text-[11px] text-[var(--color-glass-text-muted)]">Por defecto se completa con el usuario administrador actual.</p>
                                @error('deliveredBy')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="delivery-received-by" class="{{ $labelClass }}">Recibido por</label>
                                <input
                                    id="delivery-received-by"
                                    type="text"
                                    wire:model="receivedBy"
                                    maxlength="150"
                                    placeholder="Nombre o área de quien recibe"
                                    autocomplete="off"
                                    class="{{ $inputClass }} {{ $errors->has('receivedBy') ? $inputError : $inputNormal }}"
                                    @error('receivedBy') aria-invalid="true" @enderror
                                >
                                @error('receivedBy')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 2. Entregables --}}
                <section class="border-t border-[var(--color-glass-border)]/50 pt-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">2</span>
                            <div>
                                <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Entregables</h4>
                                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Agrega los productos, documentos o componentes incluidos en la entrega.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-glass-badge variant="primary">{{ count($deliverables) }} entregable(s)</x-glass-badge>
                            <x-glass-button variant="outline" size="sm" type="button" wire:click="addDeliverable" class="gap-1.5">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Agregar entregable
                            </x-glass-button>
                        </div>
                    </div>

                    @if($deliverables === [])
                        <div class="mt-3 rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-5 text-center text-sm text-[var(--color-glass-text-muted)]">
                            No hay entregables agregados. Usa «Agregar entregable» para registrar el primero.
                        </div>
                    @else
                        <div class="mt-3 space-y-2.5">
                            @foreach($deliverables as $index => $deliverable)
                                <div wire:key="delivery-deliverable-{{ $index }}" class="overflow-hidden rounded-xl border border-[var(--color-glass-border)] bg-white/40">
                                    <div class="flex items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/50 bg-white/30 px-3.5 py-2">
                                        <span class="flex items-center gap-2 text-xs font-semibold text-[var(--color-glass-text)]">
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-[var(--color-glass-primary)]/10 text-[10px] font-bold text-[var(--color-glass-primary)]">{{ $loop->iteration }}</span>
                                            Entregable {{ $loop->iteration }}
                                        </span>
                                        <button
                                            type="button"
                                            wire:click="removeDeliverable({{ $index }})"
                                            title="Quitar entregable"
                                            aria-label="Quitar entregable {{ $loop->iteration }}"
                                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[var(--color-glass-text-muted)] transition-colors hover:bg-[#fee2e2] hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="space-y-3 p-3.5">
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <div>
                                                <label for="delivery-deliverable-name-{{ $index }}" class="{{ $smallLabelClass }}">
                                                    Nombre del entregable <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                                </label>
                                                <input
                                                    id="delivery-deliverable-name-{{ $index }}"
                                                    type="text"
                                                    wire:model="deliverables.{{ $index }}.name"
                                                    maxlength="150"
                                                    placeholder="Ej. Documentación README.md"
                                                    autocomplete="off"
                                                    class="{{ $inputClass }} {{ $errors->has("deliverables.$index.name") ? $inputError : $inputNormal }} py-2"
                                                    @error("deliverables.$index.name") aria-invalid="true" @enderror
                                                >
                                                @error("deliverables.$index.name")
                                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                                @enderror
                                            </div>

                                            <div>
                                                <label for="delivery-deliverable-type-{{ $index }}" class="{{ $smallLabelClass }}">Tipo / Categoría</label>
                                                <input
                                                    id="delivery-deliverable-type-{{ $index }}"
                                                    type="text"
                                                    wire:model="deliverables.{{ $index }}.type"
                                                    maxlength="100"
                                                    placeholder="Ej. Módulo / Código, Repositorio GitHub, Configuración/BD"
                                                    autocomplete="off"
                                                    class="{{ $inputClass }} {{ $errors->has("deliverables.$index.type") ? $inputError : $inputNormal }} py-2"
                                                    @error("deliverables.$index.type") aria-invalid="true" @enderror
                                                >
                                                @error("deliverables.$index.type")
                                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </div>

                                        <div>
                                            <label for="delivery-deliverable-notes-{{ $index }}" class="{{ $smallLabelClass }}">Observación / Detalle</label>
                                            <textarea
                                                id="delivery-deliverable-notes-{{ $index }}"
                                                wire:model="deliverables.{{ $index }}.notes"
                                                rows="2"
                                                maxlength="500"
                                                placeholder="Detalle del contenido, alcance o ubicación del entregable..."
                                                class="{{ $inputClass }} {{ $errors->has("deliverables.$index.notes") ? $inputError : $inputNormal }} resize-y py-2"
                                                @error("deliverables.$index.notes") aria-invalid="true" @enderror
                                            ></textarea>
                                            @error("deliverables.$index.notes")
                                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- 3. Documentación y aceptación --}}
                <section class="border-t border-[var(--color-glass-border)]/50 pt-5">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">3</span>
                        <div>
                            <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Documentación y aceptación</h4>
                            <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Resumen de la entrega, criterios de aceptación o pruebas realizadas y observaciones adicionales.</p>
                        </div>
                    </div>

                    <div class="mt-3 space-y-3">
                        <div>
                            <label for="delivery-summary" class="{{ $smallLabelClass }}">Resumen de la entrega</label>
                            <textarea
                                id="delivery-summary"
                                wire:model="summary"
                                rows="3"
                                maxlength="10000"
                                placeholder="Describe de forma general el alcance y contenido de la entrega..."
                                class="{{ $inputClass }} {{ $errors->has('summary') ? $inputError : $inputNormal }} resize-y"
                                @error('summary') aria-invalid="true" @enderror
                            ></textarea>
                            @error('summary')
                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-3 lg:grid-cols-2">
                            <div>
                                <label for="delivery-acceptance-criteria" class="{{ $smallLabelClass }}">Criterios de aceptación / Pruebas</label>
                                <textarea
                                    id="delivery-acceptance-criteria"
                                    wire:model="acceptanceCriteria"
                                    rows="4"
                                    maxlength="20000"
                                    placeholder="Criterios, pruebas realizadas o condiciones necesarias para aceptar la entrega..."
                                    class="{{ $inputClass }} {{ $errors->has('acceptanceCriteria') ? $inputError : $inputNormal }} resize-y"
                                    @error('acceptanceCriteria') aria-invalid="true" @enderror
                                ></textarea>
                                @error('acceptanceCriteria')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="delivery-observations" class="{{ $smallLabelClass }}">Observaciones</label>
                                <textarea
                                    id="delivery-observations"
                                    wire:model="observations"
                                    rows="4"
                                    maxlength="20000"
                                    placeholder="Pendientes, restricciones, comentarios o próximos pasos..."
                                    class="{{ $inputClass }} {{ $errors->has('observations') ? $inputError : $inputNormal }} resize-y"
                                    @error('observations') aria-invalid="true" @enderror
                                ></textarea>
                                @error('observations')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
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
                    form="delivery-act-form"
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
                    <span wire:loading.remove wire:target="save">{{ $editingActId ? 'Guardar cambios' : 'Crear acta' }}</span>
                    <span wire:loading wire:target="save">Guardando...</span>
                </x-glass-button>
            </x-slot>
        </x-glass-modal>
    </div>

</div>
