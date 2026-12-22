@php
    $canAccessModules = auth()->user()?->hasAnyRole(['admin', 'colaborador']) ?? false;
    $todayEs = $today->copy()->locale('es');
    $weekStartEs = $weekStart->copy()->locale('es');
    $weekEndEs = $weekEnd->copy()->locale('es');
    $monthEs = $monthStart->copy()->locale('es');
@endphp

<div class="space-y-6 pb-24">
    {{-- Cabecera ejecutiva --}}
    <header class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <div class="inline-flex items-center gap-2 rounded-full border border-[var(--color-glass-border)] bg-[var(--color-glass-surface)] px-3 py-1 text-xs font-medium text-[var(--color-glass-text-muted)] shadow-sm backdrop-blur-md">
                <span class="h-1.5 w-1.5 rounded-full bg-[var(--color-glass-primary)]" aria-hidden="true"></span>
                <span>Semana {{ $weekStartEs->translatedFormat('j M') }} – {{ $weekEndEs->translatedFormat('j M Y') }}</span>
            </div>
            <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-[var(--color-glass-text)] md:text-3xl">
                Dashboard Ejecutivo
            </h1>
            <p class="mt-1 text-sm text-[var(--color-glass-text-muted)]">
                Resumen general del {{ ucfirst($todayEs->translatedFormat('l j \d\e F \d\e Y')) }}
            </p>
        </div>

        @if($canAccessModules)
            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="{{ route('projects.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-[var(--color-glass-border)] bg-[var(--color-glass-surface-strong)] px-4 py-2.5 text-sm font-medium text-[var(--color-glass-text)] shadow-sm backdrop-blur-md transition-colors hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-glass-primary)]"
                >
                    <svg class="h-4 w-4 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                    </svg>
                    Ver proyectos
                </a>
                <a
                    href="{{ route('daily-logs.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-[var(--color-glass-primary)] px-4 py-2.5 text-sm font-semibold text-white shadow-[0_8px_20px_-6px_rgba(37,99,235,0.45)] transition-colors hover:bg-[#1d4ed8] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-glass-primary)]"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Registrar horas
                </a>
            </div>
        @endif
    </header>

    {{-- Fila 1: KPIs principales --}}
    <section aria-label="Indicadores principales" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 items-stretch">
        {{-- KPI: Proyectos --}}
        <x-glass-card class="h-full" padding="p-5">
            <article class="flex h-full flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[var(--color-glass-text-muted)]">
                            Proyectos
                        </p>
                        <div class="mt-2 flex items-baseline gap-1.5">
                            <span class="text-3xl font-bold tracking-tight tabular-nums text-[var(--color-glass-text)]">
                                {{ $summary['active_projects'] }}
                            </span>
                            <span class="text-sm font-medium text-[var(--color-glass-text-muted)]">
                                de {{ $summary['total_projects'] }}
                            </span>
                        </div>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-blue-500/15 bg-blue-500/10 text-[var(--color-glass-primary)]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                        </svg>
                    </div>
                </div>
                <p class="text-xs text-[var(--color-glass-text-muted)]">
                    {{ $summary['active_projects'] === 1 ? 'Proyecto activo en seguimiento' : 'Proyectos activos en seguimiento' }}
                </p>
            </article>
        </x-glass-card>

        {{-- KPI: Tareas --}}
        <x-glass-card class="h-full" padding="p-5">
            <article class="flex h-full flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[var(--color-glass-text-muted)]">
                            Tareas
                        </p>
                        <div class="mt-2 flex items-baseline gap-1.5">
                            <span class="text-3xl font-bold tracking-tight tabular-nums text-[var(--color-glass-text)]">
                                {{ $summary['open_tasks'] }}
                            </span>
                            <span class="text-sm font-medium text-[var(--color-glass-text-muted)]">
                                abiertas
                            </span>
                        </div>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-emerald-500/15 bg-emerald-500/10 text-[var(--color-glass-success)]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </div>
                </div>
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="text-[var(--color-glass-text-muted)]">
                            {{ $summary['completed_tasks'] }}/{{ $summary['total_tasks'] }} completadas
                        </span>
                        <span class="font-semibold tabular-nums text-[var(--color-glass-success)]">
                            {{ number_format($summary['task_progress'], 1) }}%
                        </span>
                    </div>
                    <progress
                        class="glass-progress h-2 w-full"
                        style="--progress-bar-fill: linear-gradient(90deg, #059669, #10b981);"
                        value="{{ $summary['task_progress'] }}"
                        max="100"
                        aria-label="Avance general de tareas: {{ number_format($summary['task_progress'], 1) }}%"
                    ></progress>
                </div>
            </article>
        </x-glass-card>

        {{-- KPI: Horas semana --}}
        <x-glass-card class="h-full" padding="p-5">
            <article class="flex h-full flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[var(--color-glass-text-muted)]">
                            Horas semana
                        </p>
                        <div class="mt-2 flex items-baseline gap-1.5">
                            <span class="text-3xl font-bold tracking-tight tabular-nums text-[var(--color-glass-text)]">
                                {{ number_format($summary['week_hours'], 2) }}
                            </span>
                            <span class="text-sm font-medium text-[var(--color-glass-text-muted)]">
                                hrs
                            </span>
                        </div>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-purple-500/15 bg-purple-500/10 text-purple-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="space-y-1 text-xs text-[var(--color-glass-text-muted)]">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span class="inline-flex items-center rounded-full border border-purple-500/15 bg-purple-500/10 px-2 py-0.5 text-[11px] font-medium text-purple-700 tabular-nums">
                            {{ $summary['week_days_with_hours'] }} {{ $summary['week_days_with_hours'] === 1 ? 'día registrado' : 'días registrados' }}
                        </span>
                    </div>
                    <p class="tabular-nums">
                        {{ number_format($summary['month_hours'], 2) }} h en {{ $monthEs->translatedFormat('F') }}
                        @if($summary['active_days_month'] > 0)
                            · Prom. {{ number_format($summary['average_hours_per_active_day'], 2) }} h/día
                        @endif
                    </p>
                </div>
            </article>
        </x-glass-card>

        {{-- KPI: Actas y Mejoras --}}
        <x-glass-card class="h-full" padding="p-5">
            <article class="flex h-full flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[var(--color-glass-text-muted)]">
                        Actas y Mejoras
                    </p>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-amber-500/15 bg-amber-500/10 text-[var(--color-glass-warning)]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                </div>

                <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                    <div class="flex items-center justify-between gap-1 rounded-lg bg-[#0f172a]/[0.03] px-2.5 py-1.5">
                        <dt class="text-[var(--color-glass-text-muted)]">Reunión</dt>
                        <dd class="font-semibold tabular-nums text-[var(--color-glass-text)]">{{ $summary['meeting_minutes_count'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-1 rounded-lg bg-[#0f172a]/[0.03] px-2.5 py-1.5">
                        <dt class="text-[var(--color-glass-text-muted)]">Entrega</dt>
                        <dd class="font-semibold tabular-nums text-[var(--color-glass-text)]">{{ $summary['accepted_delivery_acts_count'] }}/{{ $summary['delivery_acts_count'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-1 rounded-lg bg-[#0f172a]/[0.03] px-2.5 py-1.5">
                        <dt class="text-[var(--color-glass-text-muted)]">Pend.</dt>
                        <dd class="font-semibold tabular-nums text-[var(--color-glass-warning)]">{{ $summary['pending_suggestions'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-1 rounded-lg bg-[#0f172a]/[0.03] px-2.5 py-1.5">
                        <dt class="text-[var(--color-glass-text-muted)]">Aprob.</dt>
                        <dd class="font-semibold tabular-nums text-[var(--color-glass-success)]">{{ $summary['approved_suggestions'] }}</dd>
                    </div>
                </dl>

                <div class="flex items-center justify-between gap-3 border-t border-[#0f172a]/[0.06] pt-2.5 text-xs">
                    @if($canAccessModules)
                        <a
                            href="{{ route('requirements-specs.index') }}"
                            class="font-medium text-[var(--color-glass-text-muted)] transition-colors hover:text-[var(--color-glass-primary)] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-glass-primary)]"
                        >
                            Documentos ERS
                        </a>
                    @else
                        <span class="font-medium text-[var(--color-glass-text-muted)]">Documentos ERS</span>
                    @endif
                    <span class="inline-flex items-center gap-1 font-semibold tabular-nums text-[var(--color-glass-text)]">
                        <span>{{ $summary['requirement_specs_count'] }}</span>
                        <span class="font-normal text-[var(--color-glass-text-muted)]">({{ $summary['approved_requirement_specs_count'] }} aprob.)</span>
                    </span>
                </div>
            </article>
        </x-glass-card>
    </section>

    {{-- Fila 2: Bento analítico (Gráfico semanal + Distribución por proyecto) --}}
    <section aria-label="Análisis de horas" class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-stretch">
        {{-- Gráfico de horas registradas esta semana --}}
        <x-glass-card class="h-full lg:col-span-8">
            <figure class="flex h-full flex-col">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-[var(--color-glass-text)]">
                            Horas registradas esta semana
                        </h2>
                        <figcaption class="mt-0.5 text-sm text-[var(--color-glass-text-muted)]">
                            {{ $weekStartEs->translatedFormat('j M') }} – {{ $weekEndEs->translatedFormat('j M Y') }}
                        </figcaption>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="flex items-center gap-3 text-[11px] text-[var(--color-glass-text-muted)]">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-sm bg-[var(--color-glass-primary)]" aria-hidden="true"></span>
                                Hoy
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-sm bg-[#60a5fa]/85" aria-hidden="true"></span>
                                Con registro
                            </span>
                        </div>
                        <span class="inline-flex items-center rounded-full border border-blue-500/20 bg-blue-500/10 px-3 py-1 text-xs font-semibold tabular-nums text-[var(--color-glass-primary)]">
                            {{ number_format($summary['week_hours'], 2) }} h total
                        </span>
                    </div>
                </div>

                {{-- Área de trazado --}}
                <div class="relative mt-auto pt-6">
                    <div class="flex gap-3">
                        {{-- Escala Y --}}
                        <div class="flex h-44 w-7 shrink-0 flex-col justify-between text-right text-[11px] tabular-nums text-[var(--color-glass-text-muted)]" aria-hidden="true">
                            @foreach($scaleTicks as $tick)
                                <span wire:key="tick-{{ $tick }}" class="leading-none">{{ $tick }}h</span>
                            @endforeach
                        </div>

                        {{-- Columnas y líneas guía --}}
                        <div class="relative flex-1 min-w-0 border-l border-b border-[#0f172a]/[0.10] pl-2 sm:pl-4">
                            {{-- Líneas guía horizontales --}}
                            <div class="pointer-events-none absolute inset-0 flex flex-col justify-between" aria-hidden="true">
                                @foreach($scaleTicks as $tick)
                                    <div wire:key="gridline-{{ $tick }}" class="w-full {{ $tick === 0 ? '' : 'border-t border-dashed border-[#0f172a]/[0.08]' }}"></div>
                                @endforeach
                            </div>

                            {{-- Barras por día --}}
                            <div class="relative z-10 flex h-44 items-end justify-between gap-2 sm:gap-4 px-1">
                                @foreach($weekChart as $day)
                                    @php
                                        $barTooltip = $day['label_full'].': '.number_format($day['hours'], 2).' h ('.$day['minutes'].' min)';
                                        $barClasses = match (true) {
                                            $day['is_today'] && $day['has_hours'] => 'bg-gradient-to-t from-[#2563eb] to-[#60a5fa] shadow-[0_8px_20px_-6px_rgba(37,99,235,0.55)]',
                                            $day['has_hours'] => 'bg-gradient-to-t from-[#2563eb]/75 to-[#60a5fa]/90 shadow-[0_6px_16px_-8px_rgba(37,99,235,0.40)]',
                                            default => 'bg-[#0f172a]/[0.09]',
                                        };
                                    @endphp

                                    <div wire:key="chart-day-{{ $day['date'] }}" class="flex h-full flex-1 flex-col items-center justify-end">
                                        @if($canAccessModules)
                                            <a
                                                href="{{ route('daily-logs.index') }}"
                                                aria-label="{{ $barTooltip }}"
                                                class="group relative flex h-full w-full flex-col items-center justify-end rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-glass-primary)]"
                                            >
                                        @else
                                            <div class="group relative flex h-full w-full flex-col items-center justify-end rounded-lg">
                                        @endif
                                            @if($day['has_hours'])
                                                <div
                                                    class="relative flex w-full max-w-[46px] flex-col items-center justify-end"
                                                    style="height: {{ $day['height_percent'] }}%;"
                                                >
                                                    <div
                                                        aria-hidden="true"
                                                        class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-6 -translate-x-1/2 whitespace-nowrap rounded-lg bg-[#0f172a] px-2.5 py-1 text-[11px] font-medium text-white opacity-0 shadow-lg transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100"
                                                    >
                                                        {{ number_format($day['hours'], 2) }} h · {{ $day['minutes'] }} min
                                                    </div>
                                                    <span class="pointer-events-none absolute bottom-full mb-1 whitespace-nowrap text-[11px] font-semibold tabular-nums {{ $day['is_today'] ? 'text-[var(--color-glass-primary)]' : 'text-[var(--color-glass-text)]' }}">
                                                        {{ number_format($day['hours'], 2) }}h
                                                    </span>
                                                    <div class="h-full w-full rounded-t-xl transition-all duration-300 group-hover:-translate-y-0.5 {{ $barClasses }}"></div>
                                                </div>
                                            @else
                                                <div
                                                    aria-hidden="true"
                                                    class="pointer-events-none absolute bottom-3 left-1/2 z-20 -translate-x-1/2 whitespace-nowrap rounded-lg bg-[#0f172a] px-2.5 py-1 text-[11px] font-medium text-white opacity-0 shadow-lg transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100"
                                                >
                                                    0.00 h · Sin registro
                                                </div>
                                                <div class="h-[3px] w-full max-w-[46px] rounded-full {{ $barClasses }}"></div>
                                            @endif
                                        @if($canAccessModules)
                                            </a>
                                        @else
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Etiquetas de días (eje X) --}}
                    <div class="mt-2.5 flex gap-3">
                        <div class="w-7 shrink-0" aria-hidden="true"></div>
                        <div class="flex flex-1 justify-between gap-2 pl-2 sm:pl-4 px-1">
                            @foreach($weekChart as $day)
                                <div wire:key="chart-label-{{ $day['date'] }}" class="flex-1 text-center">
                                    <div class="text-xs font-semibold {{ $day['is_today'] ? 'text-[var(--color-glass-primary)]' : ($day['is_weekend'] ? 'text-[var(--color-glass-text-muted)]' : 'text-[var(--color-glass-text)]') }}">
                                        {{ $day['label'] }}
                                    </div>
                                    <div class="text-[11px] tabular-nums {{ $day['is_today'] ? 'font-medium text-[var(--color-glass-primary)]' : 'text-[var(--color-glass-text-muted)]' }}">
                                        {{ $day['date_label'] }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Tabla accesible alternativa para lectores de pantalla --}}
                <table class="sr-only">
                    <caption>Horas registradas por día de la semana</caption>
                    <thead>
                        <tr>
                            <th scope="col">Día</th>
                            <th scope="col">Horas</th>
                            <th scope="col">Minutos</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($weekChart as $day)
                            <tr>
                                <td>{{ $day['label_full'] }}</td>
                                <td>{{ number_format($day['hours'], 2) }}</td>
                                <td>{{ $day['minutes'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </figure>
        </x-glass-card>

        {{-- Distribución de horas por proyecto --}}
        <x-glass-card class="h-full lg:col-span-4">
            <section class="flex h-full flex-col">
                <div class="mb-4 flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-[var(--color-glass-text)]">
                            Distribución por proyecto
                        </h2>
                        <p class="mt-0.5 text-sm text-[var(--color-glass-text-muted)]">
                            Total acumulado histórico
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full border border-[#0f172a]/[0.06] bg-[#0f172a]/[0.04] px-2.5 py-0.5 text-xs font-semibold tabular-nums text-[var(--color-glass-text)]">
                        {{ number_format($totalProjectHours, 1) }} h
                    </span>
                </div>

                @if($projectHours->isNotEmpty())
                    <ul class="space-y-4">
                        @foreach($projectHours as $project)
                            <li wire:key="dist-project-{{ $project['id'] }}" class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2 text-sm">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span
                                            class="h-2.5 w-2.5 shrink-0 rounded-full shadow-xs"
                                            style="background-color: {{ $project['color'] }}"
                                            aria-hidden="true"
                                        ></span>
                                        <span class="truncate font-medium text-[var(--color-glass-text)]">
                                            [{{ $project['code'] }}] {{ $project['name'] }}
                                        </span>
                                    </div>
                                    <span class="shrink-0 text-xs font-semibold tabular-nums text-[var(--color-glass-text)]">
                                        {{ number_format($project['hours'], 1) }} h
                                        <span class="font-normal text-[var(--color-glass-text-muted)]">· {{ number_format($project['share_percentage'], 0) }}%</span>
                                    </span>
                                </div>
                                <progress
                                    class="glass-progress h-2 w-full"
                                    style="--progress-bar-fill: {{ $project['color'] }};"
                                    value="{{ $project['share_percentage'] }}"
                                    max="100"
                                    aria-label="{{ $project['name'] }}: {{ number_format($project['hours'], 1) }} horas ({{ number_format($project['share_percentage'], 0) }}%)"
                                ></progress>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="flex flex-1 flex-col items-center justify-center rounded-2xl border border-dashed border-[#0f172a]/[0.10] bg-[#0f172a]/[0.02] px-4 py-8 text-center">
                        <p class="text-sm font-medium text-[var(--color-glass-text)]">Sin horas acumuladas</p>
                        <p class="mt-1 text-xs text-[var(--color-glass-text-muted)]">Los registros asociados a proyectos aparecerán aquí.</p>
                    </div>
                @endif
            </section>
        </x-glass-card>
    </section>

    {{-- Fila 3: Resumen por proyecto --}}
    <x-glass-card>
        <section>
            <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-[var(--color-glass-text)]">
                        Resumen por proyecto
                    </h2>
                    <p class="mt-0.5 text-sm text-[var(--color-glass-text-muted)]">
                        Estado actual, avance de tareas y horas acumuladas
                    </p>
                </div>

                @if($canAccessModules)
                    <a
                        href="{{ route('projects.index') }}"
                        class="inline-flex items-center gap-1 text-sm font-medium text-[var(--color-glass-primary)] transition-colors hover:text-[#1d4ed8] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-glass-primary)]"
                    >
                        Ver todos<span class="sr-only"> los proyectos</span>
                        <span aria-hidden="true">→</span>
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                @forelse($projectsBreakdown as $project)
                    @php
                        $projectTaskProgress = $project->total_tasks_count > 0
                            ? round(($project->completed_tasks_count / $project->total_tasks_count) * 100, 1)
                            : 0.0;
                        $projectHoursTotal = round(($project->total_minutes ?? 0) / 60, 1);
                    @endphp

                    <article
                        wire:key="summary-project-{{ $project->id }}"
                        class="flex flex-col justify-between gap-3 rounded-2xl border border-[#0f172a]/[0.06] bg-white/60 p-4 shadow-xs backdrop-blur-sm transition-all duration-200 hover:border-[#2563eb]/25 hover:bg-white/80 hover:shadow-sm"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-2.5">
                                <span
                                    class="mt-1.5 h-3 w-3 shrink-0 rounded-full ring-4 ring-white/80"
                                    style="background-color: {{ $project->accent_color }}"
                                    aria-hidden="true"
                                ></span>
                                <div class="min-w-0">
                                    <h3 class="truncate text-sm font-semibold text-[var(--color-glass-text)]">
                                        [{{ $project->code }}] {{ $project->name }}
                                    </h3>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                        <x-glass-badge :variant="$project->status_variant">
                                            {{ $project->status_label }}
                                        </x-glass-badge>
                                        @if($project->pending_suggestions_count > 0)
                                            <span class="text-xs text-[var(--color-glass-text-muted)]">
                                                {{ $project->pending_suggestions_count }} {{ $project->pending_suggestions_count === 1 ? 'mejora pendiente' : 'mejoras pendientes' }}
                                            </span>
                                        @endif
                                        @if(($project->requirement_specs_count ?? 0) > 0)
                                            <span class="text-xs text-[var(--color-glass-text-muted)]">
                                                {{ $project->requirement_specs_count }} ERS
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="shrink-0 text-right">
                                <div class="text-xl font-bold leading-none tabular-nums text-[var(--color-glass-text)]">
                                    {{ number_format($projectHoursTotal, 1) }}
                                </div>
                                <div class="mt-1 text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                                    horas
                                </div>
                            </div>
                        </div>

                        <div class="space-y-1.5 border-t border-[#0f172a]/[0.05] pt-2.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="text-[var(--color-glass-text-muted)] tabular-nums">
                                    {{ $project->completed_tasks_count }}/{{ $project->total_tasks_count }} tareas completadas
                                </span>
                                <span class="font-semibold tabular-nums text-[var(--color-glass-text)]">
                                    {{ number_format($projectTaskProgress, 0) }}%
                                </span>
                            </div>
                            <progress
                                class="glass-progress h-1.5 w-full"
                                style="--progress-bar-fill: {{ $project->accent_color }};"
                                value="{{ $projectTaskProgress }}"
                                max="100"
                                aria-label="Avance de tareas en {{ $project->name }}: {{ number_format($projectTaskProgress, 0) }}%"
                            ></progress>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-2 rounded-2xl border border-dashed border-[#0f172a]/[0.10] bg-[#0f172a]/[0.02] py-10 text-center text-sm text-[var(--color-glass-text-muted)]">
                        No hay proyectos registrados.
                    </div>
                @endforelse
            </div>
        </section>
    </x-glass-card>

    {{-- Fila 4: Actividad reciente --}}
    <section aria-label="Actividad reciente" class="grid grid-cols-1 gap-5 lg:grid-cols-3 items-stretch">
        {{-- Últimos registros diarios --}}
        <x-glass-card class="h-full" padding="p-5">
            <div class="flex h-full flex-col">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h3 class="text-base font-semibold tracking-tight text-[var(--color-glass-text)]">
                        Últimos registros diarios
                    </h3>
                    @if($canAccessModules)
                        <a
                            href="{{ route('daily-logs.index') }}"
                            class="text-xs font-medium text-[var(--color-glass-primary)] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-glass-primary)]"
                        >
                            Ver todo<span class="sr-only"> en registros diarios</span>
                        </a>
                    @endif
                </div>

                <ul class="space-y-2.5">
                    @forelse($recentLogs as $log)
                        <li wire:key="recent-log-{{ $log->id }}">
                            @if($canAccessModules)
                                <a
                                    href="{{ route('daily-logs.index') }}"
                                    class="flex items-start justify-between gap-3 rounded-xl border border-[#0f172a]/[0.06] bg-white/60 p-3 backdrop-blur-sm transition-all hover:border-[#2563eb]/25 hover:bg-white/85 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-glass-primary)]"
                                >
                            @else
                                <div class="flex items-start justify-between gap-3 rounded-xl border border-[#0f172a]/[0.06] bg-white/60 p-3 backdrop-blur-sm">
                            @endif
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm font-semibold text-[var(--color-glass-text)]">
                                        {{ ucfirst($log->date->copy()->locale('es')->translatedFormat('D j M Y')) }}
                                    </div>
                                    <div class="mt-0.5 truncate text-xs text-[var(--color-glass-text-muted)]">
                                        {{ $log->user->name }}
                                    </div>
                                    <div class="mt-1.5 inline-flex items-center rounded-full bg-[#0f172a]/[0.04] px-2 py-0.5 text-[11px] font-medium text-[var(--color-glass-text-muted)] tabular-nums">
                                        {{ $log->items->count() }} {{ $log->items->count() === 1 ? 'actividad' : 'actividades' }}
                                    </div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="text-sm font-bold tabular-nums text-[var(--color-glass-text)]">
                                        {{ number_format(round($log->items->sum('minutes') / 60, 2), 2) }}
                                    </div>
                                    <div class="text-[11px] text-[var(--color-glass-text-muted)]">
                                        hrs
                                    </div>
                                </div>
                            @if($canAccessModules)
                                </a>
                            @else
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="rounded-xl border border-dashed border-[#0f172a]/[0.10] py-8 text-center text-sm text-[var(--color-glass-text-muted)]">
                            No hay registros recientes.
                        </li>
                    @endforelse
                </ul>
            </div>
        </x-glass-card>

        {{-- Últimas actas --}}
        <x-glass-card class="h-full" padding="p-5">
            <div class="flex h-full flex-col">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h3 class="text-base font-semibold tracking-tight text-[var(--color-glass-text)]">
                        Últimas actas
                    </h3>
                    @if($canAccessModules)
                        <a
                            href="{{ route('meeting-minutes.index') }}"
                            class="text-xs font-medium text-[var(--color-glass-primary)] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-glass-primary)]"
                        >
                            Ver todo<span class="sr-only"> en actas</span>
                        </a>
                    @endif
                </div>

                <ul class="space-y-2.5">
                    @forelse($recentActs as $act)
                        <li wire:key="recent-act-{{ $loop->index }}-{{ $act['type'] }}-{{ $act['code'] }}">
                            @if($canAccessModules)
                                <a
                                    href="{{ $act['url'] }}"
                                    class="flex items-start gap-2.5 rounded-xl border border-[#0f172a]/[0.06] bg-white/60 p-3 backdrop-blur-sm transition-all hover:border-[#2563eb]/25 hover:bg-white/85 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-glass-primary)]"
                                >
                            @else
                                <div class="flex items-start gap-2.5 rounded-xl border border-[#0f172a]/[0.06] bg-white/60 p-3 backdrop-blur-sm">
                            @endif
                                @if($act['project'])
                                    <span
                                        class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full"
                                        style="background-color: {{ $act['project']->accent_color }}"
                                        aria-hidden="true"
                                    ></span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                                        {{ $act['type_label'] }}
                                        @if($act['project'])
                                            · [{{ $act['project']->code }}]
                                        @endif
                                    </div>
                                    <div class="mt-0.5 truncate text-sm font-semibold text-[var(--color-glass-text)]">
                                        {{ $act['title'] }}
                                    </div>
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        @if($act['date'])
                                            <span class="text-[11px] text-[var(--color-glass-text-muted)]">
                                                {{ $act['date']->copy()->locale('es')->translatedFormat('j M Y') }}
                                            </span>
                                        @endif
                                        <x-glass-badge :variant="$act['variant']">
                                            {{ $act['status_label'] }}
                                        </x-glass-badge>
                                    </div>
                                </div>
                            @if($canAccessModules)
                                </a>
                            @else
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="rounded-xl border border-dashed border-[#0f172a]/[0.10] py-8 text-center text-sm text-[var(--color-glass-text-muted)]">
                            No hay actas recientes.
                        </li>
                    @endforelse
                </ul>
            </div>
        </x-glass-card>

        {{-- Propuestas de mejora recientes --}}
        <x-glass-card class="h-full" padding="p-5">
            <div class="flex h-full flex-col">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h3 class="text-base font-semibold tracking-tight text-[var(--color-glass-text)]">
                        Propuestas de mejora
                    </h3>
                    @if($canAccessModules)
                        <a
                            href="{{ route('improvement-suggestions.index') }}"
                            class="text-xs font-medium text-[var(--color-glass-primary)] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-glass-primary)]"
                        >
                            Ver todo<span class="sr-only"> en propuestas de mejora</span>
                        </a>
                    @endif
                </div>

                <ul class="space-y-2.5">
                    @forelse($recentSuggestions as $suggestion)
                        <li wire:key="recent-suggestion-{{ $suggestion->id }}">
                            @if($canAccessModules)
                                <a
                                    href="{{ route('improvement-suggestions.index') }}"
                                    class="flex items-start gap-2.5 rounded-xl border border-[#0f172a]/[0.06] bg-white/60 p-3 backdrop-blur-sm transition-all hover:border-[#2563eb]/25 hover:bg-white/85 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-glass-primary)]"
                                >
                            @else
                                <div class="flex items-start gap-2.5 rounded-xl border border-[#0f172a]/[0.06] bg-white/60 p-3 backdrop-blur-sm">
                            @endif
                                @if($suggestion->project)
                                    <span
                                        class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full"
                                        style="background-color: {{ $suggestion->project->accent_color }}"
                                        aria-hidden="true"
                                    ></span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    @if($suggestion->project)
                                        <div class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                                            [{{ $suggestion->project->code }}]
                                        </div>
                                    @endif
                                    <div class="mt-0.5 line-clamp-2 text-sm font-semibold text-[var(--color-glass-text)]">
                                        {{ $suggestion->title }}
                                    </div>
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <x-glass-badge :variant="$suggestion->status_variant">
                                            {{ $suggestion->status_label }}
                                        </x-glass-badge>
                                        <span class="truncate text-[11px] text-[var(--color-glass-text-muted)]">
                                            {{ $suggestion->author->name }}
                                        </span>
                                    </div>
                                </div>
                            @if($canAccessModules)
                                </a>
                            @else
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="rounded-xl border border-dashed border-[#0f172a]/[0.10] py-8 text-center text-sm text-[var(--color-glass-text-muted)]">
                            No hay propuestas recientes.
                        </li>
                    @endforelse
                </ul>
            </div>
        </x-glass-card>
    </section>
</div>
