@extends('pdf.layouts.corporate')

@section('pdfTitle', 'Reporte de Proyecto — '.$project->code.' · '.$project->name)

@section('content')
    @php
        $tasks = $project->tasks ?? collect();
        $specs = $project->requirementSpecs ?? collect();
        $minutesList = $project->meetingMinutes ?? collect();
        $deliveryActs = $project->deliveryActs ?? collect();
        $improvements = $project->improvementSuggestions ?? collect();
        $logItems = $project->dailyLogItems ?? collect();

        $completedTasks = $tasks->where('status', \App\Models\Task::STATUS_DONE)->count();
        $inProgressTasks = $tasks->where('status', \App\Models\Task::STATUS_IN_PROGRESS)->count();
        $pendingTasks = $tasks->whereIn('status', [
            \App\Models\Task::STATUS_PENDING,
            \App\Models\Task::STATUS_REVIEW,
        ])->count();

        $totalMinutes = (int) $logItems->sum('minutes');
        $totalHours = round($totalMinutes / 60, 2);

        $groupedLogs = $logItems
            ->groupBy(fn ($item) => $item->dailyLog?->date?->format('Y-m-d') ?? 'sin-fecha')
            ->sortKeys();

        $elaboratedBy = $generatedBy ?? $project->creator;
    @endphp

    <div class="doc-title-box">
        <div class="doc-kicker">Sistema de Seguimiento de Proyectos</div>
        <h1>Reporte de Proyecto</h1>
        <p class="doc-subtitle">{{ $project->code }} · {{ $project->name }}</p>
    </div>

    <table class="meta-table">
        <thead>
            <tr>
                <th>Campo</th>
                <th>Detalle del documento</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th>Código</th>
                <td class="mono">{{ $project->code }}</td>
            </tr>
            <tr>
                <th>Nombre</th>
                <td>{{ $project->name }}</td>
            </tr>
            <tr>
                <th>Estado</th>
                <td><span class="badge badge-{{ $project->status_variant }}">{{ $project->status_label }}</span></td>
            </tr>
            <tr>
                <th>Fecha de inicio</th>
                <td>{{ $project->start_date?->format('d/m/Y') ?? '—' }}</td>
            </tr>
            <tr>
                <th>Fecha fin</th>
                <td>{{ $project->end_date?->format('d/m/Y') ?? '—' }}</td>
            </tr>
            <tr>
                <th>Creado por</th>
                <td>{{ $project->creator?->name ?? 'Sistema' }}</td>
            </tr>
            <tr>
                <th>Fecha de creación</th>
                <td>{{ $project->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
            </tr>
            <tr>
                <th>Descripción</th>
                <td>{!! filled($project->description) ? nl2br(e($project->description)) : '<span class="muted">Sin descripción registrada.</span>' !!}</td>
            </tr>
        </tbody>
    </table>

    <div class="section">
        <h2>Indicadores generales</h2>
        <table class="meta-table">
            <thead>
                <tr>
                    <th>Indicador</th>
                    <th>Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th>Tareas totales</th>
                    <td>{{ $tasks->count() }}</td>
                </tr>
                <tr>
                    <th>Tareas completadas</th>
                    <td>{{ $completedTasks }}</td>
                </tr>
                <tr>
                    <th>Tareas en progreso</th>
                    <td>{{ $inProgressTasks }}</td>
                </tr>
                <tr>
                    <th>Pendientes / En revisión</th>
                    <td>{{ $pendingTasks }}</td>
                </tr>
                <tr>
                    <th>Documentos ERS</th>
                    <td>{{ $specs->count() }}</td>
                </tr>
                <tr>
                    <th>Actas de reunión</th>
                    <td>{{ $minutesList->count() }}</td>
                </tr>
                <tr>
                    <th>Actas de entrega</th>
                    <td>{{ $deliveryActs->count() }}</td>
                </tr>
                <tr>
                    <th>Propuestas de mejora</th>
                    <td>{{ $improvements->count() }}</td>
                </tr>
                <tr>
                    <th>Horas registradas</th>
                    <td>{{ number_format($totalHours, 2) }} h ({{ $totalMinutes }} min)</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Listado de tareas</h2>
        @if($tasks->isNotEmpty())
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 14%">Código</th>
                        <th>Título</th>
                        <th style="width: 14%">Estado</th>
                        <th style="width: 12%">Prioridad</th>
                        <th style="width: 14%">Vencimiento</th>
                        <th style="width: 12%">Completada</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tasks as $task)
                        <tr>
                            <td class="mono">{{ $task->code }}</td>
                            <td>{{ $task->title }}</td>
                            <td><span class="badge badge-{{ $task->status_variant }}">{{ $task->status_label }}</span></td>
                            <td><span class="badge badge-{{ $task->priority_variant }}">{{ $task->priority_label }}</span></td>
                            <td class="nowrap">{{ $task->due_date?->format('d/m/Y') ?? '—' }}</td>
                            <td class="nowrap">{{ $task->completed_at?->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin tareas registradas para este proyecto.</p>
        @endif
    </div>

    <div class="section">
        <h2>Documentos ERS</h2>
        @if($specs->isNotEmpty())
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 16%">Código</th>
                        <th>Título</th>
                        <th style="width: 11%">Versión</th>
                        <th style="width: 14%">Estado</th>
                        <th style="width: 15%">Emisión</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($specs as $spec)
                        <tr>
                            <td class="mono">{{ $spec->code }}</td>
                            <td>{{ $spec->title }}</td>
                            <td>{{ $spec->version }}</td>
                            <td><span class="badge badge-{{ $spec->status_variant }}">{{ $spec->status_label }}</span></td>
                            <td class="nowrap">{{ $spec->issue_date?->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin documentos ERS registrados.</p>
        @endif
    </div>

    <div class="section">
        <h2>Seguimiento diario del proyecto</h2>
        @if($groupedLogs->isNotEmpty())
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th style="width: 18%">Registros</th>
                        <th style="width: 18%">Minutos</th>
                        <th style="width: 18%">Horas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($groupedLogs as $dateKey => $dayItems)
                        @php
                            $firstLog = $dayItems->first()?->dailyLog;
                            $dateLabel = $firstLog?->date_label ?? 'Sin fecha';
                            $dayMinutes = (int) $dayItems->sum('minutes');
                        @endphp
                        <tr>
                            <td>{{ $dateLabel }}</td>
                            <td class="text-right">{{ $dayItems->count() }}</td>
                            <td class="text-right">{{ $dayMinutes }}</td>
                            <td class="text-right">{{ number_format($dayMinutes / 60, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td class="text-right">Total</td>
                        <td class="text-right">{{ $logItems->count() }}</td>
                        <td class="text-right">{{ $totalMinutes }}</td>
                        <td class="text-right">{{ number_format($totalHours, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        @else
            <p class="empty">Sin registros de seguimiento diario asociados al proyecto.</p>
        @endif
    </div>

    <div class="section">
        <h2>Actas de reunión</h2>
        @if($minutesList->isNotEmpty())
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 18%">Código</th>
                        <th>Título</th>
                        <th style="width: 18%">Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($minutesList as $minute)
                        <tr>
                            <td class="mono">{{ $minute->code }}</td>
                            <td>{{ $minute->title }}</td>
                            <td class="nowrap">{{ $minute->meeting_date?->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin actas de reunión registradas.</p>
        @endif
    </div>

    <div class="section">
        <h2>Actas de entrega</h2>
        @if($deliveryActs->isNotEmpty())
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 18%">Código</th>
                        <th>Título</th>
                        <th style="width: 14%">Estado</th>
                        <th style="width: 14%">Entrega</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($deliveryActs as $act)
                        <tr>
                            <td class="mono">{{ $act->code }}</td>
                            <td>{{ $act->title }}</td>
                            <td><span class="badge badge-{{ $act->status_variant }}">{{ $act->status_label }}</span></td>
                            <td class="nowrap">{{ $act->delivery_date?->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin actas de entrega registradas.</p>
        @endif
    </div>

    <div class="section">
        <h2>Propuestas de mejora</h2>
        @if($improvements->isNotEmpty())
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th style="width: 14%">Prioridad</th>
                        <th style="width: 16%">Estado</th>
                        <th style="width: 14%">Registro</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($improvements as $suggestion)
                        <tr>
                            <td>{{ $suggestion->title }}</td>
                            <td><span class="badge badge-{{ $suggestion->priority_variant }}">{{ $suggestion->priority_label }}</span></td>
                            <td><span class="badge badge-{{ $suggestion->status_variant }}">{{ $suggestion->status_label }}</span></td>
                            <td class="nowrap">{{ $suggestion->created_at?->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin propuestas de mejora registradas.</p>
        @endif
    </div>

    <table class="signature-table">
        <tr>
            <td>
                <div class="signature-line">
                    <div class="signature-role">Elaboró</div>
                    <div class="signature-name">{{ $elaboratedBy?->name ?? '—' }}</div>
                    <div class="signature-meta">Reporte generado por el sistema</div>
                </div>
            </td>
            <td class="signature-cell-right">
                <div class="signature-line">
                    <div class="signature-role">Revisó / Aprobó</div>
                    <div class="signature-name">Nombre y firma</div>
                    <div class="signature-meta">Fecha: __________________</div>
                </div>
            </td>
        </tr>
    </table>
@endsection
