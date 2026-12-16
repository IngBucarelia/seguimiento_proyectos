@extends('pdf.layouts.corporate')

@section('pdfTitle', 'Acta de Entrega '.$act->code.' — '.$act->title)

@section('content')
    @php
        $project = $act->project;
        $creator = $act->creator;
        $deliverables = is_array($act->deliverables)
            ? array_values(array_filter($act->deliverables, 'is_array'))
            : [];
        $deliveryDate = $act->delivery_date?->format('d/m/Y') ?? '—';
        $acceptedAt = $act->accepted_at?->format('d/m/Y H:i');
    @endphp

    <div class="doc-title-box">
        <div class="doc-kicker">Acta de entrega</div>
        <h1>{{ $act->title }}</h1>
        <p class="doc-subtitle">{{ $act->code }}</p>
        <p class="doc-note">{{ $project ? $project->code.' · '.$project->name : 'Sin proyecto asociado' }}</p>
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
                <td class="mono">{{ $act->code }}</td>
            </tr>
            <tr>
                <th>Estado</th>
                <td><span class="badge badge-{{ $act->status_variant }}">{{ $act->status_label }}</span></td>
            </tr>
            <tr>
                <th>Proyecto</th>
                <td>{{ $project ? $project->code.' · '.$project->name : 'Sin proyecto asociado' }}</td>
            </tr>
            <tr>
                <th>Fecha de entrega</th>
                <td>{{ $deliveryDate }}</td>
            </tr>
            <tr>
                <th>Versión / Hito</th>
                <td>{{ filled($act->version_or_milestone) ? $act->version_or_milestone : 'No especificado' }}</td>
            </tr>
            <tr>
                <th>Entregado por</th>
                <td>{{ filled($act->delivered_by) ? $act->delivered_by : 'Sin asignar' }}</td>
            </tr>
            <tr>
                <th>Recibido por</th>
                <td>{{ filled($act->received_by) ? $act->received_by : 'Sin asignar' }}</td>
            </tr>
            <tr>
                <th>Registrada por</th>
                <td>{{ $creator?->name ?? 'Sistema' }}</td>
            </tr>
            <tr>
                <th>Fecha de aceptación</th>
                <td>{{ $acceptedAt ?? 'Pendiente / No aplica' }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section">
        <h2>Resumen de la entrega</h2>
        <div class="text-box{{ filled($act->summary) ? '' : ' muted' }}">{!! filled($act->summary) ? nl2br(e($act->summary)) : 'Sin resumen registrado.' !!}</div>
    </div>

    <div class="section">
        <h2>Entregables ({{ count($deliverables) }})</h2>
        @if($deliverables !== [])
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 6%">#</th>
                        <th style="width: 28%">Entregable</th>
                        <th style="width: 20%">Tipo / Categoría</th>
                        <th style="width: 46%">Observación / Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($deliverables as $deliverable)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>{{ filled($deliverable['name'] ?? null) ? $deliverable['name'] : 'Sin nombre' }}</td>
                            <td>{{ filled($deliverable['type'] ?? null) ? $deliverable['type'] : '—' }}</td>
                            <td>{{ filled($deliverable['notes'] ?? null) ? $deliverable['notes'] : 'Sin observación' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin entregables registrados.</p>
        @endif
    </div>

    <div class="section">
        <h2>Criterios de aceptación / Pruebas</h2>
        <div class="text-box{{ filled($act->acceptance_criteria) ? '' : ' muted' }}">{!! filled($act->acceptance_criteria) ? nl2br(e($act->acceptance_criteria)) : 'Sin criterios de aceptación registrados.' !!}</div>
    </div>

    <div class="section">
        <h2>Observaciones</h2>
        <div class="text-box{{ filled($act->observations) ? '' : ' muted' }}">{!! filled($act->observations) ? nl2br(e($act->observations)) : 'Sin observaciones registradas.' !!}</div>
    </div>

    <div class="section">
        <h2>Constancia de entrega y aceptación</h2>
        <p>En constancia de la entrega de los elementos descritos y de la revisión de los criterios establecidos, se firma la presente acta en señal de conformidad entre las partes responsables.</p>

        <table class="signature-table">
            <tr>
                <td>
                    <div class="signature-line">
                        <div class="signature-role">Entregado por</div>
                        <div class="signature-name">{{ filled($act->delivered_by) ? $act->delivered_by : 'Nombre y firma' }}</div>
                        <div class="signature-meta">Fecha: {{ $deliveryDate }}</div>
                    </div>
                </td>
                <td class="signature-cell-right">
                    <div class="signature-line">
                        <div class="signature-role">Recibido / Aceptado por</div>
                        <div class="signature-name">{{ filled($act->received_by) ? $act->received_by : 'Nombre y firma' }}</div>
                        <div class="signature-meta">
                            @if($acceptedAt)
                                Fecha de aceptación: {{ $acceptedAt }}
                            @else
                                Fecha: __________________
                            @endif
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
@endsection
