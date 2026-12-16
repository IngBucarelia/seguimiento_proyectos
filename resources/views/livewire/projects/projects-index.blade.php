@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-2.5 text-sm text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors placeholder-[var(--color-glass-text-muted)]';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
    $filterOptions = ['all' => 'Todos'] + $statuses;
    $kpis = [
        ['label' => 'Total de proyectos', 'value' => $stats['total'], 'color' => '#2563eb', 'icon' => 'folder'],
        ['label' => 'Activos', 'value' => $stats['active'], 'color' => '#059669', 'icon' => 'play'],
        ['label' => 'Pausados', 'value' => $stats['paused'], 'color' => '#d97706', 'icon' => 'pause'],
        ['label' => 'Completados', 'value' => $stats['completed'], 'color' => '#7c3aed', 'icon' => 'check'],
    ];
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    {{-- Encabezado --}}
    <div class="glass-strong p-6 rounded-[1.6rem] border border-[var(--color-glass-border)] shadow-[var(--color-glass-shadow-hover)]">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[var(--color-glass-text)] tracking-tight">Proyectos</h1>
                <p class="text-sm text-[var(--color-glass-text-muted)] mt-1">
                    Administra el portafolio de proyectos del sistema: crea, consulta, edita y elimina registros.
                </p>
            </div>
            <x-glass-button variant="primary" wire:click="openCreateModal" class="gap-2 shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Nuevo Proyecto
            </x-glass-button>
            <x-glass-button variant="success" wire:click="$dispatch('open-ai-generator', { module: 'projects' })" class="gap-2 shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4M5 7v4l4 4m0-4V4m4 4v12m-4-4h12" />
                </svg>
                ✨ Generar con IA
            </x-glass-button>
            <livewire:ai.module-ai-generator-modal module="projects" />
        </div>
    </div>

    {{-- Tarjetas KPI --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($kpis as $kpi)
            <x-glass-card padding="p-4" class="shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)] truncate">
                            {{ $kpi['label'] }}
                        </p>
                        <p class="text-2xl sm:text-3xl font-bold text-[var(--color-glass-text)] mt-1">{{ $kpi['value'] }}</p>
                    </div>
                    <div
                        class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center border"
                        style="background-color: {{ $kpi['color'] }}1a; border-color: {{ $kpi['color'] }}33; color: {{ $kpi['color'] }};"
                        aria-hidden="true"
                    >
                        @switch($kpi['icon'])
                            @case('folder')
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                                </svg>
                                @break
                            @case('play')
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                @break
                            @case('pause')
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                @break
                            @default
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                        @endswitch
                    </div>
                </div>
            </x-glass-card>
        @endforeach
    </div>

    {{-- Barra de filtros --}}
    <x-glass-card padding="p-4" class="shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center gap-4">
            <div class="relative flex-1">
                <label for="project-search" class="sr-only">Buscar proyectos</label>
                <svg
                    class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-[var(--color-glass-text-muted)]"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    aria-hidden="true"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                </svg>
                <input
                    id="project-search"
                    type="search"
                    wire:model.live.debounce.350ms="search"
                    placeholder="Buscar por código o nombre..."
                    autocomplete="off"
                    class="{{ $inputClass }} {{ $inputNormal }} pl-10 pr-10"
                >
                @if($search !== '')
                    <button
                        type="button"
                        wire:click="$set('search', '')"
                        class="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1 text-[var(--color-glass-text-muted)] hover:bg-black/5 transition-colors"
                        aria-label="Limpiar búsqueda"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filtrar por estado">
                @foreach($filterOptions as $value => $label)
                    <button
                        type="button"
                        wire:click="setStatusFilter('{{ $value }}')"
                        aria-pressed="{{ $statusFilter === $value ? 'true' : 'false' }}"
                        class="rounded-xl px-3.5 py-2 text-xs font-semibold transition-all duration-200 border {{ $statusFilter === $value ? 'bg-[var(--color-glass-primary)] text-white border-transparent shadow-sm' : 'bg-white/40 text-[var(--color-glass-text-muted)] border-[var(--color-glass-border)] hover:bg-white/70 hover:text-[var(--color-glass-text)]' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>
    </x-glass-card>

    {{-- Listado de proyectos --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        @if($projects->isEmpty())
            <div class="flex flex-col items-center justify-center text-center px-6 py-16">
                <div class="w-14 h-14 rounded-2xl glass-strong flex items-center justify-center border border-[var(--color-glass-border)] mb-4" aria-hidden="true">
                    <svg class="w-7 h-7 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-[var(--color-glass-text)]">No hay proyectos para mostrar</h3>
                <p class="text-sm text-[var(--color-glass-text-muted)] mt-1 max-w-sm">
                    @if($search !== '' || $statusFilter !== 'all')
                        No se encontraron proyectos que coincidan con los filtros aplicados.
                    @else
                        Aún no hay proyectos registrados. Crea el primero para comenzar.
                    @endif
                </p>
                <div class="mt-5">
                    @if($search !== '' || $statusFilter !== 'all')
                        <x-glass-button variant="outline" wire:click="clearFilters">Limpiar filtros</x-glass-button>
                    @else
                        <x-glass-button variant="primary" wire:click="openCreateModal" class="gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo Proyecto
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
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Nombre y descripción</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Estado</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Inicio</th>
                            <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Fin</th>
                            <th scope="col" class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-glass-border)]/40">
                        @foreach($projects as $project)
                            <tr wire:key="project-{{ $project->id }}" class="transition-colors hover:bg-white/40">
                                <td class="px-5 py-4 whitespace-nowrap align-top">
                                    <span
                                        class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-bold tracking-wide"
                                        style="background-color: {{ $project->accent_color }}1a; color: {{ $project->accent_color }}; border: 1px solid {{ $project->accent_color }}40;"
                                    >
                                        {{ $project->code }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 align-top min-w-[220px] max-w-md">
                                    <p class="text-sm font-semibold text-[var(--color-glass-text)]">{{ $project->name }}</p>
                                    <p class="text-xs text-[var(--color-glass-text-muted)] mt-1 line-clamp-2">
                                        {{ $project->description ? \Illuminate\Support\Str::limit($project->description, 110) : 'Sin descripción.' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap align-top">
                                    <x-glass-badge :variant="$project->status_variant">
                                        <span class="mr-1.5 inline-block h-1.5 w-1.5 rounded-full" style="background-color: {{ $project->status_color }};"></span>
                                        {{ $project->status_label }}
                                    </x-glass-badge>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap align-top text-sm text-[var(--color-glass-text-muted)]">
                                    {{ $project->start_date?->format('d/m/Y') ?? '—' }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap align-top text-sm text-[var(--color-glass-text-muted)]">
                                    {{ $project->end_date?->format('d/m/Y') ?? '—' }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap align-top">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="openDetailModal({{ $project->id }})"
                                            title="Ver detalle"
                                            aria-label="Ver detalle de {{ $project->name }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-primary)]/40 hover:bg-[#dbeafe] hover:text-[var(--color-glass-primary)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </button>

                                        <a
                                            href="{{ route('project-report.generate', $project) }}"
                                            target="_blank"
                                            rel="noopener"
                                            title="Vista previa PDF"
                                            aria-label="Ver vista previa PDF del proyecto {{ $project->name }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[#7c3aed]/40 hover:bg-[#ede9fe] hover:text-[#7c3aed] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#7c3aed]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                        </a>

                                        <a
                                            href="{{ route('project-report.generate', ['project' => $project, 'download' => 1]) }}"
                                            title="Descargar PDF"
                                            aria-label="Descargar PDF del proyecto {{ $project->name }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[#059669]/40 hover:bg-[#d1fae5] hover:text-[#059669] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#059669]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                        </a>

                                        <button
                                            type="button"
                                            wire:click="openEditModal({{ $project->id }})"
                                            title="Editar"
                                            aria-label="Editar proyecto {{ $project->name }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-warning)]/40 hover:bg-[#fef3c7] hover:text-[var(--color-glass-warning)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-warning)]"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="confirmDelete({{ $project->id }})"
                                            title="Eliminar"
                                            aria-label="Eliminar proyecto {{ $project->name }}"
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

            @if($projects->hasPages())
                <div class="px-5 py-4 border-t border-[var(--color-glass-border)]/50">
                    {{ $projects->links() }}
                </div>
            @endif
        @endif
    </x-glass-card>

    {{-- Modal Ver Detalle --}}
    <div x-data="{ open: $wire.entangle('showDetailModal').live }">
        <x-glass-modal title="Detalle del proyecto" width="max-w-2xl">
            @if($viewingProject)
                <div class="space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-bold tracking-wide"
                                    style="background-color: {{ $viewingProject->accent_color }}1a; color: {{ $viewingProject->accent_color }}; border: 1px solid {{ $viewingProject->accent_color }}40;"
                                >
                                    {{ $viewingProject->code }}
                                </span>
                                <x-glass-badge :variant="$viewingProject->status_variant">
                                    <span class="mr-1.5 inline-block h-1.5 w-1.5 rounded-full" style="background-color: {{ $viewingProject->status_color }};"></span>
                                    {{ $viewingProject->status_label }}
                                </x-glass-badge>
                            </div>
                            <h4 class="text-xl font-bold text-[var(--color-glass-text)] tracking-tight">{{ $viewingProject->name }}</h4>
                        </div>
                        <span
                            class="inline-block h-3 w-3 rounded-full ring-4 ring-white/70 shrink-0"
                            style="background-color: {{ $viewingProject->accent_color }};"
                            title="Color de acento del proyecto"
                            aria-hidden="true"
                        ></span>
                    </div>

                    <div>
                        <h5 class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)] mb-2">Descripción</h5>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/40 p-4 text-sm text-[var(--color-glass-text)] leading-relaxed whitespace-pre-line">{{ $viewingProject->description ?: 'Sin descripción registrada.' }}</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Fecha de inicio</p>
                            <p class="text-sm font-medium text-[var(--color-glass-text)] mt-1">{{ $viewingProject->start_date?->format('d/m/Y') ?? 'Sin definir' }}</p>
                        </div>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Fecha fin</p>
                            <p class="text-sm font-medium text-[var(--color-glass-text)] mt-1">{{ $viewingProject->end_date?->format('d/m/Y') ?? 'Sin definir' }}</p>
                        </div>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Creado por</p>
                            <p class="text-sm font-medium text-[var(--color-glass-text)] mt-1">{{ $viewingProject->creator?->name ?? 'Sistema' }}</p>
                        </div>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Fecha de creación</p>
                            <p class="text-sm font-medium text-[var(--color-glass-text)] mt-1">{{ $viewingProject->created_at?->format('d/m/Y H:i') ?? '—' }}</p>
                        </div>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Documentos ERS</p>
                            <p class="text-sm font-medium text-[var(--color-glass-text)] mt-1">
                                {{ $viewingProject->requirement_specs_count ?? 0 }} registrado(s)
                                <a href="{{ route('requirements-specs.index', ['project' => $viewingProject->id]) }}" class="ml-1 font-semibold text-[var(--color-glass-primary)] hover:underline">Ver requisitos</a>
                            </p>
                        </div>
                    </div>
                </div>
            @else
                <p class="text-sm text-[var(--color-glass-text-muted)]">No se encontró la información del proyecto.</p>
            @endif

            <x-slot name="footer">
                <x-glass-button variant="ghost" type="button" @click="open = false">Cerrar</x-glass-button>
                @if($viewingProject)
                    <a
                        href="{{ route('project-report.generate', $viewingProject) }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-[var(--color-glass-border)] bg-transparent px-4 py-2 text-sm font-medium text-[var(--color-glass-text)] transition-all duration-200 hover:bg-[#f8fafc] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] focus-visible:ring-offset-2"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        Vista previa PDF
                    </a>
                    <a
                        href="{{ route('project-report.generate', ['project' => $viewingProject, 'download' => 1]) }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-[var(--color-glass-border)] bg-transparent px-4 py-2 text-sm font-medium text-[var(--color-glass-text)] transition-all duration-200 hover:bg-[#f8fafc] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] focus-visible:ring-offset-2"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Descargar PDF
                    </a>
                    <x-glass-button variant="primary" wire:click="openEditModal({{ $viewingProject->id }})" class="gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Editar proyecto
                    </x-glass-button>
                @endif
            </x-slot>
        </x-glass-modal>
    </div>

    {{-- Modal Crear / Editar Proyecto --}}
    <div x-data="{ open: $wire.entangle('showFormModal').live }">
        <x-glass-modal :title="$editingProjectId ? 'Editar proyecto' : 'Nuevo proyecto'" width="max-w-2xl">
            <form id="project-form" wire:submit="save" class="space-y-5" novalidate>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="project-code" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">
                            Código <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="project-code"
                            type="text"
                            wire:model.blur="code"
                            x-on:input="$el.value = $el.value.toUpperCase()"
                            maxlength="15"
                            required
                            placeholder="Ej. PW"
                            autocomplete="off"
                            class="{{ $inputClass }} {{ $errors->has('code') ? $inputError : $inputNormal }} uppercase tracking-wide"
                            @error('code') aria-invalid="true" @enderror
                        >
                        @error('code')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="project-name" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">
                            Nombre <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="project-name"
                            type="text"
                            wire:model="name"
                            maxlength="150"
                            required
                            placeholder="Nombre del proyecto"
                            autocomplete="off"
                            class="{{ $inputClass }} {{ $errors->has('name') ? $inputError : $inputNormal }}"
                            @error('name') aria-invalid="true" @enderror
                        >
                        @error('name')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="project-description" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">
                        Descripción <span class="text-xs font-normal text-[var(--color-glass-text-muted)]">(opcional)</span>
                    </label>
                    <textarea
                        id="project-description"
                        wire:model="description"
                        rows="3"
                        placeholder="Describe el alcance o propósito del proyecto..."
                        class="{{ $inputClass }} {{ $errors->has('description') ? $inputError : $inputNormal }} resize-y"
                        @error('description') aria-invalid="true" @enderror
                    ></textarea>
                    @error('description')
                        <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="project-status" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">
                            Estado <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="project-status"
                            wire:model="status"
                            class="{{ $inputClass }} {{ $errors->has('status') ? $inputError : $inputNormal }}"
                            @error('status') aria-invalid="true" @enderror
                        >
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="project-start-date" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">
                            Fecha de inicio
                        </label>
                        <input
                            id="project-start-date"
                            type="date"
                            wire:model="start_date"
                            class="{{ $inputClass }} {{ $errors->has('start_date') ? $inputError : $inputNormal }}"
                            @error('start_date') aria-invalid="true" @enderror
                        >
                        @error('start_date')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="project-end-date" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">
                            Fecha fin
                        </label>
                        <input
                            id="project-end-date"
                            type="date"
                            wire:model="end_date"
                            class="{{ $inputClass }} {{ $errors->has('end_date') ? $inputError : $inputNormal }}"
                            @error('end_date') aria-invalid="true" @enderror
                        >
                        @error('end_date')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <span class="mb-2 block text-sm font-medium text-[var(--color-glass-text)]">Color de acento</span>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @foreach($colors as $hex => $colorName)
                            <button
                                type="button"
                                wire:click="$set('color', '{{ $hex }}')"
                                aria-label="Seleccionar color {{ $colorName }}"
                                aria-pressed="{{ $color === $hex ? 'true' : 'false' }}"
                                title="{{ $colorName }}"
                                class="flex h-9 w-9 items-center justify-center rounded-full border-2 border-white shadow-sm transition-all duration-200 {{ $color === $hex ? 'ring-2 ring-[var(--color-glass-primary)] ring-offset-2 ring-offset-white/80 scale-105' : 'opacity-85 hover:opacity-100 hover:scale-105' }}"
                                style="background-color: {{ $hex }};"
                            >
                                @if($color === $hex)
                                    <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                    </svg>
                                @endif
                            </button>
                        @endforeach
                        <span class="ml-1 text-xs text-[var(--color-glass-text-muted)]">{{ $colors[$color] ?? 'Personalizado' }}</span>
                    </div>
                    @error('color')
                        <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>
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
                    form="project-form"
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
                    <span wire:loading.remove wire:target="save">{{ $editingProjectId ? 'Guardar cambios' : 'Crear proyecto' }}</span>
                    <span wire:loading wire:target="save">Guardando...</span>
                </x-glass-button>
            </x-slot>
        </x-glass-modal>
    </div>

</div>
