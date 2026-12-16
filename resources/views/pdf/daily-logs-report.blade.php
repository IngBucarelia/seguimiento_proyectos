@extends('pdf.layouts.corporate')

@section('pdfTitle', 'Reporte de Seguimiento Diario / Semanal')

@section('content')
    @php
        $logs = $logs ?? collect();
        $startLabel = $startLabel ?? $startDate ?? '—';
        $endLabel = $endLabel ?? $endDate ?? '—';
        $userName = $user?->name ?? '—';
    @endphp

    <div class="doc-title-box">
        <div class="doc-kicker">Sistema de Seguimiento de Proyectos</div>
        <h1>Reporte de Seguimiento Diario / Semanal</h1>
        <p class="doc-subtitle">Periodo: {{ $startLabel }} — {{ $endLabel }}</p>
        <p class="doc-note">Usuario: {{ $userName }}</p>
    </div>

    <table class="meta-table">
        <thead>
            <tr>
                <th>Campo</th>
                <th>Detalle del reporte</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th>Periodo</th>
                <td>{{ $startLabel }} — {{ $endLabel }}</td>
            </tr>
            <tr>
                <th>Usuario</th>
                <td>{{ $userName }}</td>
            </tr>
            <tr>
                <th>Días registrados</th>
                <td>{{ $registeredDays }}</td>
            </tr>
            <tr>
                <th>Días laborados</th>
                <td>{{ $workedDays }}</td>
            </tr>
            <tr>
                <th>Días no laborados</th>
                <td>{{ $nonWorkingDays }}</td>
            </tr>
            <tr>
                <th>Total acumulado</th>
                <td>{{ number_format($totalHours, 2) }} h ({{ $totalMinutes }} min)</td>
            </tr>
        </tbody>
    </table>

    @if($logs->isEmpty())
        <p class="empty">No hay registros para el rango seleccionado.</p>
    @else
        @foreach($logs as $log)
            @php
                $items = $log->items ?? collect();
            @endphp

            <div class="section">
                <h2>{{ $log->date_label }}</h2>

                @if($log->is_non_working_day)
                    <p class="empty">Día no laborado{{ filled($log->non_working_reason) ? ': '.$log->non_working_reason : '.' }}</p>
                @elseif($items->isNotEmpty())
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 11%">Horario</th>
                                <th style="width: 19%">Proyecto</th>
                                <th style="width: 19%">Tarea</th>
                                <th>Actividad</th>
                                <th style="width: 8%">Min.</th>
                                <th style="width: 8%">Horas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $item)
                                @php
                                    $schedule = ($item->start_time || $item->end_time)
                                        ? (($item->start_time ? substr((string) $item->start_time, 0, 5) : '--:--').' - '.($item->end_time ? substr((string) $item->end_time, 0, 5) : '--:--'))
                                        : '—';
                                @endphp
                                <tr>
                                    <td class="nowrap">{{ $schedule }}</td>
                                    <td>{{ $item->project ? $item->project->code.' · '.$item->project->name : '—' }}</td>
                                    <td>{{ $item->task ? $item->task->code.' · '.$item->task->title : '—' }}</td>
                                    <td>{{ filled($item->activity) ? $item->activity : '—' }}</td>
                                    <td class="text-right">{{ $item->minutes }}</td>
                                    <td class="text-right">{{ number_format((float) $item->hours, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="text-right">Total del día</td>
                                <td class="text-right">{{ $log->total_minutes }}</td>
                                <td class="text-right">{{ number_format((float) $log->total_hours, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @else
                    <p class="empty">Sin actividades registradas para este día.</p>
                @endif

                @if(filled($log->yesterday_summary) || filled($log->today_plan) || filled($log->impediments))
                    <table class="meta-table">
                        <tbody>
                            @if(filled($log->yesterday_summary))
                                <tr>
                                    <th>Qué se hizo ayer</th>
                                    <td>{!! nl2br(e($log->yesterday_summary)) !!}</td>
                                </tr>
                            @endif
                            @if(filled($log->today_plan))
                                <tr>
                                    <th>Qué se planea hacer hoy</th>
                                    <td>{!! nl2br(e($log->today_plan)) !!}</td>
                                </tr>
                            @endif
                            @if(filled($log->impediments))
                                <tr>
                                    <th>Impedimentos</th>
                                    <td>{!! nl2br(e($log->impediments)) !!}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                @endif
            </div>
        @endforeach
    @endif

    <table class="signature-table">
        <tr>
            <td>
                <div class="signature-line">
                    <div class="signature-role">Elaborado por</div>
                    <div class="signature-name">{{ $userName }}</div>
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
