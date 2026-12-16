<div>
    <div class="mb-6 md:mb-8">
        <h1 class="text-2xl md:text-3xl font-bold text-glass-700 dark:text-glass-100">
            Dashboard Ejecutivo
        </h1>
        <p class="mt-1 text-sm text-glass-600 dark:text-glass-400">
            Resumen general del {{ $today->translatedFormat('d \d\e F Y') }}
        </p>
    </div>

    {{-- KPIs Principales --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        {{-- Proyectos --}}
        <x-glass-card class="relative overflow-hidden">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs uppercase tracking-wide font-semibold text-glass-600 dark:text-glass-400 mb-1">
                        Proyectos
                    </p>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-bold text-glass-800 dark:text-glass-100">
                            {{ $summary['active_projects'] }}
                        </span>
                        <span class="text-sm text-glass-500 dark:text-glass-500">
                            de {{ $summary['total_projects'] }}
                        </span>
                    </div>
                    <p class="text-xs text-glass-600 dark:text-glass-400 mt-1">
                        activos
                    </p>
                </div>
                <div class="w-12 h-12 rounded-full bg-blue-500/10 dark:bg-blue-400/10 flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
            </div>
        </x-glass-card>

        {{-- Tareas --}}
        <x-glass-card class="relative overflow-hidden">
            <div class="flex items-start justify-between">
                <div class="flex-1">
                    <p class="text-xs uppercase tracking-wide font-semibold text-glass-600 dark:text-glass-400 mb-1">
                        Tareas
                    </p>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-bold text-glass-800 dark:text-glass-100">
                            {{ $summary['open_tasks'] }}
                        </span>
                        <span class="text-sm text-glass-500 dark:text-glass-500">
                            abiertas
                        </span>
                    </div>
                    <div class="mt-2">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="text-glass-600 dark:text-glass-400">Avance general</span>
                            <span class="font-semibold text-glass-700 dark:text-glass-300">{{ $summary['task_progress'] }}%</span>
                        </div>
                        <div class="h-2 bg-glass-200/50 dark:bg-glass-700/30 rounded-full overflow-hidden backdrop-blur-sm">
                            <div class="h-full bg-gradient-to-r from-green-500 to-emerald-500 rounded-full transition-all duration-500"
                                 style="width: {{ $summary['task_progress'] }}%"></div>
                        </div>
                    </div>
                </div>
                <div class="w-12 h-12 rounded-full bg-green-500/10 dark:bg-green-400/10 flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                </div>
            </div>
        </x-glass-card>

        {{-- Horas registradas --}}
        <x-glass-card class="relative overflow-hidden">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs uppercase tracking-wide font-semibold text-glass-600 dark:text-glass-400 mb-1">
                        Horas semana
                    </p>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-bold text-glass-800 dark:text-glass-100">
                            {{ $summary['week_hours'] }}
                        </span>
                        <span class="text-sm text-glass-500 dark:text-glass-500">
                            hrs
                        </span>
                    </div>
                    <p class="text-xs text-glass-600 dark:text-glass-400 mt-1">
                        {{ $summary['month_hours'] }} hrs mes
                        @if($summary['active_days_month'] > 0)
                            • Prom. {{ $summary['average_hours_per_active_day'] }} hrs/día
                        @endif
                    </p>
                </div>
                <div class="w-12 h-12 rounded-full bg-purple-500/10 dark:bg-purple-400/10 flex items-center justify-center">
                    <svg class="w-6 h-6 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </x-glass-card>

        {{-- Actas y mejoras --}}
        <x-glass-card class="relative overflow-hidden">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs uppercase tracking-wide font-semibold text-glass-600 dark:text-glass-400 mb-1">
                        Actas y Mejoras
                    </p>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-glass-600 dark:text-glass-400">Actas reunión</span>
                            <span class="text-sm font-semibold text-glass-700 dark:text-glass-300">{{ $summary['meeting_minutes_count'] }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-glass-600 dark:text-glass-400">Actas entrega</span>
                            <span class="text-sm font-semibold text-glass-700 dark:text-glass-300">{{ $summary['accepted_delivery_acts_count'] }}/{{ $summary['delivery_acts_count'] }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-glass-600 dark:text-glass-400">Mejoras pendientes</span>
                            <span class="text-sm font-semibold text-glass-700 dark:text-glass-300">{{ $summary['pending_suggestions'] }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-glass-600 dark:text-glass-400">Mejoras aprobadas</span>
                            <span class="text-sm font-semibold text-glass-700 dark:text-glass-300">{{ $summary['approved_suggestions'] }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <a href="{{ route('requirements-specs.index') }}" class="text-xs text-glass-600 dark:text-glass-400 hover:text-blue-600 dark:hover:text-blue-400 hover:underline">Documentos ERS</a>
                            <span class="text-sm font-semibold text-glass-700 dark:text-glass-300">{{ $summary['requirement_specs_count'] }} <span class="text-xs font-normal text-glass-500 dark:text-glass-400">({{ $summary['approved_requirement_specs_count'] }} aprobados)</span></span>
                        </div>
                    </div>
                </div>
                <div class="w-12 h-12 rounded-full bg-amber-500/10 dark:bg-amber-400/10 flex items-center justify-center">
                    <svg class="w-6 h-6 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
        </x-glass-card>
    </div>

    {{-- Gráfico de horas por día de la semana --}}
    <x-glass-card class="mb-6">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-glass-800 dark:text-glass-100">
                Horas registradas esta semana
            </h2>
            <p class="text-sm text-glass-600 dark:text-glass-400">
                {{ $weekStart->translatedFormat('d M') }} - {{ $weekEnd->translatedFormat('d M Y') }}
            </p>
        </div>

        <div class="relative">
            {{-- Escala Y --}}
            <div class="absolute left-0 top-0 bottom-0 flex flex-col justify-between text-xs text-glass-500 dark:text-glass-500 pr-2">
                @for($i = $scaleMaxHours; $i >= 0; $i--)
                    <span>{{ $i }}h</span>
                @endfor
            </div>

            {{-- Gráfico de barras --}}
            <div class="ml-8 pl-4 border-l border-glass-300/50 dark:border-glass-600/30">
                <div class="flex items-end justify-between gap-2 h-40">
                    @foreach($weekChart as $day)
                        <div class="flex-1 flex flex-col items-center gap-2 group">
                            <div class="relative w-full flex items-end justify-center" style="height: 140px;">
                                <div class="w-full max-w-[48px] rounded-t-lg transition-all duration-300 group-hover:scale-105 {{ $day['is_today'] ? 'bg-gradient-to-t from-blue-500 to-blue-400 dark:from-blue-600 dark:to-blue-500 shadow-lg shadow-blue-500/30' : 'bg-gradient-to-t from-glass-400 to-glass-300 dark:from-glass-600 dark:to-glass-500' }}"
                                     style="height: {{ $day['height'] }}px;"></div>
                                <div class="absolute -top-6 opacity-0 group-hover:opacity-100 transition-opacity bg-glass-800 dark:bg-glass-900 text-white text-xs px-2 py-1 rounded whitespace-nowrap shadow-lg">
                                    {{ $day['hours'] }} hrs
                                </div>
                            </div>
                            <div class="text-center">
                                <div class="text-xs font-semibold {{ $day['is_today'] ? 'text-blue-600 dark:text-blue-400' : 'text-glass-700 dark:text-glass-300' }}">
                                    {{ $day['label'] }}
                                </div>
                                <div class="text-xs text-glass-500 dark:text-glass-500">
                                    {{ $day['date_label'] }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </x-glass-card>

    {{-- Desglose por proyecto --}}
    <x-glass-card class="mb-6">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-glass-800 dark:text-glass-100">
                Resumen por proyecto
            </h2>
            <p class="text-sm text-glass-600 dark:text-glass-400">
                Estado actual y horas acumuladas
            </p>
        </div>

        <div class="space-y-4">
            @forelse($projectsBreakdown as $project)
                <div class="flex flex-col gap-2 p-3 rounded-lg bg-glass-100/30 dark:bg-glass-800/20 backdrop-blur-sm border border-glass-200/50 dark:border-glass-700/30">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-3 h-3 rounded-full {{ $project->bg_color }} shadow-sm"></div>
                            <div>
                                <h3 class="font-semibold text-glass-800 dark:text-glass-100">
                                    [{{ $project->code }}] {{ $project->name }}
                                </h3>
                                <div class="flex items-center gap-3 mt-1">
                                    <span class="{{ $project->status_variant }}">
                                        {{ $project->status_label }}
                                    </span>
                                    <span class="text-xs text-glass-600 dark:text-glass-400">
                                        {{ $project->total_tasks_count }} tareas ({{ $project->completed_tasks_count }} completadas)
                                    </span>
                                    @if($project->improvement_suggestions_count > 0)
                                        <span class="text-xs text-glass-600 dark:text-glass-400">
                                            • {{ $project->pending_suggestions_count }} mejoras pendientes
                                        </span>
                                    @endif
                                    @if(($project->requirement_specs_count ?? 0) > 0)
                                        <span class="text-xs text-glass-600 dark:text-glass-400">
                                            • {{ $project->requirement_specs_count }} documentos ERS
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-2xl font-bold text-glass-800 dark:text-glass-100">
                                {{ round(($project->total_minutes ?? 0) / 60, 1) }}
                            </div>
                            <div class="text-xs text-glass-600 dark:text-glass-400">
                                horas
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-center text-glass-500 dark:text-glass-500 py-8">
                    No hay proyectos registrados
                </p>
            @endforelse
        </div>
    </x-glass-card>

    {{-- Distribución de horas por proyecto --}}
    @if($projectHours->isNotEmpty())
        <x-glass-card class="mb-6">
            <div class="mb-4">
                <h2 class="text-lg font-semibold text-glass-800 dark:text-glass-100">
                    Distribución de horas por proyecto
                </h2>
                <p class="text-sm text-glass-600 dark:text-glass-400">
                    Total acumulado desde el inicio
                </p>
            </div>

            <div class="space-y-3">
                @foreach($projectHours as $project)
                    @if($project['hours'] > 0)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-sm">
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded-full" style="background-color: {{ $project['color'] }}"></div>
                                    <span class="font-medium text-glass-700 dark:text-glass-300">[{{ $project['code'] }}] {{ $project['name'] }}</span>
                                </div>
                                <span class="font-semibold text-glass-800 dark:text-glass-100">{{ $project['hours'] }} hrs</span>
                            </div>
                            <div class="h-2 bg-glass-200/50 dark:bg-glass-700/30 rounded-full overflow-hidden backdrop-blur-sm">
                                <div class="h-full rounded-full transition-all duration-500"
                                     style="width: {{ $project['percentage'] }}%; background-color: {{ $project['color'] }}"></div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </x-glass-card>
    @endif

    {{-- Actividad reciente --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Últimos registros diarios --}}
        <x-glass-card>
            <div class="mb-4">
                <h3 class="text-base font-semibold text-glass-800 dark:text-glass-100">
                    Últimos registros diarios
                </h3>
            </div>
            <div class="space-y-3">
                @forelse($recentLogs as $log)
                    <a href="{{ route('daily-logs.index') }}"
                       class="block p-3 rounded-lg bg-glass-100/30 dark:bg-glass-800/20 backdrop-blur-sm border border-glass-200/50 dark:border-glass-700/30 hover:border-glass-300 dark:hover:border-glass-600 transition-colors">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-medium text-glass-800 dark:text-glass-100">
                                    {{ $log->date->translatedFormat('D d M Y') }}
                                </div>
                                <div class="text-xs text-glass-600 dark:text-glass-400 mt-1">
                                    {{ $log->user->name }}
                                </div>
                                <div class="text-xs text-glass-500 dark:text-glass-500 mt-1">
                                    {{ $log->items->count() }} actividades
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="text-sm font-semibold text-glass-800 dark:text-glass-100">
                                    {{ round($log->items->sum('minutes') / 60, 1) }}
                                </div>
                                <div class="text-xs text-glass-600 dark:text-glass-400">
                                    horas
                                </div>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="text-sm text-center text-glass-500 dark:text-glass-500 py-6">
                        No hay registros
                    </p>
                @endforelse
            </div>
        </x-glass-card>

        {{-- Últimas actas --}}
        <x-glass-card>
            <div class="mb-4">
                <h3 class="text-base font-semibold text-glass-800 dark:text-glass-100">
                    Últimas actas
                </h3>
            </div>
            <div class="space-y-3">
                @forelse($recentActs as $act)
                    <a href="{{ $act['url'] }}"
                       class="block p-3 rounded-lg bg-glass-100/30 dark:bg-glass-800/20 backdrop-blur-sm border border-glass-200/50 dark:border-glass-700/30 hover:border-glass-300 dark:hover:border-glass-600 transition-colors">
                        <div class="flex items-start gap-2">
                            @if($act['project'])
                                <div class="w-3 h-3 rounded-full {{ $act['project']->bg_color }} mt-1 flex-shrink-0"></div>
                            @endif
                            <div class="flex-1 min-w-0">
                                @if($act['project'])
                                    <div class="text-xs font-medium text-glass-600 dark:text-glass-400">
                                        {{ $act['type_label'] }} • [{{ $act['project']->code }}]
                                    </div>
                                @else
                                    <div class="text-xs font-medium text-glass-600 dark:text-glass-400">
                                        {{ $act['type_label'] }}
                                    </div>
                                @endif
                                <div class="text-sm font-medium text-glass-800 dark:text-glass-100 truncate mt-0.5">
                                    {{ $act['title'] }}
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="text-xs text-glass-600 dark:text-glass-400">
                                        {{ $act['date']->translatedFormat('d M Y') }}
                                    </span>
                                    <span class="{{ $act['variant'] }}">
                                        {{ $act['status_label'] }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="text-sm text-center text-glass-500 dark:text-glass-500 py-6">
                        No hay actas
                    </p>
                @endforelse
            </div>
        </x-glass-card>

        {{-- Propuestas de mejora recientes --}}
        <x-glass-card>
            <div class="mb-4">
                <h3 class="text-base font-semibold text-glass-800 dark:text-glass-100">
                    Propuestas de mejora
                </h3>
            </div>
            <div class="space-y-3">
                @forelse($recentSuggestions as $suggestion)
                    <a href="{{ route('improvement-suggestions.index') }}"
                       class="block p-3 rounded-lg bg-glass-100/30 dark:bg-glass-800/20 backdrop-blur-sm border border-glass-200/50 dark:border-glass-700/30 hover:border-glass-300 dark:hover:border-glass-600 transition-colors">
                        <div class="flex items-start gap-2">
                            @if($suggestion->project)
                                <div class="w-3 h-3 rounded-full {{ $suggestion->project->bg_color }} mt-1 flex-shrink-0"></div>
                            @endif
                            <div class="flex-1 min-w-0">
                                @if($suggestion->project)
                                    <div class="text-xs font-medium text-glass-600 dark:text-glass-400">
                                        [{{ $suggestion->project->code }}]
                                    </div>
                                @endif
                                <div class="text-sm font-medium text-glass-800 dark:text-glass-100 line-clamp-2 mt-0.5">
                                    {{ $suggestion->title }}
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="{{ $suggestion->status_variant }}">
                                        {{ $suggestion->status_label }}
                                    </span>
                                    <span class="text-xs text-glass-600 dark:text-glass-400">
                                        {{ $suggestion->author->name }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="text-sm text-center text-glass-500 dark:text-glass-500 py-6">
                        No hay propuestas
                    </p>
                @endforelse
            </div>
        </x-glass-card>
    </div>
</div>
