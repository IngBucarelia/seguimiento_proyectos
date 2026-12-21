@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-2.5 text-sm text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors placeholder-[var(--color-glass-text-muted)]';
    $compactInputClass = 'w-full rounded-lg border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-3 py-2 text-xs text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
    $labelClass = 'mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]';
    $smallLabelClass = 'mb-1 block text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]';
    $formTotalMinutes = $isNonWorkingDay
        ? 0
        : collect($items)->sum(fn ($item) => max(0, (int) ($item['minutes'] ?? 0)));
    $formTotalHours = round($formTotalMinutes / 60, 2);
    $reportQueryUser = $canFilterByUser ? $selectedUser->id : null;
    $pdfReportQuery = [
        'start_date' => $startDate,
        'end_date' => $endDate,
    ];
    $csvReportQuery = [
        'start' => $startDate,
        'end' => $endDate,
    ];

    if ($reportQueryUser !== null) {
        $pdfReportQuery['user_id'] = $reportQueryUser;
        $csvReportQuery['user_id'] = $reportQueryUser;
    }

    $weekdayShortLabels = [0 => 'Dom', 1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb'];
    $monthShortLabels = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];

    $currentWeekStart = \Illuminate\Support\Carbon::today()->startOfWeek(\Illuminate\Support\Carbon::MONDAY)->toDateString();
    $currentWeekEnd = \Illuminate\Support\Carbon::today()->endOfWeek(\Illuminate\Support\Carbon::SUNDAY)->toDateString();
    $isCurrentWeek = $startDate === $currentWeekStart && $endDate === $currentWeekEnd;

    $noteFields = [
        ['model' => 'yesterdaySummary', 'column' => 'yesterday_summary', 'short' => 'Ayer', 'label' => '¿Qué se hizo ayer?', 'icon' => 'back'],
        ['model' => 'todayPlan', 'column' => 'today_plan', 'short' => 'Plan de hoy', 'label' => '¿Qué se planea hacer hoy?', 'icon' => 'plan'],
        ['model' => 'impediments', 'column' => 'impediments', 'short' => 'Impedimentos', 'label' => 'Impedimentos', 'icon' => 'warning'],
    ];
    $noteIconPaths = [
        'back' => 'M3 10h10a4 4 0 010 8h-1M3 10l4-4m-4 4l4 4',
        'plan' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        'warning' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
    ];

    $kpis = [
        [
            'label' => 'Horas registradas',
            'value' => number_format($weeklyStats['total_hours'], 2).' h',
            'hint' => 'En el periodo',
            'color' => '#2563eb',
            'icon' => 'clock',
        ],
        [
            'label' => 'Días registrados',
            'value' => (string) $weeklyStats['registered_days'],
            'hint' => $weeklyStats['worked_days'].' laborado(s)',
            'color' => '#059669',
            'icon' => 'calendar',
        ],
        [
            'label' => 'No laborados',
            'value' => (string) $weeklyStats['non_working_days'],
            'hint' => 'Festivos o ausencias',
            'color' => '#d97706',
            'icon' => 'sun',
        ],
        [
            'label' => 'Promedio diario',
            'value' => number_format($weeklyStats['average_hours'], 2).' h',
            'hint' => 'Por día laborado',
            'color' => '#7c3aed',
            'icon' => 'chart',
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </span>
                    Módulo de seguimiento
                </div>
                <h1 class="mt-2 text-2xl font-bold leading-tight tracking-tight text-[var(--color-glass-text)] md:text-[28px]">
                    Seguimiento Diario
                </h1>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-[var(--color-glass-text-muted)]">
                    Registra tus actividades, horas trabajadas y el avance de tus proyectos en un solo lugar.
                </p>
            </div>

            <x-glass-button variant="primary" wire:click="openCreateModal" class="shrink-0 gap-2 self-start sm:self-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Registrar Día
            </x-glass-button>
            <x-glass-button variant="success" wire:click="$dispatch('open-ai-generator', { module: 'daily_logs' })" class="shrink-0 gap-2 self-start sm:self-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4M5 7v4l4 4m0-4V4m4 4v12m-4-4h12" />
                </svg>
                ✨ Generar con IA
            </x-glass-button>
            <livewire:ai.module-ai-generator-modal module="daily_logs" />
        </div>
    </div>

    {{-- Selector de periodo --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        <div class="flex flex-col gap-4 p-4 md:p-5 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[var(--color-glass-border)] bg-white/55 text-[var(--color-glass-primary)]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Periodo seleccionado</p>
                    <p class="mt-0.5 text-sm font-bold tracking-tight text-[var(--color-glass-text)]">
                        {{ $rangeStartLabel }}
                        <span class="mx-1 font-medium text-[var(--color-glass-text-muted)]" aria-hidden="true">→</span>
                        {{ $rangeEndLabel }}
                    </p>
                </div>
                @if($isCurrentWeek)
                    <x-glass-badge variant="primary">Semana actual</x-glass-badge>
                @endif
                @if($canFilterByUser)
                    <x-glass-badge variant="neutral">
                        Viendo: {{ $selectedUser->name }}{{ $isViewingOwnLogs ? ' (Tú)' : '' }}
                    </x-glass-badge>
                @endif
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end xl:justify-end">
                <div class="inline-flex items-center gap-0.5 rounded-xl border border-[var(--color-glass-border)] bg-white/45 p-1" role="group" aria-label="Navegación por semana">
                    <button
                        type="button"
                        wire:click="previousWeek"
                        title="Semana anterior"
                        aria-label="Semana anterior"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[var(--color-glass-text-muted)] transition-colors hover:bg-white/80 hover:text-[var(--color-glass-text)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        wire:click="setCurrentWeek"
                        title="Ir a la semana actual"
                        class="inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg px-2.5 text-[11px] font-semibold text-[var(--color-glass-text-muted)] transition-colors hover:bg-white/80 hover:text-[var(--color-glass-text)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                    >
                        Semana actual
                    </button>
                    <button
                        type="button"
                        wire:click="nextWeek"
                        title="Semana siguiente"
                        aria-label="Semana siguiente"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[var(--color-glass-text-muted)] transition-colors hover:bg-white/80 hover:text-[var(--color-glass-text)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>

                <div class="flex flex-wrap items-end gap-2">
                    @if($canFilterByUser)
                        <div class="min-w-[14rem]">
                            <label for="daily-logs-user-filter" class="{{ $smallLabelClass }}">Usuario</label>
                            <select
                                id="daily-logs-user-filter"
                                wire:model.live="selectedUserId"
                                class="{{ $compactInputClass }} {{ $errors->has('selectedUserId') ? $inputError : $inputNormal }}"
                                @error('selectedUserId') aria-invalid="true" @enderror
                            >
                                @foreach($dailyLogUsers as $dailyLogUser)
                                    <option value="{{ $dailyLogUser->id }}">
                                        {{ $dailyLogUser->name }}{{ (int) $dailyLogUser->id === (int) auth()->id() ? ' (Tú)' : '' }}{{ filled($dailyLogUser->job_title) ? ' — '.$dailyLogUser->job_title : '' }}{{ ! $dailyLogUser->is_active ? ' · Desactivado' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('selectedUserId')
                                <p class="mt-1 text-[10px] font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                    <div class="min-w-[8.75rem]">
                        <label for="daily-logs-range-start" class="{{ $smallLabelClass }}">Desde</label>
                        <input
                            id="daily-logs-range-start"
                            type="date"
                            wire:model="startDate"
                            class="{{ $compactInputClass }} {{ $inputNormal }}"
                        >
                    </div>
                    <div class="min-w-[8.75rem]">
                        <label for="daily-logs-range-end" class="{{ $smallLabelClass }}">Hasta</label>
                        <input
                            id="daily-logs-range-end"
                            type="date"
                            wire:model="endDate"
                            class="{{ $compactInputClass }} {{ $inputNormal }}"
                        >
                    </div>
                    <x-glass-button variant="outline" size="sm" type="button" wire:click="applyDateRange" class="h-[34px]">
                        Aplicar
                    </x-glass-button>
                    <a
                        href="{{ route('daily-logs.export', $csvReportQuery) }}"
                        class="inline-flex h-[34px] items-center justify-center gap-2 rounded-xl border border-transparent bg-[var(--color-glass-success)] px-3 py-1.5 text-xs font-medium text-white transition-all duration-200 hover:bg-[#047857] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-success)] focus-visible:ring-offset-2"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Exportar CSV
                    </a>
                    <a
                        href="{{ route('daily-logs-report.generate', $pdfReportQuery) }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex h-[34px] items-center justify-center gap-2 rounded-xl bg-[var(--color-glass-primary)] px-3 py-1.5 text-xs font-medium text-white transition-all duration-200 hover:bg-[#1d4ed8] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] focus-visible:ring-offset-2"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        Vista previa PDF
                    </a>
                    <a
                        href="{{ route('daily-logs-report.generate', [...$pdfReportQuery, 'download' => 1]) }}"
                        class="inline-flex h-[34px] items-center justify-center gap-2 rounded-xl border border-[var(--color-glass-border)] bg-transparent px-3 py-1.5 text-xs font-medium text-[var(--color-glass-text)] transition-all duration-200 hover:bg-[#f8fafc] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] focus-visible:ring-offset-2"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Descargar PDF
                    </a>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 border-t border-[var(--color-glass-border)]/50 bg-white/20 px-4 py-2.5 text-[11px] text-[var(--color-glass-text-muted)] md:px-5">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-1.5 w-1.5 rounded-full bg-[var(--color-glass-success)]"></span>
                {{ $weeklyStats['registered_days'] }} día(s) registrado(s)
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-1.5 w-1.5 rounded-full bg-[var(--color-glass-primary)]"></span>
                {{ $weeklyStats['worked_days'] }} laborado(s)
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-1.5 w-1.5 rounded-full bg-[var(--color-glass-warning)]"></span>
                {{ $weeklyStats['non_working_days'] }} no laborado(s)
            </span>
            <span class="ml-auto font-semibold text-[var(--color-glass-text)]">
                {{ number_format($weeklyStats['total_hours'], 2) }} h acumuladas
            </span>
        </div>
    </x-glass-card>

    {{-- Indicadores --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        <div class="grid grid-cols-2 xl:grid-cols-4">
            @foreach($kpis as $kpi)
                <div class="flex items-center gap-3 border-[var(--color-glass-border)]/50 p-4 md:p-5 {{ $kpiCellBorders[$loop->index] ?? '' }}">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border md:h-10 md:w-10"
                        style="background-color: {{ $kpi['color'] }}1a; border-color: {{ $kpi['color'] }}33; color: {{ $kpi['color'] }};"
                        aria-hidden="true"
                    >
                        @switch($kpi['icon'])
                            @case('clock')
                                <svg class="h-4 w-4 md:h-5 md:w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                @break
                            @case('calendar')
                                <svg class="h-4 w-4 md:h-5 md:w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                @break
                            @case('sun')
                                <svg class="h-4 w-4 md:h-5 md:w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                @break
                            @default
                                <svg class="h-4 w-4 md:h-5 md:w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 002 2z" />
                                </svg>
                        @endswitch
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

    {{-- Listado de registros --}}
    <x-glass-card padding="p-0" class="shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/50 px-5 py-4 md:px-6">
            <div>
                <h2 class="text-sm font-semibold text-[var(--color-glass-text)]">
                    {{ $canFilterByUser && ! $isViewingOwnLogs ? 'Registros de '.$selectedUser->name : 'Registros del periodo' }}
                </h2>
                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                    {{ $canFilterByUser && ! $isViewingOwnLogs ? 'Consulta las actividades, horas y notas registradas por el usuario seleccionado.' : 'Actividades, horas y notas de cada día registrado.' }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <x-glass-badge variant="neutral">{{ $weeklyStats['registered_days'] }} día(s)</x-glass-badge>
                <x-glass-badge variant="primary">{{ number_format($weeklyStats['total_hours'], 2) }} h</x-glass-badge>
            </div>
        </div>

        @if($logs->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-[var(--color-glass-border)] glass-strong" aria-hidden="true">
                    <svg class="h-7 w-7 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-[var(--color-glass-text)]">No hay registros en este rango</h3>
                <p class="mt-1 max-w-sm text-sm text-[var(--color-glass-text-muted)]">
                    {{ $isViewingOwnLogs ? 'Aún no has registrado días dentro del periodo seleccionado. Registra tu primer día para comenzar.' : $selectedUser->name.' no tiene días registrados en el periodo seleccionado.' }}
                </p>
                @if($isViewingOwnLogs)
                    <div class="mt-5">
                        <x-glass-button variant="primary" wire:click="openCreateModal" class="gap-2">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Registrar Día
                        </x-glass-button>
                    </div>
                @endif
            </div>
        @else
            <div class="divide-y divide-[var(--color-glass-border)]/50">
                @foreach($logs as $log)
                    <article wire:key="daily-log-{{ $log->id }}" class="p-5 md:p-6">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="flex min-w-0 items-start gap-3.5">
                                <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl border border-[var(--color-glass-border)] bg-white/60 shadow-sm">
                                    <span class="text-[9px] font-bold uppercase tracking-[0.12em] text-[var(--color-glass-primary)]">
                                        {{ $weekdayShortLabels[$log->date?->dayOfWeek] ?? '' }}
                                    </span>
                                    <span class="text-xl font-bold leading-none tracking-tight text-[var(--color-glass-text)]">
                                        {{ $log->date?->day }}
                                    </span>
                                    <span class="mt-0.5 text-[9px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">
                                        {{ $monthShortLabels[$log->date?->month] ?? '' }}
                                    </span>
                                </div>

                                <div class="min-w-0 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-[15px] font-semibold tracking-tight text-[var(--color-glass-text)]">
                                            {{ $log->date_label }}
                                        </h3>
                                        @if($log->is_non_working_day)
                                            <x-glass-badge variant="warning">No laborado / Festivo</x-glass-badge>
                                        @else
                                            <x-glass-badge variant="success">Normal</x-glass-badge>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[var(--color-glass-text-muted)]">
                                        @if($log->is_non_working_day)
                                            <span>Motivo:</span>
                                            <span class="font-medium text-[var(--color-glass-text)]">{{ $log->non_working_reason ?: 'Sin motivo especificado' }}</span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" />
                                                </svg>
                                                {{ $log->items->count() }} bloque(s)
                                            </span>
                                            <span class="h-1 w-1 rounded-full bg-[var(--color-glass-text-muted)]/50" aria-hidden="true"></span>
                                            <span>{{ $log->total_minutes }} min registrados</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 lg:shrink-0">
                                <div class="flex items-center gap-2.5 rounded-xl border border-[var(--color-glass-border)] bg-white/55 px-3 py-2">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[var(--color-glass-primary)]/10 text-[var(--color-glass-primary)]">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-[9px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Total del día</p>
                                        <p class="text-sm font-bold text-[var(--color-glass-text)]">
                                            {{ number_format($log->total_hours, 2) }} h
                                            <span class="text-[10px] font-medium text-[var(--color-glass-text-muted)]">· {{ $log->total_minutes }} min</span>
                                        </p>
                                    </div>
                                </div>

                                <div class="inline-flex items-center gap-1 rounded-xl border border-[var(--color-glass-border)] bg-white/45 p-1">
                                    <button
                                        type="button"
                                        wire:click="openDetailModal({{ $log->id }})"
                                        title="Ver detalle"
                                        aria-label="Ver detalle del registro del {{ $log->date?->format('d/m/Y') }}"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-[var(--color-glass-text-muted)] transition-colors hover:bg-[#dbeafe] hover:text-[var(--color-glass-primary)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="openEditModal({{ $log->id }})"
                                        title="Editar"
                                        aria-label="Editar registro del {{ $log->date?->format('d/m/Y') }}"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-[var(--color-glass-text-muted)] transition-colors hover:bg-[#fef3c7] hover:text-[var(--color-glass-warning)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-warning)]"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="confirmDeleteLog({{ $log->id }})"
                                        title="Eliminar"
                                        aria-label="Eliminar registro del {{ $log->date?->format('d/m/Y') }}"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-[var(--color-glass-text-muted)] transition-colors hover:bg-[#fee2e2] hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        @if($log->is_non_working_day)
                            <div class="mt-4 flex items-start gap-3 rounded-2xl border border-[rgba(217,119,6,0.25)] bg-[#fef3c7]/45 px-4 py-3.5">
                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#d97706]/10 text-[var(--color-glass-warning)]">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-[var(--color-glass-text)]">Día no laborado / festivo</p>
                                    <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                                        No se registran bloques de actividad. Total del día: 0.00 h.
                                    </p>
                                </div>
                            </div>
                        @elseif($log->items->isEmpty())
                            <div class="mt-4 rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-5 text-center text-sm text-[var(--color-glass-text-muted)]">
                                Sin bloques de actividad registrados.
                            </div>
                        @else
                            <div class="mt-4 overflow-hidden rounded-2xl border border-[var(--color-glass-border)] bg-white/35">
                                @foreach($log->items as $item)
                                    <div class="grid grid-cols-1 gap-2 px-4 py-3 sm:grid-cols-[6.5rem_minmax(0,1fr)_auto] sm:items-center {{ ! $loop->last ? 'border-b border-[var(--color-glass-border)]/50' : '' }}">
                                        <div class="flex items-center gap-2 sm:flex-col sm:items-start sm:gap-0.5">
                                            <span class="inline-flex items-center rounded-md border border-[var(--color-glass-border)] bg-white/70 px-1.5 py-0.5 font-mono text-[11px] font-semibold tabular-nums text-[var(--color-glass-text)]">
                                                {{ $item->start_time ? substr($item->start_time, 0, 5) : '--:--' }}
                                            </span>
                                            <span class="text-[11px] text-[var(--color-glass-text-muted)]">
                                                a {{ $item->end_time ? substr($item->end_time, 0, 5) : '--:--' }}
                                            </span>
                                        </div>

                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @if($item->project)
                                                    <span
                                                        class="inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold tracking-wide"
                                                        style="background-color: {{ $item->project->accent_color }}1a; color: {{ $item->project->accent_color }}; border: 1px solid {{ $item->project->accent_color }}40;"
                                                    >
                                                        {{ $item->project->code }}
                                                    </span>
                                                @endif
                                                @if($item->task)
                                                    <span class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                                                        {{ $item->task->code }} · {{ $item->task->title }}
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="mt-1 text-sm leading-snug text-[var(--color-glass-text)] whitespace-pre-line">{{ $item->activity }}</p>
                                        </div>

                                        <div class="whitespace-nowrap text-left sm:text-right">
                                            <span class="text-sm font-semibold text-[var(--color-glass-text)]">{{ $item->minutes }} min</span>
                                            <span class="ml-1 text-[11px] text-[var(--color-glass-text-muted)]">· {{ number_format($item->hours, 2) }} h</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @php
                            $hasNotes = filled($log->yesterday_summary) || filled($log->today_plan) || filled($log->impediments);
                        @endphp

                        @if($hasNotes)
                            <div class="mt-4 grid gap-2.5 md:grid-cols-3">
                                @foreach($noteFields as $note)
                                    <div class="rounded-xl border border-[var(--color-glass-border)]/70 bg-white/30 px-3.5 py-3">
                                        <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $noteIconPaths[$note['icon']] }}" />
                                            </svg>
                                            {{ $note['short'] }}
                                        </p>
                                        <p class="mt-1 text-xs leading-relaxed text-[var(--color-glass-text)] whitespace-pre-line">
                                            {{ $log->{$note['column']} ?: 'Sin información.' }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </x-glass-card>

    {{-- Modal Ver Detalle del Día --}}
    <div x-data="{ open: $wire.entangle('showDetailModal').live }">
        <x-glass-modal title="Detalle del registro diario" width="max-w-3xl">
            @if($viewingLog)
                <div class="space-y-5">
                    <div class="flex flex-col gap-4 rounded-2xl border border-[var(--color-glass-border)] bg-white/40 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-start gap-3">
                            <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl border border-[var(--color-glass-border)] bg-white/70 shadow-sm">
                                <span class="text-[8px] font-bold uppercase tracking-[0.12em] text-[var(--color-glass-primary)]">
                                    {{ $weekdayShortLabels[$viewingLog->date?->dayOfWeek] ?? '' }}
                                </span>
                                <span class="text-lg font-bold leading-none tracking-tight text-[var(--color-glass-text)]">
                                    {{ $viewingLog->date?->day }}
                                </span>
                                <span class="mt-0.5 text-[8px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">
                                    {{ $monthShortLabels[$viewingLog->date?->month] ?? '' }}
                                </span>
                            </div>
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-base font-bold tracking-tight text-[var(--color-glass-text)]">{{ $viewingLog->date_label }}</h4>
                                    @if($viewingLog->is_non_working_day)
                                        <x-glass-badge variant="warning">No laborado / Festivo</x-glass-badge>
                                    @else
                                        <x-glass-badge variant="success">Normal</x-glass-badge>
                                    @endif
                                </div>
                                @if($viewingLog->is_non_working_day)
                                    <p class="text-xs text-[var(--color-glass-text-muted)]">
                                        Motivo:
                                        <span class="font-medium text-[var(--color-glass-text)]">{{ $viewingLog->non_working_reason ?: 'Sin motivo especificado' }}</span>
                                    </p>
                                @else
                                    <p class="text-xs text-[var(--color-glass-text-muted)]">
                                        {{ $viewingLog->items->count() }} bloque(s) de actividad registrados.
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="text-left sm:text-right">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Total del día</p>
                            <p class="text-xl font-bold tracking-tight text-[var(--color-glass-text)]">{{ number_format($viewingLog->total_hours, 2) }} h</p>
                            <p class="text-[10px] font-medium text-[var(--color-glass-text-muted)]">{{ $viewingLog->total_minutes }} minutos</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3 text-center">
                            <p class="text-lg font-bold text-[var(--color-glass-text)]">{{ $viewingLog->items->count() }}</p>
                            <p class="text-[9px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Bloques</p>
                        </div>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3 text-center">
                            <p class="text-lg font-bold text-[var(--color-glass-text)]">{{ $viewingLog->total_minutes }}</p>
                            <p class="text-[9px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Minutos</p>
                        </div>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3 text-center">
                            <p class="text-lg font-bold text-[var(--color-glass-text)]">{{ number_format($viewingLog->total_hours, 2) }}</p>
                            <p class="text-[9px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Horas</p>
                        </div>
                    </div>

                    @if($viewingLog->is_non_working_day)
                        <div class="flex items-start gap-3 rounded-xl border border-[rgba(217,119,6,0.25)] bg-[#fef3c7]/55 px-4 py-3.5">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#d97706]/10 text-[var(--color-glass-warning)]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                            </span>
                            <p class="text-sm leading-relaxed text-[var(--color-glass-text)]">
                                Día marcado como no laborado / festivo. No se registran bloques de actividad y el total de minutos es 0.
                            </p>
                        </div>
                    @else
                        <div>
                            <h5 class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Bloques de actividad</h5>

                            @if($viewingLog->items->isEmpty())
                                <p class="mt-2 text-sm text-[var(--color-glass-text-muted)]">Sin bloques de actividad registrados.</p>
                            @else
                                <div class="mt-2 space-y-2">
                                    @foreach($viewingLog->items as $item)
                                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/40 p-3.5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--color-glass-text-muted)]">
                                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    {{ $item->start_time ? substr($item->start_time, 0, 5) : '--:--' }}
                                                    –
                                                    {{ $item->end_time ? substr($item->end_time, 0, 5) : '--:--' }}
                                                </span>
                                                <span class="text-xs font-semibold text-[var(--color-glass-text)]">
                                                    {{ $item->minutes }} min · {{ number_format($item->hours, 2) }} h
                                                </span>
                                            </div>

                                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                                @if($item->project)
                                                    <span
                                                        class="inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold tracking-wide"
                                                        style="background-color: {{ $item->project->accent_color }}1a; color: {{ $item->project->accent_color }}; border: 1px solid {{ $item->project->accent_color }}40;"
                                                    >
                                                        {{ $item->project->code }} · {{ $item->project->name }}
                                                    </span>
                                                @endif
                                                @if($item->task)
                                                    <span class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                                                        Tarea {{ $item->task->code }} · {{ $item->task->title }}
                                                    </span>
                                                @endif
                                            </div>

                                            <p class="mt-1.5 text-sm leading-relaxed text-[var(--color-glass-text)] whitespace-pre-line">{{ $item->activity }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <div>
                        <h5 class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Notas del día</h5>
                        <div class="mt-2 space-y-2">
                            @foreach($noteFields as $note)
                                <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                                    <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $noteIconPaths[$note['icon']] }}" />
                                        </svg>
                                        {{ $note['label'] }}
                                    </p>
                                    <p class="mt-1 text-sm leading-relaxed text-[var(--color-glass-text)] whitespace-pre-line">
                                        {{ $viewingLog->{$note['column']} ?: 'Sin información registrada.' }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                <p class="text-sm text-[var(--color-glass-text-muted)]">No se encontró la información del registro diario.</p>
            @endif

            <x-slot name="footer">
                <x-glass-button variant="ghost" type="button" @click="open = false">Cerrar</x-glass-button>
                @if($viewingLog)
                    <x-glass-button
                        variant="primary"
                        type="button"
                        wire:click="openEditModal({{ $viewingLog->id }})"
                        class="gap-2"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Editar registro
                    </x-glass-button>
                @endif
            </x-slot>
        </x-glass-modal>
    </div>

    {{-- Modal Crear / Editar Registro Diario --}}
    <div x-data="{ open: $wire.entangle('showFormModal').live }">
        <x-glass-modal :title="$editingLogId ? 'Editar registro diario' : 'Registrar día'" width="max-w-4xl">
            <form id="daily-log-form" wire:submit="save" class="space-y-6" novalidate>
                {{-- 1. Información del día --}}
                <section>
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">1</span>
                        <div>
                            <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Información del día</h4>
                            <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Selecciona la fecha y define si fue un día laboral.</p>
                        </div>
                    </div>

                    <div class="mt-3 grid gap-3 md:grid-cols-2">
                        <div>
                            <label for="daily-log-date" class="{{ $labelClass }}">
                                Fecha <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="daily-log-date"
                                type="date"
                                wire:model="formDate"
                                required
                                class="{{ $inputClass }} {{ $errors->has('formDate') ? $inputError : $inputNormal }}"
                                @error('formDate') aria-invalid="true" @enderror
                            >
                            @error('formDate')
                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <label for="daily-log-non-working" class="flex cursor-pointer select-none items-start gap-3 rounded-xl border border-[var(--color-glass-border)] bg-white/40 p-3.5 transition-colors hover:bg-white/55">
                            <input
                                id="daily-log-non-working"
                                type="checkbox"
                                wire:model.live="isNonWorkingDay"
                                class="peer sr-only"
                            >
                            <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 rounded-full border border-[var(--color-glass-border)] bg-white/60 transition-colors after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow-sm after:transition-transform peer-checked:bg-[var(--color-glass-warning)] peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-[var(--color-glass-warning)]/50"></span>
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-[var(--color-glass-text)]">Día no laborado / festivo</span>
                                <span class="mt-0.5 block text-xs leading-relaxed text-[var(--color-glass-text-muted)]">Festivos o días sin actividad laboral.</span>
                            </span>
                        </label>
                    </div>

                    @if($isNonWorkingDay)
                        <div class="mt-3 space-y-3 rounded-xl border border-[rgba(217,119,6,0.25)] bg-[#fef3c7]/45 p-4">
                            <div>
                                <label for="daily-log-non-working-reason" class="{{ $labelClass }}">Motivo del día no laborado</label>
                                <input
                                    id="daily-log-non-working-reason"
                                    type="text"
                                    wire:model="nonWorkingReason"
                                    maxlength="180"
                                    placeholder="Ej. Día Festivo Nacional"
                                    class="{{ $inputClass }} {{ $errors->has('nonWorkingReason') ? $inputError : $inputNormal }}"
                                    @error('nonWorkingReason') aria-invalid="true" @enderror
                                >
                                @error('nonWorkingReason')
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <p class="text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                                Los bloques de actividad no se registran y el total de minutos del día será 0.
                            </p>
                        </div>
                    @endif
                </section>

                {{-- 2. Resumen del día --}}
                <section class="border-t border-[var(--color-glass-border)]/50 pt-5">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">2</span>
                        <div>
                            <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Resumen del día</h4>
                            <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Contexto breve de lo realizado y lo planificado.</p>
                        </div>
                    </div>

                    <div class="mt-3 grid gap-3 lg:grid-cols-3">
                        @foreach($noteFields as $note)
                            <div>
                                <label for="daily-log-{{ $note['column'] }}" class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-[var(--color-glass-text)]">
                                    <svg class="h-3.5 w-3.5 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $noteIconPaths[$note['icon']] }}" />
                                    </svg>
                                    {{ $note['label'] }}
                                </label>
                                <textarea
                                    id="daily-log-{{ $note['column'] }}"
                                    wire:model="{{ $note['model'] }}"
                                    rows="3"
                                    placeholder="{{ $note['icon'] === 'back' ? 'Resumen de las actividades de ayer...' : ($note['icon'] === 'plan' ? 'Plan de trabajo para hoy...' : 'Problemas o impedimentos encontrados...') }}"
                                    class="{{ $inputClass }} {{ $errors->has($note['model']) ? $inputError : $inputNormal }} resize-y"
                                    @error($note['model']) aria-invalid="true" @enderror
                                ></textarea>
                                @error($note['model'])
                                    <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </section>

                @if(! $isNonWorkingDay)
                    {{-- 3. Bloques de actividad --}}
                    <section class="border-t border-[var(--color-glass-border)]/50 pt-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex items-start gap-2.5">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/60 text-[11px] font-bold text-[var(--color-glass-text-muted)]">3</span>
                                <div>
                                    <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Bloques de actividad</h4>
                                    <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Registra el tiempo dedicado a cada actividad del día.</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-glass-badge variant="primary">{{ count($items) }} bloque(s)</x-glass-badge>
                                <x-glass-button variant="outline" size="sm" type="button" wire:click="addItem" class="gap-1.5">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    Agregar bloque
                                </x-glass-button>
                            </div>
                        </div>

                        @error('items')
                            <p class="mt-3 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror

                        @if($items === [])
                            <div class="mt-3 rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/30 px-4 py-6 text-center text-sm text-[var(--color-glass-text-muted)]">
                                No hay bloques de actividad. Usa «Agregar bloque» para crear el primero.
                            </div>
                        @else
                            <div class="mt-3 space-y-3">
                                @foreach($items as $key => $item)
                                    <div
                                        wire:key="daily-form-item-{{ $key }}"
                                        class="overflow-hidden rounded-2xl border border-[var(--color-glass-border)] bg-white/45"
                                    >
                                        <div class="flex items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/60 bg-white/35 px-4 py-2.5">
                                            <div class="flex min-w-0 items-center gap-2">
                                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-[var(--color-glass-primary)]/10 text-[11px] font-bold text-[var(--color-glass-primary)]">
                                                    {{ $loop->iteration }}
                                                </span>
                                                <span class="text-xs font-semibold text-[var(--color-glass-text)]">Bloque {{ $loop->iteration }}</span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span class="whitespace-nowrap text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                                                    {{ (int) ($item['minutes'] ?? 0) }} min · {{ number_format(round(((int) ($item['minutes'] ?? 0)) / 60, 2), 2) }} h
                                                </span>
                                                <button
                                                    type="button"
                                                    wire:click="removeItem('{{ $key }}')"
                                                    title="Quitar bloque"
                                                    aria-label="Quitar bloque {{ $loop->iteration }}"
                                                    class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[var(--color-glass-text-muted)] transition-colors hover:bg-[#fee2e2] hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]"
                                                >
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="space-y-3 p-4">
                                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                <div>
                                                    <span class="{{ $smallLabelClass }}">Proyecto</span>
                                                    <select
                                                        wire:model="items.{{ $key }}.project_id"
                                                        aria-label="Proyecto del bloque"
                                                        class="{{ $inputClass }} {{ $errors->has("items.$key.project_id") ? $inputError : $inputNormal }} py-2"
                                                    >
                                                        <option value="">Sin proyecto</option>
                                                        @foreach($projects as $project)
                                                            <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    @error("items.$key.project_id")
                                                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                                    @enderror
                                                </div>

                                                <div>
                                                    <span class="{{ $smallLabelClass }}">Tarea</span>
                                                    <select
                                                        wire:model="items.{{ $key }}.task_id"
                                                        aria-label="Tarea del bloque"
                                                        class="{{ $inputClass }} {{ $errors->has("items.$key.task_id") ? $inputError : $inputNormal }} py-2"
                                                    >
                                                        <option value="">Sin tarea</option>
                                                        @foreach($tasks as $task)
                                                            <option value="{{ $task->id }}">
                                                                [{{ $task->code }}] {{ $task->title }}@if($task->project) · {{ $task->project->code }}@endif
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    @error("items.$key.task_id")
                                                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                                <div>
                                                    <span class="{{ $smallLabelClass }}">Hora inicio</span>
                                                    <input
                                                        type="time"
                                                        wire:model.live.debounce.250ms="items.{{ $key }}.start_time"
                                                        aria-label="Hora de inicio del bloque"
                                                        class="{{ $inputClass }} {{ $errors->has("items.$key.start_time") ? $inputError : $inputNormal }} py-2"
                                                    >
                                                    @error("items.$key.start_time")
                                                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                                    @enderror
                                                </div>

                                                <div>
                                                    <span class="{{ $smallLabelClass }}">Hora fin</span>
                                                    <input
                                                        type="time"
                                                        wire:model.live.debounce.250ms="items.{{ $key }}.end_time"
                                                        aria-label="Hora fin del bloque"
                                                        class="{{ $inputClass }} {{ $errors->has("items.$key.end_time") ? $inputError : $inputNormal }} py-2"
                                                    >
                                                    @error("items.$key.end_time")
                                                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                                    @enderror
                                                </div>

                                                <div>
                                                    <span class="{{ $smallLabelClass }}">Minutos</span>
                                                    <input
                                                        type="number"
                                                        wire:model.live.debounce.250ms="items.{{ $key }}.minutes"
                                                        aria-label="Minutos del bloque"
                                                        min="0"
                                                        max="1440"
                                                        step="1"
                                                        inputmode="numeric"
                                                        class="{{ $inputClass }} {{ $errors->has("items.$key.minutes") ? $inputError : $inputNormal }} py-2"
                                                    >
                                                    @error("items.$key.minutes")
                                                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                                    @enderror
                                                </div>

                                                <div class="flex items-end">
                                                    <button
                                                        type="button"
                                                        wire:click="calculateItemMinutes('{{ $key }}')"
                                                        title="Calcular los minutos desde el horario"
                                                        class="inline-flex h-[42px] w-full items-center justify-center gap-1.5 rounded-xl border border-[var(--color-glass-border)] bg-white/60 px-2 text-center text-[10px] font-semibold leading-tight text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-primary)]/40 hover:bg-[#dbeafe] hover:text-[var(--color-glass-primary)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                                                    >
                                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                        </svg>
                                                        Calcular desde horario
                                                    </button>
                                                </div>
                                            </div>

                                            <div>
                                                <span class="{{ $smallLabelClass }}">Descripción de la actividad</span>
                                                <textarea
                                                    wire:model="items.{{ $key }}.activity"
                                                    aria-label="Descripción de la actividad del bloque"
                                                    rows="2"
                                                    placeholder="Describe la actividad realizada en este bloque..."
                                                    class="{{ $inputClass }} {{ $errors->has("items.$key.activity") ? $inputError : $inputNormal }} resize-y"
                                                    @error("items.$key.activity") aria-invalid="true" @enderror
                                                ></textarea>
                                                @error("items.$key.activity")
                                                    <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-3 flex flex-col gap-1 rounded-2xl border border-[var(--color-glass-primary)]/20 bg-linear-to-r from-[#dbeafe]/80 via-white/60 to-white/40 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-2 text-sm font-semibold text-[var(--color-glass-text)]">
                                <svg class="h-4 w-4 text-[var(--color-glass-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Total estimado del día
                            </div>
                            <div class="flex items-baseline gap-2">
                                <span class="text-xl font-bold tracking-tight text-[var(--color-glass-primary)]">{{ number_format($formTotalHours, 2) }} h</span>
                                <span class="text-xs font-medium text-[var(--color-glass-text-muted)]">({{ $formTotalMinutes }} min)</span>
                            </div>
                        </div>
                    </section>
                @endif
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
                    form="daily-log-form"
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
                    <span wire:loading.remove wire:target="save">{{ $editingLogId ? 'Guardar cambios' : 'Registrar día' }}</span>
                    <span wire:loading wire:target="save">Guardando...</span>
                </x-glass-button>
            </x-slot>
        </x-glass-modal>
    </div>

</div>
