@extends('pdf.layouts.corporate')

@section('pdfTitle', 'Reporte de Propuestas de Mejora')

@section('content')
    @php
        $suggestions = $suggestions ?? collect();
        $statusLabel = $statusLabel ?? 'Todos';
        $priorityLabel = $priorityLabel ?? 'Todas';
        $projectFilterLabel = $projectFilter
            ? $projectFilter->code.' · '.$projectFilter->name
            : 'Todos';
        $elaboratedBy = $generatedBy ?? null;

        $pendingCount = $suggestions->where('status', \App\Models\ImprovementSuggestion::STATUS_PENDING)->count();
        $underReviewCount = $suggestions->where('status', \App\Models\ImprovementSuggestion::STATUS_UNDER_REVIEW)->count();
        $approvedCount = $suggestions->where('status', \App\Models\ImprovementSuggestion::STATUS_APPROVED)->count();
        $rejectedCount = $suggestions->where('status', \App\Models\ImprovementSuggestion::STATUS_REJECTED)->count();
        $convertedCount = $suggestions->where('status', \App\Models\ImprovementSuggestion::STATUS_CONVERTED)->count();
        $convertedSuggestions = $suggestions->where('status', \App\Models\ImprovementSuggestion::STATUS_CONVERTED);
    @endphp

    <div class="doc-title-box">
        <div class="doc-kicker">Sistema de Seguimiento de Proyectos</div>
        <h1>Reporte de Propuestas de Mejora</h1>
        <p class="doc-subtitle">Estado: {{ $statusLabel }} · Prioridad: {{ $priorityLabel }}</p>
        <p class="doc-note">Proyecto: {{ $projectFilterLabel }} · Total: {{ $suggestions->count() }}</p>
    </div>

    <table class="meta-table">
        <thead>
            <tr>
                <th>Indicador</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th>Total propuestas</th>
                <td>{{ $suggestions->count() }}</td>
            </tr>
            <tr>
                <th>Pendientes</th>
                <td>{{ $pendingCount }}</td>
            </tr>
            <tr>
                <th>En revisión</th>
                <td>{{ $underReviewCount }}</td>
            </tr>
            <tr>
                <th>Aprobadas</th>
                <td>{{ $approvedCount }}</td>
            </tr>
            <tr>
                <th>Rechazadas</th>
                <td>{{ $rejectedCount }}</td>
            </tr>
            <tr>
                <th>Convertidas en tarea</th>
                <td>{{ $convertedCount }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section">
        <h2>Listado de propuestas</h2>
        @if($suggestions->isEmpty())
            <p class="empty">No hay mejoras registradas para los filtros seleccionados.</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 10%">Fecha</th>
                        <th style="width: 17%">Proyecto</th>
                        <th>Propuesta</th>
                        <th style="width: 13%">Autor</th>
                        <th style="width: 10%">Prioridad</th>
                        <th style="width: 12%">Estado</th>
                        <th style="width: 13%">Beneficio esperado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($suggestions as $suggestion)
                        <tr>
                            <td class="nowrap">{{ $suggestion->created_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $suggestion->project ? $suggestion->project->code.' · '.$suggestion->project->name : '—' }}</td>
                            <td>{{ $suggestion->title }}</td>
                            <td>{{ $suggestion->author?->name ?? '—' }}</td>
                            <td><span class="badge badge-{{ $suggestion->priority_variant }}">{{ $suggestion->priority_label }}</span></td>
                            <td><span class="badge badge-{{ $suggestion->status_variant }}">{{ $suggestion->status_label }}</span></td>
                            <td>{{ filled($suggestion->expected_benefit) ? $suggestion->expected_benefit : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if($convertedSuggestions->isNotEmpty())
        <div class="section">
            <h2>Mejoras convertidas en tarea</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 16%">Código tarea</th>
                        <th style="width: 27%">Tarea</th>
                        <th>Propuesta</th>
                        <th style="width: 20%">Proyecto</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($convertedSuggestions as $suggestion)
                        <tr>
                            <td class="mono">{{ $suggestion->convertedTask?->code ?? '—' }}</td>
                            <td>{{ $suggestion->convertedTask?->title ?? '—' }}</td>
                            <td>{{ $suggestion->title }}</td>
                            <td>{{ $suggestion->project ? $suggestion->project->code.' · '.$suggestion->project->name : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <table class="signature-table">
        <tr>
            <td>
                <div class="signature-line">
                    <div class="signature-role">Elaborado por</div>
                    <div class="signature-name">{{ $elaboratedBy?->name ?? 'Sistema' }}</div>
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
