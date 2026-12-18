@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-2.5 text-sm text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors placeholder-[var(--color-glass-text-muted)]';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
    $smallLabelClass = 'mb-1 block text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]';
    $labelClass = 'mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]';

    $kpis = [
        [
            'label' => 'Total documentos ERS',
            'value' => (string) $stats['total'],
            'hint' => 'Registrados en el sistema',
            'color' => '#2563eb',
            'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        ],
        [
            'label' => 'Borrador / En revisión',
            'value' => (string) $stats['draft_review'],
            'hint' => 'Pendientes de aprobación',
            'color' => '#d97706',
            'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'label' => 'Aprobados',
            'value' => (string) $stats['approved'],
            'hint' => 'Documentos vigentes',
            'color' => '#059669',
            'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'label' => 'Requisitos funcionales',
            'value' => (string) $stats['total_functional'],
            'hint' => 'RF documentados en total',
            'color' => '#7c3aed',
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        ],
    ];

    $tabHasErrors = static function (array $prefixes) use ($errors): bool {
        foreach ($errors->keys() as $key) {
            foreach ($prefixes as $prefix) {
                if ($key === $prefix || str_starts_with($key, $prefix.'.')) {
                    return true;
                }
            }
        }

        return false;
    };

    $tab1HasErrors = $tabHasErrors(['code', 'projectId', 'sourceMeetingMinuteId', 'title', 'subtitle', 'version', 'status', 'issueDate', 'organization', 'responsibleArea', 'sourceDocumentLabel', 'projectTeam', 'authorName', 'targetPlatform']);
    $tab2HasErrors = $tabHasErrors(['introductionBackground', 'systemPurpose', 'specificObjectives', 'scopeSummary', 'scopeModules', 'exclusions', 'architectureDescription', 'lifecycleStates', 'generalFunctions']);
    $tab3HasErrors = $tabHasErrors(['userRoles', 'functionalRequirements', 'nonFunctionalRequirements']);
    $tab4HasErrors = $tabHasErrors(['businessRules', 'technicalAnnexEntities']);

    $priorityBadgeClass = static function (?string $priority): string {
        return match ($priority) {
            'Alta' => 'bg-[#fee2e2] text-[#b91c1c] border-[#fecaca]',
            'Baja' => 'bg-[#e2e8f0] text-[#475569] border-[#cbd5e1]',
            default => 'bg-[#fef3c7] text-[#b45309] border-[#fde68a]',
        };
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </span>
                    Especificación de requisitos
                </div>
                <h1 class="mt-2 text-2xl font-bold leading-tight tracking-tight text-[var(--color-glass-text)] md:text-[28px]">
                    Especificación de Requisitos — ERS
                </h1>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-[var(--color-glass-text-muted)]">
                    Documenta, versiona e imprime las especificaciones ERS/SRS de cada sistema: portada, alcance, roles, requisitos funcionales y no funcionales, reglas de negocio y anexo técnico.
                </p>
            </div>

            <x-glass-button variant="primary" wire:click="openCreateModal" class="shrink-0 gap-2 self-start sm:self-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Nuevo Documento ERS
            </x-glass-button>
            <x-glass-button variant="success" wire:click="$dispatch('open-ai-generator', { module: 'requirements_specs' })" class="shrink-0 gap-2 self-start sm:self-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4M5 7v4l4 4m0-4V4m4 4v12m-4-4h12" />
                </svg>
                ✨ Generar con IA
            </x-glass-button>
            <livewire:ai.module-ai-generator-modal module="requirements_specs" />
        </div>
    </div>

    {{-- KPIs --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        <div class="grid grid-cols-2 xl:grid-cols-4">
            @foreach($kpis as $index => $kpi)
                <div class="flex items-center gap-3 border-[var(--color-glass-border)]/50 px-4 py-3.5 md:px-5 {{ ['border-b border-r xl:border-b-0', 'border-b xl:border-b-0 xl:border-r', 'border-r', ''][$index] ?? '' }}">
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
                        <p class="text-xs text-[var(--color-glass-text-muted)]">Busca por código, título, versión o plataforma; filtra por proyecto y estado.</p>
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

            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <div>
                    <label for="spec-search" class="{{ $smallLabelClass }}">Buscar</label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                        </svg>
                        <input
                            id="spec-search"
                            type="search"
                            wire:model.live.debounce.350ms="search"
                            placeholder="Código, título, versión o plataforma..."
                            autocomplete="off"
                            class="{{ $inputClass }} {{ $inputNormal }} py-2 pl-9 pr-9"
                        >
                        @if($search !== '')
                            <button type="button" wire:click="$set('search', '')" class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-lg p-1 text-[var(--color-glass-text-muted)] transition-colors hover:bg-black/5" aria-label="Limpiar búsqueda">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        @endif
                    </div>
                </div>

                <div>
                    <label for="spec-project-filter" class="{{ $smallLabelClass }}">Proyecto</label>
                    <select id="spec-project-filter" wire:model.live="projectFilter" class="{{ $inputClass }} {{ $inputNormal }} py-2">
                        <option value="all">Todos los proyectos</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}">[{{ $project->code }}] {{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="spec-status-filter" class="{{ $smallLabelClass }}">Estado</label>
                    <select id="spec-status-filter" wire:model.live="statusFilter" class="{{ $inputClass }} {{ $inputNormal }} py-2">
                        <option value="all">Todos los estados</option>
                        @foreach($statusOptions as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </x-glass-card>

    {{-- Listado de documentos --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/50 px-5 py-4 md:px-6">
            <div>
                <h2 class="text-sm font-semibold text-[var(--color-glass-text)]">Documentos ERS registrados</h2>
                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                    @if($hasActiveFilters)
                        Mostrando {{ $specs->total() }} resultado(s) con los filtros aplicados.
                    @else
                        {{ $specs->total() }} documento(s) registrados en el sistema.
                    @endif
                </p>
            </div>
            @if($specs->count() > 0)
                <span class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                    Página {{ $specs->currentPage() }} de {{ $specs->lastPage() }}
                </span>
            @endif
        </div>

        @if($specs->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-[var(--color-glass-border)] glass-strong" aria-hidden="true">
                    <svg class="h-7 w-7 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-[var(--color-glass-text)]">No hay documentos ERS para mostrar</h3>
                <p class="mt-1 max-w-sm text-sm text-[var(--color-glass-text-muted)]">
                    @if($hasActiveFilters)
                        No se encontraron documentos que coincidan con los filtros aplicados.
                    @else
                        Aún no hay especificaciones registradas. Crea el primer documento ERS para un proyecto.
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
                            Nuevo Documento ERS
                        </x-glass-button>
                    @endif
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-glass-border)]/60">
                    <thead class="bg-white/30">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Código y versión</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Proyecto</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Título del documento</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Emisión</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Ítems (RF/RNF/RN)</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Estado</th>
                            <th scope="col" class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-glass-border)]/40">
                        @foreach($specs as $spec)
                            <tr wire:key="spec-{{ $spec->id }}" class="transition-colors hover:bg-white/40">
                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <span class="inline-flex items-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 px-2.5 py-1 font-mono text-[11px] font-bold tracking-wide text-[var(--color-glass-text)]">
                                        {{ $spec->code }}
                                    </span>
                                    <span class="ml-1 inline-flex items-center rounded-full bg-[var(--color-glass-primary)]/10 px-2 py-0.5 text-[10px] font-bold text-[var(--color-glass-primary)]">
                                        {{ $spec->version }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 align-top">
                                    @if($spec->project)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                            style="background-color: {{ $spec->project->accent_color }}1a; color: {{ $spec->project->accent_color }}; border: 1px solid {{ $spec->project->accent_color }}40;"
                                        >
                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $spec->project->accent_color }};"></span>
                                            {{ $spec->project->code }} · {{ $spec->project->name }}
                                        </span>
                                    @else
                                        <x-glass-badge variant="neutral">Sin proyecto</x-glass-badge>
                                    @endif
                                </td>

                                <td class="min-w-[240px] max-w-sm px-5 py-4 align-top">
                                    <p class="text-sm font-semibold leading-snug text-[var(--color-glass-text)]">{{ $spec->title }}</p>
                                    <p class="mt-1 text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                                        {{ filled($spec->subtitle) ? \Illuminate\Support\Str::limit((string) $spec->subtitle, 90) : (filled($spec->target_platform) ? $spec->target_platform : 'Sin descripción del documento.') }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top text-xs text-[var(--color-glass-text-muted)]">
                                    {{ $spec->issue_date?->format('d/m/Y') ?? '—' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <div class="flex items-center gap-1.5 text-[11px] font-semibold">
                                        <span class="rounded-md bg-[#dbeafe] px-2 py-0.5 text-[#1d4ed8]" title="Requisitos funcionales">RF {{ $spec->functional_requirements_count }}</span>
                                        <span class="rounded-md bg-[#ede9fe] px-2 py-0.5 text-[#6d28d9]" title="Requisitos no funcionales">RNF {{ $spec->non_functional_requirements_count }}</span>
                                        <span class="rounded-md bg-[#fef3c7] px-2 py-0.5 text-[#b45309]" title="Reglas de negocio">RN {{ $spec->business_rules_count }}</span>
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <x-glass-badge :variant="$spec->status_variant">{{ $spec->status_label }}</x-glass-badge>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 align-top">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" wire:click="openDetailModal({{ $spec->id }})" title="Ver detalle" aria-label="Ver detalle del documento {{ $spec->code }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-primary)]/40 hover:bg-[#dbeafe] hover:text-[var(--color-glass-primary)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </button>

                                        <button type="button" wire:click="openEditModal({{ $spec->id }})" title="Editar" aria-label="Editar documento {{ $spec->code }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-warning)]/40 hover:bg-[#fef3c7] hover:text-[var(--color-glass-warning)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-warning)]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>

                                        <button type="button" wire:click="duplicateSpec({{ $spec->id }})" wire:loading.attr="disabled" wire:target="duplicateSpec" title="Nueva versión / Duplicar" aria-label="Crear nueva versión del documento {{ $spec->code }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[#7c3aed]/40 hover:bg-[#ede9fe] hover:text-[#7c3aed] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7c3aed] disabled:cursor-wait disabled:opacity-60">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h6a2 2 0 012 2v8h-2m-12 0a2 2 0 002 2v2a2 2 0 01-2 2H5a2 2 0 01-2-2v-8a2 2 0 012-2h3" />
                                            </svg>
                                        </button>

                                        <a href="{{ route('requirement-spec.generate', $spec) }}" target="_blank" rel="noopener" title="Vista previa PDF" aria-label="Ver vista previa PDF del documento {{ $spec->code }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-success)]/40 hover:bg-[#d1fae5] hover:text-[var(--color-glass-success)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-success)]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                        </a>

                                        <a href="{{ route('requirement-spec.generate', ['softwareRequirementSpec' => $spec, 'download' => 1]) }}" title="Descargar PDF" aria-label="Descargar PDF del documento {{ $spec->code }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[#7c3aed]/40 hover:bg-[#ede9fe] hover:text-[#7c3aed] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7c3aed]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                        </a>

                                        <button type="button" wire:click="confirmDeleteSpec({{ $spec->id }})" title="Eliminar" aria-label="Eliminar documento {{ $spec->code }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:bg-[#fee2e2] hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]">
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

            @if($specs->hasPages())
                <div class="border-t border-[var(--color-glass-border)]/50 px-5 py-4">
                    {{ $specs->links() }}
                </div>
            @endif
        @endif
    </x-glass-card>

    {{-- Modal Crear / Editar ERS --}}
    <div x-data="{ open: $wire.entangle('showFormModal').live, activeTab: 'portada' }">
        <x-glass-modal :title="$editingSpecId ? 'Editar documento ERS' : 'Nuevo documento ERS'" width="max-w-6xl">
            <form id="ers-form" wire:submit="save" novalidate>
                {{-- Navegación por pestañas --}}
                <div class="mb-5 flex flex-wrap gap-1.5 rounded-2xl border border-[var(--color-glass-border)] bg-white/40 p-1.5" role="tablist" aria-label="Secciones del documento ERS">
                    @php
                        $formTabs = [
                            ['id' => 'portada', 'label' => 'Portada y metadatos', 'hasErrors' => $tab1HasErrors],
                            ['id' => 'contexto', 'label' => 'Contexto y alcance (1–5)', 'hasErrors' => $tab2HasErrors],
                            ['id' => 'requisitos', 'label' => 'Roles y requisitos (6–8)', 'hasErrors' => $tab3HasErrors],
                            ['id' => 'anexo', 'label' => 'Reglas y anexo técnico (9–10)', 'hasErrors' => $tab4HasErrors],
                        ];
                    @endphp
                    @foreach($formTabs as $tab)
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === '{{ $tab['id'] }}'"
                            @click="activeTab = '{{ $tab['id'] }}'"
                            :class="activeTab === '{{ $tab['id'] }}' ? 'bg-[var(--color-glass-primary)] text-white shadow-sm' : 'text-[var(--color-glass-text-muted)] hover:bg-white/70 hover:text-[var(--color-glass-text)]'"
                            class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                        >
                            {{ $tab['label'] }}
                            @if($tab['hasErrors'])
                                <span class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-[var(--color-glass-danger)] px-1 text-[9px] font-bold text-white" title="Hay errores de validación en esta pestaña">!</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                @if($errors->any())
                    <p class="mb-4 flex items-start gap-2 rounded-xl border border-[var(--color-glass-danger)]/30 bg-[#fee2e2]/60 px-3.5 py-2.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>Revisa los campos marcados en las pestañas antes de guardar el documento.</span>
                    </p>
                @endif

                {{-- PESTAÑA 1: Portada y metadatos --}}
                <div x-show="activeTab === 'portada'" x-cloak class="space-y-4">
                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label for="spec-code" class="{{ $labelClass }}">Código <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span></label>
                            <input id="spec-code" type="text" wire:model="code" maxlength="30" required placeholder="ERS-2026-0001" autocomplete="off" class="{{ $inputClass }} {{ $errors->has('code') ? $inputError : $inputNormal }} uppercase" @error('code') aria-invalid="true" @enderror>
                            @error('code') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="spec-project" class="{{ $labelClass }}">Proyecto <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span></label>
                            <select id="spec-project" wire:model.live="projectId" required class="{{ $inputClass }} {{ $errors->has('projectId') ? $inputError : $inputNormal }}" @error('projectId') aria-invalid="true" @enderror>
                                <option value="">Selecciona un proyecto...</option>
                                @foreach($projects as $project)
                                    <option value="{{ $project->id }}">[{{ $project->code }}] {{ $project->name }}</option>
                                @endforeach
                            </select>
                            @error('projectId') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="spec-source-minute" class="{{ $labelClass }}">Acta de reunión origen</label>
                            <select id="spec-source-minute" wire:model.live="sourceMeetingMinuteId" class="{{ $inputClass }} {{ $errors->has('sourceMeetingMinuteId') ? $inputError : $inputNormal }}" @error('sourceMeetingMinuteId') aria-invalid="true" @enderror>
                                <option value="">Sin acta vinculada...</option>
                                @foreach($meetingMinutes as $minute)
                                    <option value="{{ $minute->id }}">{{ $minute->code }} · {{ $minute->title }} ({{ $minute->meeting_date?->format('d/m/Y') }})</option>
                                @endforeach
                            </select>
                            @error('sourceMeetingMinuteId') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="spec-title" class="{{ $labelClass }}">Título del documento <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span></label>
                        <input id="spec-title" type="text" wire:model="title" maxlength="200" required placeholder="Ej. Sistema de Asignaciones de Cosecha — Compra de Fruto" autocomplete="off" class="{{ $inputClass }} {{ $errors->has('title') ? $inputError : $inputNormal }}" @error('title') aria-invalid="true" @enderror>
                        @error('title') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="spec-subtitle" class="{{ $labelClass }}">Subtítulo</label>
                        <input id="spec-subtitle" type="text" wire:model="subtitle" maxlength="220" placeholder="Descripción breve del sistema o documento" autocomplete="off" class="{{ $inputClass }} {{ $errors->has('subtitle') ? $inputError : $inputNormal }}" @error('subtitle') aria-invalid="true" @enderror>
                        @error('subtitle') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label for="spec-version" class="{{ $labelClass }}">Versión <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span></label>
                            <input id="spec-version" type="text" wire:model="version" maxlength="20" required placeholder="V.1.0" autocomplete="off" class="{{ $inputClass }} {{ $errors->has('version') ? $inputError : $inputNormal }}" @error('version') aria-invalid="true" @enderror>
                            @error('version') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="spec-status" class="{{ $labelClass }}">Estado <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span></label>
                            <select id="spec-status" wire:model="status" required class="{{ $inputClass }} {{ $errors->has('status') ? $inputError : $inputNormal }}" @error('status') aria-invalid="true" @enderror>
                                @foreach($statusOptions as $statusValue => $statusLabel)
                                    <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                                @endforeach
                            </select>
                            @error('status') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="spec-issue-date" class="{{ $labelClass }}">Fecha de emisión <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span></label>
                            <input id="spec-issue-date" type="date" wire:model="issueDate" required class="{{ $inputClass }} {{ $errors->has('issueDate') ? $inputError : $inputNormal }}" @error('issueDate') aria-invalid="true" @enderror>
                            @error('issueDate') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="spec-organization" class="{{ $labelClass }}">Organización <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span></label>
                            <input id="spec-organization" type="text" wire:model="organization" maxlength="180" required autocomplete="off" class="{{ $inputClass }} {{ $errors->has('organization') ? $inputError : $inputNormal }}" @error('organization') aria-invalid="true" @enderror>
                            @error('organization') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="spec-responsible-area" class="{{ $labelClass }}">Área responsable <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span></label>
                            <input id="spec-responsible-area" type="text" wire:model="responsibleArea" maxlength="150" required autocomplete="off" class="{{ $inputClass }} {{ $errors->has('responsibleArea') ? $inputError : $inputNormal }}" @error('responsibleArea') aria-invalid="true" @enderror>
                            @error('responsibleArea') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="spec-source-label" class="{{ $labelClass }}">Documento origen</label>
                            <input id="spec-source-label" type="text" wire:model="sourceDocumentLabel" maxlength="200" placeholder="Se autocompleta desde el acta seleccionada" autocomplete="off" class="{{ $inputClass }} {{ $errors->has('sourceDocumentLabel') ? $inputError : $inputNormal }}" @error('sourceDocumentLabel') aria-invalid="true" @enderror>
                            @error('sourceDocumentLabel') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="spec-author" class="{{ $labelClass }}">Autor / Desarrollo</label>
                            <input id="spec-author" type="text" wire:model="authorName" maxlength="180" placeholder="Nombre del autor o equipo de desarrollo" autocomplete="off" class="{{ $inputClass }} {{ $errors->has('authorName') ? $inputError : $inputNormal }}" @error('authorName') aria-invalid="true" @enderror>
                            @error('authorName') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="spec-team" class="{{ $labelClass }}">Equipo de proyecto</label>
                            <input id="spec-team" type="text" wire:model="projectTeam" maxlength="255" placeholder="Integrantes del equipo del proyecto" autocomplete="off" class="{{ $inputClass }} {{ $errors->has('projectTeam') ? $inputError : $inputNormal }}" @error('projectTeam') aria-invalid="true" @enderror>
                            @error('projectTeam') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="spec-platform" class="{{ $labelClass }}">Plataforma objetivo</label>
                            <input id="spec-platform" type="text" wire:model="targetPlatform" maxlength="255" placeholder="Ej. Laravel + PWA + MySQL" autocomplete="off" class="{{ $inputClass }} {{ $errors->has('targetPlatform') ? $inputError : $inputNormal }}" @error('targetPlatform') aria-invalid="true" @enderror>
                            @error('targetPlatform') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- PESTAÑA 2: Contexto y alcance (Secc. 1-5) --}}
                <div x-show="activeTab === 'contexto'" x-cloak class="space-y-5">
                    <div>
                        <label for="spec-introduction" class="{{ $labelClass }}">1. Introducción y antecedentes</label>
                        <textarea id="spec-introduction" wire:model="introductionBackground" rows="5" placeholder="Contexto, situación actual y origen del documento..." class="{{ $inputClass }} {{ $errors->has('introductionBackground') ? $inputError : $inputNormal }} resize-y" @error('introductionBackground') aria-invalid="true" @enderror></textarea>
                        @error('introductionBackground') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="spec-purpose" class="{{ $labelClass }}">2. Propósito del sistema</label>
                        <textarea id="spec-purpose" wire:model="systemPurpose" rows="4" placeholder="Para qué existe el sistema y qué problema resuelve..." class="{{ $inputClass }} {{ $errors->has('systemPurpose') ? $inputError : $inputNormal }} resize-y" @error('systemPurpose') aria-invalid="true" @enderror></textarea>
                        @error('systemPurpose') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <p class="{{ $labelClass }}">Objetivos específicos</p>
                        <div class="space-y-2">
                            @forelse($specificObjectives as $rowKey => $row)
                                <div wire:key="spec-objective-{{ $rowKey }}" class="flex items-start gap-2">
                                    <input type="text" wire:model="specificObjectives.{{ $rowKey }}.value" maxlength="500" placeholder="Objetivo específico..." autocomplete="off" class="{{ $inputClass }} {{ $errors->has('specificObjectives.'.$rowKey.'.value') ? $inputError : $inputNormal }} py-2">
                                    <button type="button" wire:click="removeSpecificObjective({{ $rowKey }})" title="Quitar objetivo" aria-label="Quitar objetivo específico" class="mt-1 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </button>
                                </div>
                                @error('specificObjectives.'.$rowKey.'.value') <p class="text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                            @empty
                                <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-3 text-xs text-[var(--color-glass-text-muted)]">Sin objetivos registrados. Agrega el primero con el botón inferior.</p>
                            @endforelse
                        </div>
                        <button type="button" wire:click="addSpecificObjective" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white/85 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar objetivo
                        </button>
                    </div>

                    <div>
                        <label for="spec-scope-summary" class="{{ $labelClass }}">3. Resumen de alcance</label>
                        <textarea id="spec-scope-summary" wire:model="scopeSummary" rows="3" placeholder="Alcance general del sistema en esta versión..." class="{{ $inputClass }} {{ $errors->has('scopeSummary') ? $inputError : $inputNormal }} resize-y" @error('scopeSummary') aria-invalid="true" @enderror></textarea>
                        @error('scopeSummary') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <p class="{{ $labelClass }}">Módulos de alcance</p>
                        <div class="space-y-2">
                            @forelse($scopeModules as $rowKey => $row)
                                <div wire:key="spec-module-{{ $rowKey }}" class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3">
                                    <div class="flex items-start gap-2">
                                        <div class="grid flex-1 gap-2 sm:grid-cols-3">
                                            <input type="text" wire:model="scopeModules.{{ $rowKey }}.module" maxlength="120" placeholder="Nombre del módulo" autocomplete="off" aria-label="Nombre del módulo" class="{{ $inputClass }} {{ $errors->has('scopeModules.'.$rowKey.'.module') ? $inputError : $inputNormal }} py-2">
                                            <input type="text" wire:model="scopeModules.{{ $rowKey }}.scope_description" maxlength="2000" placeholder="Descripción del alcance del módulo" autocomplete="off" aria-label="Descripción del alcance del módulo" class="{{ $inputClass }} {{ $errors->has('scopeModules.'.$rowKey.'.scope_description') ? $inputError : $inputNormal }} py-2 sm:col-span-2">
                                        </div>
                                        <button type="button" wire:click="removeScopeModule({{ $rowKey }})" title="Quitar módulo" aria-label="Quitar módulo de alcance" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>
                                    @error('scopeModules.'.$rowKey.'.module') <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                                    @error('scopeModules.'.$rowKey.'.scope_description') <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                                </div>
                            @empty
                                <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-3 text-xs text-[var(--color-glass-text-muted)]">Sin módulos de alcance. Agrega el primero con el botón inferior.</p>
                            @endforelse
                        </div>
                        <button type="button" wire:click="addScopeModule" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white/85 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar módulo
                        </button>
                    </div>

                    <div>
                        <p class="{{ $labelClass }}">Exclusiones explícitas</p>
                        <div class="space-y-2">
                            @forelse($exclusions as $rowKey => $row)
                                <div wire:key="spec-exclusion-{{ $rowKey }}" class="flex items-start gap-2">
                                    <input type="text" wire:model="exclusions.{{ $rowKey }}.value" maxlength="500" placeholder="Exclusión explícita del alcance..." autocomplete="off" class="{{ $inputClass }} {{ $errors->has('exclusions.'.$rowKey.'.value') ? $inputError : $inputNormal }} py-2">
                                    <button type="button" wire:click="removeExclusion({{ $rowKey }})" title="Quitar exclusión" aria-label="Quitar exclusión" class="mt-1 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </button>
                                </div>
                                @error('exclusions.'.$rowKey.'.value') <p class="text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                            @empty
                                <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-3 text-xs text-[var(--color-glass-text-muted)]">Sin exclusiones registradas.</p>
                            @endforelse
                        </div>
                        <button type="button" wire:click="addExclusion" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white/85 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar exclusión
                        </button>
                    </div>

                    <div>
                        <label for="spec-architecture" class="{{ $labelClass }}">4. Arquitectura operativa</label>
                        <textarea id="spec-architecture" wire:model="architectureDescription" rows="5" placeholder="Arquitectura, plataforma, capas y despliegue del sistema..." class="{{ $inputClass }} {{ $errors->has('architectureDescription') ? $inputError : $inputNormal }} resize-y" @error('architectureDescription') aria-invalid="true" @enderror></textarea>
                        @error('architectureDescription') <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <p class="{{ $labelClass }}">Estados / ciclo de vida (opcional)</p>
                        <div class="space-y-2">
                            @forelse($lifecycleStates as $rowKey => $row)
                                <div wire:key="spec-lifecycle-{{ $rowKey }}" class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3">
                                    <div class="flex items-start gap-2">
                                        <div class="grid flex-1 gap-2 sm:grid-cols-3">
                                            <input type="text" wire:model="lifecycleStates.{{ $rowKey }}.state" maxlength="120" placeholder="Estado" autocomplete="off" aria-label="Estado del ciclo de vida" class="{{ $inputClass }} {{ $errors->has('lifecycleStates.'.$rowKey.'.state') ? $inputError : $inputNormal }} py-2">
                                            <input type="text" wire:model="lifecycleStates.{{ $rowKey }}.responsible" maxlength="180" placeholder="Responsable" autocomplete="off" aria-label="Responsable del estado" class="{{ $inputClass }} {{ $errors->has('lifecycleStates.'.$rowKey.'.responsible') ? $inputError : $inputNormal }} py-2">
                                            <input type="text" wire:model="lifecycleStates.{{ $rowKey }}.description" maxlength="2000" placeholder="Descripción del estado" autocomplete="off" aria-label="Descripción del estado" class="{{ $inputClass }} {{ $errors->has('lifecycleStates.'.$rowKey.'.description') ? $inputError : $inputNormal }} py-2">
                                        </div>
                                        <button type="button" wire:click="removeLifecycleState({{ $rowKey }})" title="Quitar estado" aria-label="Quitar estado del ciclo de vida" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-3 text-xs text-[var(--color-glass-text-muted)]">Sin tabla de ciclo de vida. Es opcional; agrégala si aplica al sistema.</p>
                            @endforelse
                        </div>
                        <button type="button" wire:click="addLifecycleState" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white/85 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar estado
                        </button>
                    </div>

                    <div>
                        <p class="{{ $labelClass }}">5. Funciones generales</p>
                        <div class="space-y-2">
                            @forelse($generalFunctions as $rowKey => $row)
                                <div wire:key="spec-function-{{ $rowKey }}" class="flex items-start gap-2">
                                    <input type="text" wire:model="generalFunctions.{{ $rowKey }}.value" maxlength="500" placeholder="Función general del sistema..." autocomplete="off" class="{{ $inputClass }} {{ $errors->has('generalFunctions.'.$rowKey.'.value') ? $inputError : $inputNormal }} py-2">
                                    <button type="button" wire:click="removeGeneralFunction({{ $rowKey }})" title="Quitar función" aria-label="Quitar función general" class="mt-1 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </button>
                                </div>
                                @error('generalFunctions.'.$rowKey.'.value') <p class="text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                            @empty
                                <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-3 text-xs text-[var(--color-glass-text-muted)]">Sin funciones generales registradas.</p>
                            @endforelse
                        </div>
                        <button type="button" wire:click="addGeneralFunction" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white/85 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar función
                        </button>
                    </div>
                </div>

                {{-- PESTAÑA 3: Roles y requisitos (Secc. 6-8) --}}
                <div x-show="activeTab === 'requisitos'" x-cloak class="space-y-5">
                    <div>
                        <p class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">6. Roles de usuario</p>
                        <div class="space-y-2">
                            @forelse($userRoles as $rowKey => $row)
                                <div wire:key="spec-role-{{ $rowKey }}" class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3">
                                    <div class="flex items-start gap-2">
                                        <div class="grid flex-1 gap-2 sm:grid-cols-3">
                                            <input type="text" wire:model="userRoles.{{ $rowKey }}.role_name" maxlength="120" placeholder="Nombre del rol" autocomplete="off" aria-label="Nombre del rol" class="{{ $inputClass }} {{ $errors->has('userRoles.'.$rowKey.'.role_name') ? $inputError : $inputNormal }} py-2">
                                            <input type="text" wire:model="userRoles.{{ $rowKey }}.scope_route" maxlength="180" placeholder="Alcance / ruta" autocomplete="off" aria-label="Alcance o ruta del rol" class="{{ $inputClass }} {{ $errors->has('userRoles.'.$rowKey.'.scope_route') ? $inputError : $inputNormal }} py-2">
                                            <input type="text" wire:model="userRoles.{{ $rowKey }}.responsibilities" maxlength="2000" placeholder="Responsabilidades del rol" autocomplete="off" aria-label="Responsabilidades del rol" class="{{ $inputClass }} {{ $errors->has('userRoles.'.$rowKey.'.responsibilities') ? $inputError : $inputNormal }} py-2">
                                        </div>
                                        <button type="button" wire:click="removeUserRole({{ $rowKey }})" title="Quitar rol" aria-label="Quitar rol de usuario" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-3 text-xs text-[var(--color-glass-text-muted)]">Sin roles de usuario. Agrega el primero con el botón inferior.</p>
                            @endforelse
                        </div>
                        <button type="button" wire:click="addUserRole" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white/85 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar rol
                        </button>
                    </div>

                    <div>
                        <p class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">7. Requisitos funcionales (RF)</p>
                        <div class="space-y-2">
                            @forelse($functionalRequirements as $rowKey => $row)
                                <div wire:key="spec-rf-{{ $rowKey }}" class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3">
                                    <div class="flex items-start gap-2">
                                        <div class="grid flex-1 gap-2 sm:grid-cols-12">
                                            <input type="text" wire:model="functionalRequirements.{{ $rowKey }}.code" maxlength="20" placeholder="RF-01" autocomplete="off" aria-label="Código del requisito funcional" class="{{ $inputClass }} {{ $errors->has('functionalRequirements.'.$rowKey.'.code') ? $inputError : $inputNormal }} py-2 uppercase sm:col-span-2">
                                            <input type="text" wire:model="functionalRequirements.{{ $rowKey }}.name" maxlength="180" placeholder="Nombre del requisito" autocomplete="off" aria-label="Nombre del requisito funcional" class="{{ $inputClass }} {{ $errors->has('functionalRequirements.'.$rowKey.'.name') ? $inputError : $inputNormal }} py-2 sm:col-span-4">
                                            <select wire:model="functionalRequirements.{{ $rowKey }}.priority" aria-label="Prioridad del requisito funcional" class="{{ $inputClass }} {{ $errors->has('functionalRequirements.'.$rowKey.'.priority') ? $inputError : $inputNormal }} py-2 sm:col-span-2">
                                                @foreach($priorityOptions as $priorityValue => $priorityLabel)
                                                    <option value="{{ $priorityValue }}">{{ $priorityLabel }}</option>
                                                @endforeach
                                            </select>
                                            <textarea wire:model="functionalRequirements.{{ $rowKey }}.description" rows="2" placeholder="Descripción del requisito funcional" aria-label="Descripción del requisito funcional" class="{{ $inputClass }} {{ $errors->has('functionalRequirements.'.$rowKey.'.description') ? $inputError : $inputNormal }} resize-y py-2 sm:col-span-4"></textarea>
                                        </div>
                                        <button type="button" wire:click="removeFunctionalRequirement({{ $rowKey }})" title="Quitar requisito" aria-label="Quitar requisito funcional" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>
                                    @error('functionalRequirements.'.$rowKey.'.priority') <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                                </div>
                            @empty
                                <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-3 text-xs text-[var(--color-glass-text-muted)]">Sin requisitos funcionales. Agrega el primero con el botón inferior.</p>
                            @endforelse
                        </div>
                        <button type="button" wire:click="addFunctionalRequirement" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white/85 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar requisito funcional
                        </button>
                    </div>

                    <div>
                        <p class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">8. Requisitos no funcionales (RNF)</p>
                        <div class="space-y-2">
                            @forelse($nonFunctionalRequirements as $rowKey => $row)
                                <div wire:key="spec-rnf-{{ $rowKey }}" class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3">
                                    <div class="flex items-start gap-2">
                                        <div class="grid flex-1 gap-2 sm:grid-cols-12">
                                            <input type="text" wire:model="nonFunctionalRequirements.{{ $rowKey }}.code" maxlength="20" placeholder="RNF-01" autocomplete="off" aria-label="Código del requisito no funcional" class="{{ $inputClass }} {{ $errors->has('nonFunctionalRequirements.'.$rowKey.'.code') ? $inputError : $inputNormal }} py-2 uppercase sm:col-span-2">
                                            <input type="text" wire:model="nonFunctionalRequirements.{{ $rowKey }}.name" maxlength="180" placeholder="Nombre del requisito" autocomplete="off" aria-label="Nombre del requisito no funcional" class="{{ $inputClass }} {{ $errors->has('nonFunctionalRequirements.'.$rowKey.'.name') ? $inputError : $inputNormal }} py-2 sm:col-span-4">
                                            <select wire:model="nonFunctionalRequirements.{{ $rowKey }}.priority" aria-label="Prioridad del requisito no funcional" class="{{ $inputClass }} {{ $errors->has('nonFunctionalRequirements.'.$rowKey.'.priority') ? $inputError : $inputNormal }} py-2 sm:col-span-2">
                                                @foreach($priorityOptions as $priorityValue => $priorityLabel)
                                                    <option value="{{ $priorityValue }}">{{ $priorityLabel }}</option>
                                                @endforeach
                                            </select>
                                            <textarea wire:model="nonFunctionalRequirements.{{ $rowKey }}.description" rows="2" placeholder="Descripción del requisito no funcional" aria-label="Descripción del requisito no funcional" class="{{ $inputClass }} {{ $errors->has('nonFunctionalRequirements.'.$rowKey.'.description') ? $inputError : $inputNormal }} resize-y py-2 sm:col-span-4"></textarea>
                                        </div>
                                        <button type="button" wire:click="removeNonFunctionalRequirement({{ $rowKey }})" title="Quitar requisito" aria-label="Quitar requisito no funcional" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>
                                    @error('nonFunctionalRequirements.'.$rowKey.'.priority') <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p> @enderror
                                </div>
                            @empty
                                <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-3 text-xs text-[var(--color-glass-text-muted)]">Sin requisitos no funcionales. Agrega el primero con el botón inferior.</p>
                            @endforelse
                        </div>
                        <button type="button" wire:click="addNonFunctionalRequirement" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white/85 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar requisito no funcional
                        </button>
                    </div>
                </div>

                {{-- PESTAÑA 4: Reglas y anexo técnico (Secc. 9-10) --}}
                <div x-show="activeTab === 'anexo'" x-cloak class="space-y-5">
                    <div>
                        <p class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">9. Reglas de negocio (RN)</p>
                        <div class="space-y-2">
                            @forelse($businessRules as $rowKey => $row)
                                <div wire:key="spec-rn-{{ $rowKey }}" class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3">
                                    <div class="flex items-start gap-2">
                                        <div class="grid flex-1 gap-2 sm:grid-cols-12">
                                            <input type="text" wire:model="businessRules.{{ $rowKey }}.code" maxlength="20" placeholder="RN-01" autocomplete="off" aria-label="Código de la regla de negocio" class="{{ $inputClass }} {{ $errors->has('businessRules.'.$rowKey.'.code') ? $inputError : $inputNormal }} py-2 uppercase sm:col-span-2">
                                            <input type="text" wire:model="businessRules.{{ $rowKey }}.name" maxlength="180" placeholder="Nombre de la regla" autocomplete="off" aria-label="Nombre de la regla de negocio" class="{{ $inputClass }} {{ $errors->has('businessRules.'.$rowKey.'.name') ? $inputError : $inputNormal }} py-2 sm:col-span-4">
                                            <textarea wire:model="businessRules.{{ $rowKey }}.definition" rows="2" placeholder="Definición de la regla de negocio" aria-label="Definición de la regla de negocio" class="{{ $inputClass }} {{ $errors->has('businessRules.'.$rowKey.'.definition') ? $inputError : $inputNormal }} resize-y py-2 sm:col-span-6"></textarea>
                                        </div>
                                        <button type="button" wire:click="removeBusinessRule({{ $rowKey }})" title="Quitar regla" aria-label="Quitar regla de negocio" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-3 text-xs text-[var(--color-glass-text-muted)]">Sin reglas de negocio. Agrega la primera con el botón inferior.</p>
                            @endforelse
                        </div>
                        <button type="button" wire:click="addBusinessRule" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white/85 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar regla de negocio
                        </button>
                    </div>

                    <div>
                        <p class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">10. Anexo técnico — Entidades de datos</p>
                        <div class="space-y-2">
                            @forelse($technicalAnnexEntities as $rowKey => $row)
                                <div wire:key="spec-entity-{{ $rowKey }}" class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3">
                                    <div class="flex items-start gap-2">
                                        <div class="grid flex-1 gap-2 sm:grid-cols-3">
                                            <input type="text" wire:model="technicalAnnexEntities.{{ $rowKey }}.entity" maxlength="120" placeholder="Entidad (tabla)" autocomplete="off" aria-label="Entidad del anexo técnico" class="{{ $inputClass }} {{ $errors->has('technicalAnnexEntities.'.$rowKey.'.entity') ? $inputError : $inputNormal }} py-2">
                                            <input type="text" wire:model="technicalAnnexEntities.{{ $rowKey }}.attributes" maxlength="2000" placeholder="Atributos" autocomplete="off" aria-label="Atributos de la entidad" class="{{ $inputClass }} {{ $errors->has('technicalAnnexEntities.'.$rowKey.'.attributes') ? $inputError : $inputNormal }} py-2">
                                            <input type="text" wire:model="technicalAnnexEntities.{{ $rowKey }}.function" maxlength="2000" placeholder="Función" autocomplete="off" aria-label="Función de la entidad" class="{{ $inputClass }} {{ $errors->has('technicalAnnexEntities.'.$rowKey.'.function') ? $inputError : $inputNormal }} py-2">
                                        </div>
                                        <button type="button" wire:click="removeTechnicalAnnexEntity({{ $rowKey }})" title="Quitar entidad" aria-label="Quitar entidad del anexo técnico" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-3 text-xs text-[var(--color-glass-text-muted)]">Sin entidades en el anexo técnico. Agrega la primera con el botón inferior.</p>
                            @endforelse
                        </div>
                        <button type="button" wire:click="addTechnicalAnnexEntity" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-white/85 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Agregar entidad
                        </button>
                    </div>
                </div>
            </form>

            <x-slot name="footer">
                <x-glass-button variant="ghost" type="button" @click="open = false" wire:loading.attr="disabled" wire:target="save">Cancelar</x-glass-button>
                <x-glass-button variant="primary" type="submit" form="ers-form" wire:loading.attr="disabled" wire:target="save" class="gap-2">
                    <svg wire:loading.remove wire:target="save" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg wire:loading wire:target="save" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="save">{{ $editingSpecId ? 'Guardar cambios' : 'Crear documento' }}</span>
                    <span wire:loading wire:target="save">Guardando...</span>
                </x-glass-button>
            </x-slot>
        </x-glass-modal>
    </div>

    {{-- Modal Ver Detalle --}}
    <div x-data="{ open: $wire.entangle('showDetailModal').live, detailTab: 'portada' }">
        <x-glass-modal :title="$viewingSpec ? 'Detalle ERS · '.$viewingSpec->code.' '.$viewingSpec->version : 'Detalle del documento ERS'" width="max-w-5xl">
            @if($viewingSpec)
                @php
                    $detailTabs = [
                        ['id' => 'portada', 'label' => 'Portada'],
                        ['id' => 's1', 'label' => '1. Introducción'],
                        ['id' => 's2', 'label' => '2. Propósito'],
                        ['id' => 's3', 'label' => '3. Alcance'],
                        ['id' => 's4', 'label' => '4. Arquitectura'],
                        ['id' => 's5', 'label' => '5. Funciones'],
                        ['id' => 's6', 'label' => '6. Roles'],
                        ['id' => 's7', 'label' => '7. RF'],
                        ['id' => 's8', 'label' => '8. RNF'],
                        ['id' => 's9', 'label' => '9. Reglas RN'],
                        ['id' => 's10', 'label' => '10. Anexo'],
                    ];
                    $metaLabel = 'text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]';
                    $metaValue = 'mt-0.5 text-sm font-medium text-[var(--color-glass-text)]';
                    $emptyText = 'rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-3 text-xs text-[var(--color-glass-text-muted)]';
                @endphp

                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold text-[var(--color-glass-text)]">{{ $viewingSpec->code }}</span>
                            <span class="inline-flex items-center rounded-full bg-[var(--color-glass-primary)]/10 px-2 py-0.5 text-[10px] font-bold text-[var(--color-glass-primary)]">{{ $viewingSpec->version }}</span>
                            <x-glass-badge :variant="$viewingSpec->status_variant">{{ $viewingSpec->status_label }}</x-glass-badge>
                        </div>
                        <h3 class="mt-1.5 text-base font-bold leading-snug text-[var(--color-glass-text)]">{{ $viewingSpec->title }}</h3>
                        @if(filled($viewingSpec->subtitle))
                            <p class="mt-0.5 text-xs leading-relaxed text-[var(--color-glass-text-muted)]">{{ $viewingSpec->subtitle }}</p>
                        @endif
                    </div>
                    @if($viewingSpec->project)
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold" style="background-color: {{ $viewingSpec->project->accent_color }}1a; color: {{ $viewingSpec->project->accent_color }}; border: 1px solid {{ $viewingSpec->project->accent_color }}40;">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $viewingSpec->project->accent_color }};"></span>
                            {{ $viewingSpec->project->code }} · {{ $viewingSpec->project->name }}
                        </span>
                    @endif
                </div>

                <div class="mb-5 flex flex-wrap gap-1.5 rounded-2xl border border-[var(--color-glass-border)] bg-white/40 p-1.5" role="tablist" aria-label="Secciones del documento ERS">
                    @foreach($detailTabs as $tab)
                        <button type="button" role="tab" :aria-selected="detailTab === '{{ $tab['id'] }}'" @click="detailTab = '{{ $tab['id'] }}'" :class="detailTab === '{{ $tab['id'] }}' ? 'bg-[var(--color-glass-primary)] text-white shadow-sm' : 'text-[var(--color-glass-text-muted)] hover:bg-white/70 hover:text-[var(--color-glass-text)]'" class="rounded-xl px-2.5 py-1.5 text-[11px] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                            {{ $tab['label'] }}
                        </button>
                    @endforeach
                </div>

                {{-- Portada --}}
                <div x-show="detailTab === 'portada'" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div><p class="{{ $metaLabel }}">Código</p><p class="{{ $metaValue }} font-mono">{{ $viewingSpec->code }}</p></div>
                    <div><p class="{{ $metaLabel }}">Versión</p><p class="{{ $metaValue }}">{{ $viewingSpec->version }}</p></div>
                    <div><p class="{{ $metaLabel }}">Estado</p><p class="mt-1"><x-glass-badge :variant="$viewingSpec->status_variant">{{ $viewingSpec->status_label }}</x-glass-badge></p></div>
                    <div><p class="{{ $metaLabel }}">Fecha de emisión</p><p class="{{ $metaValue }}">{{ $viewingSpec->issue_date?->format('d/m/Y') ?? '—' }}</p></div>
                    <div><p class="{{ $metaLabel }}">Organización</p><p class="{{ $metaValue }}">{{ $viewingSpec->organization }}</p></div>
                    <div><p class="{{ $metaLabel }}">Área responsable</p><p class="{{ $metaValue }}">{{ $viewingSpec->responsible_area }}</p></div>
                    <div><p class="{{ $metaLabel }}">Proyecto</p><p class="{{ $metaValue }}">{{ $viewingSpec->project ? $viewingSpec->project->code.' · '.$viewingSpec->project->name : '—' }}</p></div>
                    <div><p class="{{ $metaLabel }}">Acta de reunión origen</p><p class="{{ $metaValue }}">{{ $viewingSpec->sourceMeetingMinute ? $viewingSpec->sourceMeetingMinute->code.' · '.$viewingSpec->sourceMeetingMinute->title : '—' }}</p></div>
                    <div><p class="{{ $metaLabel }}">Documento origen</p><p class="{{ $metaValue }}">{{ filled($viewingSpec->source_document_label) ? $viewingSpec->source_document_label : '—' }}</p></div>
                    <div><p class="{{ $metaLabel }}">Equipo de proyecto</p><p class="{{ $metaValue }}">{{ filled($viewingSpec->project_team) ? $viewingSpec->project_team : '—' }}</p></div>
                    <div><p class="{{ $metaLabel }}">Autor / Desarrollo</p><p class="{{ $metaValue }}">{{ filled($viewingSpec->author_name) ? $viewingSpec->author_name : '—' }}</p></div>
                    <div><p class="{{ $metaLabel }}">Plataforma objetivo</p><p class="{{ $metaValue }}">{{ filled($viewingSpec->target_platform) ? $viewingSpec->target_platform : '—' }}</p></div>
                    <div><p class="{{ $metaLabel }}">Creado por</p><p class="{{ $metaValue }}">{{ $viewingSpec->creator?->name ?? '—' }}</p></div>
                    <div><p class="{{ $metaLabel }}">Conteos</p><p class="{{ $metaValue }}">RF {{ $viewingSpec->functional_requirements_count }} · RNF {{ $viewingSpec->non_functional_requirements_count }} · RN {{ $viewingSpec->business_rules_count }}</p></div>
                </div>

                {{-- S1 Introducción --}}
                <div x-show="detailTab === 's1'" x-cloak>
                    @if(filled($viewingSpec->introduction_background))
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 px-4 py-3 text-sm leading-relaxed text-[var(--color-glass-text)]">{!! nl2br(e($viewingSpec->introduction_background)) !!}</div>
                    @else
                        <p class="{{ $emptyText }}">Sin contenido registrado en esta sección.</p>
                    @endif
                </div>

                {{-- S2 Propósito y objetivos --}}
                <div x-show="detailTab === 's2'" x-cloak class="space-y-4">
                    @if(filled($viewingSpec->system_purpose))
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 px-4 py-3 text-sm leading-relaxed text-[var(--color-glass-text)]">{!! nl2br(e($viewingSpec->system_purpose)) !!}</div>
                    @endif
                    @if(is_array($viewingSpec->specific_objectives) && $viewingSpec->specific_objectives !== [])
                        <div>
                            <p class="{{ $metaLabel }} mb-2">Objetivos específicos</p>
                            <ul class="list-disc space-y-1 pl-5 text-sm leading-relaxed text-[var(--color-glass-text)]">
                                @foreach($viewingSpec->specific_objectives as $objective)
                                    <li>{{ is_array($objective) ? ($objective['value'] ?? '') : $objective }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @elseif(!filled($viewingSpec->system_purpose))
                        <p class="{{ $emptyText }}">Sin contenido registrado en esta sección.</p>
                    @endif
                </div>

                {{-- S3 Alcance --}}
                <div x-show="detailTab === 's3'" x-cloak class="space-y-4">
                    @if(filled($viewingSpec->scope_summary))
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 px-4 py-3 text-sm leading-relaxed text-[var(--color-glass-text)]">{!! nl2br(e($viewingSpec->scope_summary)) !!}</div>
                    @endif
                    @if(is_array($viewingSpec->scope_modules) && $viewingSpec->scope_modules !== [])
                        <div class="space-y-2">
                            @foreach($viewingSpec->scope_modules as $moduleRow)
                                <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 px-4 py-3">
                                    <p class="text-sm font-semibold text-[var(--color-glass-text)]">{{ $moduleRow['module'] ?? '' }}</p>
                                    <p class="mt-0.5 text-sm leading-relaxed text-[var(--color-glass-text-muted)]">{{ $moduleRow['scope_description'] ?? '' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if(is_array($viewingSpec->exclusions) && $viewingSpec->exclusions !== [])
                        <div>
                            <p class="{{ $metaLabel }} mb-2">Exclusiones explícitas</p>
                            <ul class="list-disc space-y-1 pl-5 text-sm leading-relaxed text-[var(--color-glass-text-muted)]">
                                @foreach($viewingSpec->exclusions as $exclusion)
                                    <li>{{ is_array($exclusion) ? ($exclusion['value'] ?? '') : $exclusion }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @elseif(!filled($viewingSpec->scope_summary) && !(is_array($viewingSpec->scope_modules) && $viewingSpec->scope_modules !== []))
                        <p class="{{ $emptyText }}">Sin contenido registrado en esta sección.</p>
                    @endif
                </div>

                {{-- S4 Arquitectura y ciclo de vida --}}
                <div x-show="detailTab === 's4'" x-cloak class="space-y-4">
                    @if(filled($viewingSpec->architecture_description))
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 px-4 py-3 text-sm leading-relaxed text-[var(--color-glass-text)]">{!! nl2br(e($viewingSpec->architecture_description)) !!}</div>
                    @endif
                    @if(is_array($viewingSpec->lifecycle_states) && $viewingSpec->lifecycle_states !== [])
                        <div class="overflow-x-auto rounded-xl border border-[var(--color-glass-border)]">
                            <table class="min-w-full divide-y divide-[var(--color-glass-border)]/60 text-sm">
                                <thead class="bg-white/40"><tr>
                                    <th class="px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Estado</th>
                                    <th class="px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Responsable</th>
                                    <th class="px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Descripción</th>
                                </tr></thead>
                                <tbody class="divide-y divide-[var(--color-glass-border)]/40">
                                    @foreach($viewingSpec->lifecycle_states as $stateRow)
                                        <tr>
                                            <td class="px-4 py-2.5 font-medium text-[var(--color-glass-text)]">{{ $stateRow['state'] ?? '' }}</td>
                                            <td class="px-4 py-2.5 text-[var(--color-glass-text-muted)]">{{ $stateRow['responsible'] ?? '' }}</td>
                                            <td class="px-4 py-2.5 text-[var(--color-glass-text-muted)]">{{ $stateRow['description'] ?? '' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @elseif(!filled($viewingSpec->architecture_description))
                        <p class="{{ $emptyText }}">Sin contenido registrado en esta sección.</p>
                    @endif
                </div>

                {{-- S5 Funciones generales --}}
                <div x-show="detailTab === 's5'" x-cloak>
                    @if(is_array($viewingSpec->general_functions) && $viewingSpec->general_functions !== [])
                        <ul class="list-disc space-y-1 pl-5 text-sm leading-relaxed text-[var(--color-glass-text)]">
                            @foreach($viewingSpec->general_functions as $function)
                                <li>{{ is_array($function) ? ($function['value'] ?? '') : $function }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="{{ $emptyText }}">Sin contenido registrado en esta sección.</p>
                    @endif
                </div>

                {{-- S6 Roles --}}
                <div x-show="detailTab === 's6'" x-cloak>
                    @if(is_array($viewingSpec->user_roles) && $viewingSpec->user_roles !== [])
                        <div class="space-y-2">
                            @foreach($viewingSpec->user_roles as $roleRow)
                                <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 px-4 py-3">
                                    <div class="flex flex-wrap items-baseline gap-2">
                                        <p class="text-sm font-semibold text-[var(--color-glass-text)]">{{ $roleRow['role_name'] ?? '' }}</p>
                                        @if(filled($roleRow['scope_route'] ?? null))
                                            <span class="text-[11px] font-medium text-[var(--color-glass-primary)]">{{ $roleRow['scope_route'] }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-sm leading-relaxed text-[var(--color-glass-text-muted)]">{{ $roleRow['responsibilities'] ?? '' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="{{ $emptyText }}">Sin contenido registrado en esta sección.</p>
                    @endif
                </div>

                {{-- S7 RF --}}
                <div x-show="detailTab === 's7'" x-cloak>
                    @if(is_array($viewingSpec->functional_requirements) && $viewingSpec->functional_requirements !== [])
                        <div class="space-y-2">
                            @foreach($viewingSpec->functional_requirements as $rf)
                                <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-[11px] font-bold text-[var(--color-glass-primary)]">{{ $rf['code'] ?? '' }}</span>
                                        <span class="text-sm font-semibold text-[var(--color-glass-text)]">{{ $rf['name'] ?? '' }}</span>
                                        <span class="ml-auto inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $priorityBadgeClass($rf['priority'] ?? null) }}">{{ $rf['priority'] ?? '' }}</span>
                                    </div>
                                    <p class="mt-1 text-sm leading-relaxed text-[var(--color-glass-text-muted)]">{{ $rf['description'] ?? '' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="{{ $emptyText }}">Sin requisitos funcionales registrados.</p>
                    @endif
                </div>

                {{-- S8 RNF --}}
                <div x-show="detailTab === 's8'" x-cloak>
                    @if(is_array($viewingSpec->non_functional_requirements) && $viewingSpec->non_functional_requirements !== [])
                        <div class="space-y-2">
                            @foreach($viewingSpec->non_functional_requirements as $rnf)
                                <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-[11px] font-bold text-[#6d28d9]">{{ $rnf['code'] ?? '' }}</span>
                                        <span class="text-sm font-semibold text-[var(--color-glass-text)]">{{ $rnf['name'] ?? '' }}</span>
                                        <span class="ml-auto inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $priorityBadgeClass($rnf['priority'] ?? null) }}">{{ $rnf['priority'] ?? '' }}</span>
                                    </div>
                                    <p class="mt-1 text-sm leading-relaxed text-[var(--color-glass-text-muted)]">{{ $rnf['description'] ?? '' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="{{ $emptyText }}">Sin requisitos no funcionales registrados.</p>
                    @endif
                </div>

                {{-- S9 Reglas de negocio --}}
                <div x-show="detailTab === 's9'" x-cloak>
                    @if(is_array($viewingSpec->business_rules) && $viewingSpec->business_rules !== [])
                        <div class="space-y-2">
                            @foreach($viewingSpec->business_rules as $rule)
                                <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-[11px] font-bold text-[#b45309]">{{ $rule['code'] ?? '' }}</span>
                                        <span class="text-sm font-semibold text-[var(--color-glass-text)]">{{ $rule['name'] ?? '' }}</span>
                                    </div>
                                    <p class="mt-1 text-sm leading-relaxed text-[var(--color-glass-text-muted)]">{{ $rule['definition'] ?? '' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="{{ $emptyText }}">Sin reglas de negocio registradas.</p>
                    @endif
                </div>

                {{-- S10 Anexo técnico --}}
                <div x-show="detailTab === 's10'" x-cloak>
                    @if(is_array($viewingSpec->technical_annex_entities) && $viewingSpec->technical_annex_entities !== [])
                        <div class="overflow-x-auto rounded-xl border border-[var(--color-glass-border)]">
                            <table class="min-w-full divide-y divide-[var(--color-glass-border)]/60 text-sm">
                                <thead class="bg-white/40"><tr>
                                    <th class="px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Entidad</th>
                                    <th class="px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Atributos</th>
                                    <th class="px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Función</th>
                                </tr></thead>
                                <tbody class="divide-y divide-[var(--color-glass-border)]/40">
                                    @foreach($viewingSpec->technical_annex_entities as $entityRow)
                                        <tr>
                                            <td class="px-4 py-2.5 font-mono text-xs font-semibold text-[var(--color-glass-text)]">{{ $entityRow['entity'] ?? '' }}</td>
                                            <td class="px-4 py-2.5 text-[var(--color-glass-text-muted)]">{{ $entityRow['attributes'] ?? '' }}</td>
                                            <td class="px-4 py-2.5 text-[var(--color-glass-text-muted)]">{{ $entityRow['function'] ?? '' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="{{ $emptyText }}">Sin entidades en el anexo técnico.</p>
                    @endif
                </div>
            @endif

            <x-slot name="footer">
                <x-glass-button variant="ghost" type="button" @click="open = false">Cerrar</x-glass-button>
                @if($viewingSpec)
                    <x-glass-button variant="outline" type="button" wire:click="duplicateSpec({{ $viewingSpec->id }})" wire:loading.attr="disabled" wire:target="duplicateSpec" class="gap-2">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h6a2 2 0 012 2v8h-2m-12 0a2 2 0 002 2v2a2 2 0 01-2 2H5a2 2 0 01-2-2v-8a2 2 0 012-2h3" /></svg>
                        Crear nueva versión
                    </x-glass-button>
                    <x-glass-button variant="outline" type="button" wire:click="openEditModal({{ $viewingSpec->id }})" class="gap-2">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                        Editar
                    </x-glass-button>
                    <a href="{{ route('requirement-spec.generate', $viewingSpec) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-[var(--color-glass-primary)] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[var(--color-glass-primary)]/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                        Vista previa PDF
                    </a>
                    <a href="{{ route('requirement-spec.generate', ['softwareRequirementSpec' => $viewingSpec, 'download' => 1]) }}" class="inline-flex items-center gap-2 rounded-xl border border-[var(--color-glass-border)] bg-transparent px-4 py-2.5 text-sm font-semibold text-[var(--color-glass-text)] transition-colors hover:bg-[#f8fafc] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                        Descargar PDF
                    </a>
                @endif
            </x-slot>
        </x-glass-modal>
    </div>
</div>
