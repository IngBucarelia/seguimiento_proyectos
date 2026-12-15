@php
    $deliveryDate = $deliveryAct->delivery_date?->format('d/m/Y') ?? '—';
    $acceptedAt = $deliveryAct->accepted_at?->format('d/m/Y H:i');
    $statusColor = $deliveryAct->status_color;
    $project = $deliveryAct->project;
    $deliverables = is_array($deliveryAct->deliverables) ? $deliveryAct->deliverables : [];
    $deliverableCount = count($deliverables);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acta de entrega {{ $deliveryAct->code }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eef2f7;
            color: #0f172a;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, Arial, sans-serif;
            font-size: 12px;
            line-height: 1.55;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 20px;
            background: #0f172a;
            color: #ffffff;
            font-size: 12px;
        }

        .toolbar-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .toolbar-title {
            font-weight: 700;
            font-size: 13px;
        }

        .toolbar-hint {
            color: #cbd5e1;
            font-size: 11px;
        }

        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .toolbar button,
        .toolbar a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 7px 12px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            font: inherit;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .toolbar button:hover,
        .toolbar a:hover {
            background: rgba(255, 255, 255, 0.18);
        }

        .toolbar button.primary {
            border-color: #2563eb;
            background: #2563eb;
        }

        .toolbar button.primary:hover {
            background: #1d4ed8;
        }

        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 24px auto;
            padding: 18mm 16mm;
            background: #ffffff;
            border: 1px solid #dbe2ea;
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.14);
        }

        .document-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            padding-bottom: 14px;
            border-bottom: 3px solid #2563eb;
        }

        .eyebrow {
            color: #2563eb;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        h1 {
            margin: 4px 0 3px;
            font-size: 24px;
            line-height: 1.15;
            letter-spacing: -0.3px;
        }

        .document-code {
            margin: 0;
            color: #475569;
            font-size: 11px;
        }

        .document-code strong {
            color: #0f172a;
            font-family: Consolas, "Courier New", monospace;
            font-size: 12px;
            letter-spacing: 0.4px;
        }

        .status-block {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            min-width: 190px;
            max-width: 250px;
            padding: 9px 11px;
            border: 1px solid {{ $statusColor }}55;
            border-radius: 8px;
            background: {{ $statusColor }}10;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            margin-top: 4px;
            border-radius: 999px;
            background: {{ $statusColor }};
            flex-shrink: 0;
        }

        .status-label {
            color: {{ $statusColor }};
            font-size: 12px;
            font-weight: 700;
            line-height: 1.25;
        }

        .status-date {
            margin-top: 2px;
            color: #475569;
            font-size: 10px;
            line-height: 1.4;
        }

        .section {
            margin-top: 17px;
        }

        h2 {
            margin: 0 0 7px;
            padding-bottom: 4px;
            border-bottom: 1px solid #cbd5e1;
            color: #1e3a8a;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.9px;
            text-transform: uppercase;
        }

        .info-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .info-grid th,
        .info-grid td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
        }

        .info-grid th {
            width: 17%;
            background: #f1f5f9;
            color: #475569;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .info-grid td {
            width: 33%;
            font-size: 11px;
        }

        .title-box {
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #f8fafc;
        }

        .title-label {
            color: #64748b;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .title-value {
            margin: 2px 0 0;
            font-size: 14px;
            font-weight: 700;
            line-height: 1.35;
        }

        .text-box {
            min-height: 42px;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #ffffff;
            font-size: 11px;
            line-height: 1.55;
            white-space: pre-line;
        }

        .text-box.muted {
            color: #64748b;
            font-style: italic;
        }

        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-top: 17px;
        }

        .two-columns .section {
            margin-top: 0;
        }

        .deliverables-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .deliverables-table th,
        .deliverables-table td {
            padding: 7px 8px;
            border: 1px solid #cbd5e1;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
        }

        .deliverables-table thead th {
            background: #f1f5f9;
            color: #334155;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .deliverables-table tbody td {
            font-size: 10.5px;
            line-height: 1.5;
        }

        .deliverables-table .col-index {
            width: 6%;
            text-align: center;
            color: #475569;
            font-weight: 700;
        }

        .deliverables-table .col-name {
            width: 29%;
            font-weight: 600;
        }

        .deliverables-table .col-type {
            width: 21%;
            color: #475569;
        }

        .deliverables-table .col-notes {
            width: 44%;
            white-space: pre-line;
        }

        .empty-row {
            color: #64748b;
            font-style: italic;
            text-align: center !important;
        }

        .declaration {
            margin: 0;
            padding: 9px 11px;
            border-left: 3px solid #2563eb;
            background: #f8fafc;
            color: #334155;
            font-size: 10.5px;
            line-height: 1.55;
        }

        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 44px;
            margin-top: 44px;
            padding: 0 10px;
        }

        .signature {
            text-align: center;
        }

        .signature-line {
            height: 1px;
            margin-bottom: 7px;
            background: #475569;
        }

        .signature-role {
            margin: 0;
            color: #64748b;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .signature-name {
            margin: 3px 0 0;
            font-size: 11px;
            font-weight: 600;
        }

        .signature-meta {
            margin: 2px 0 0;
            color: #64748b;
            font-size: 10px;
        }

        .document-footer {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 26px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            color: #64748b;
            font-size: 9px;
        }

        @page {
            size: A4;
            margin: 14mm;
        }

        @media screen and (max-width: 860px) {
            .sheet {
                width: auto;
                min-height: auto;
                margin: 12px;
                padding: 22px 16px;
            }

            .document-header,
            .two-columns,
            .signatures {
                grid-template-columns: 1fr;
                flex-direction: column;
            }

            .signatures {
                gap: 34px;
            }
        }

        @media print {
            body {
                background: #ffffff;
            }

            .no-print {
                display: none !important;
            }

            .sheet {
                width: auto;
                min-height: 0;
                margin: 0;
                padding: 0;
                border: 0;
                box-shadow: none;
            }

            .section,
            .two-columns,
            .signatures,
            .deliverables-table tr {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div class="toolbar-info">
            <span class="toolbar-title">Vista de impresión · {{ $deliveryAct->code }}</span>
            <span class="toolbar-hint">Usa «Imprimir / Guardar PDF» y elige la opción «Guardar como PDF» de tu navegador si lo necesitas.</span>
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('delivery-acts.index') }}">Volver a actas</a>
            <button type="button" class="primary" onclick="window.print()">Imprimir / Guardar PDF</button>
        </div>
    </div>

    <main class="sheet">
        <header class="document-header">
            <div>
                <div class="eyebrow">Sistema de Seguimiento de Proyectos</div>
                <h1>Acta de Entrega</h1>
                <p class="document-code">Código: <strong>{{ $deliveryAct->code }}</strong></p>
            </div>
            <div class="status-block">
                <span class="status-dot" aria-hidden="true"></span>
                <div>
                    <div class="status-label">{{ $deliveryAct->status_label }}</div>
                    <div class="status-date">
                        @if($deliveryAct->status === \App\Models\DeliveryAct::STATUS_ACCEPTED)
                            @if($acceptedAt)
                                Aceptada el {{ $acceptedAt }}
                            @else
                                Acta aceptada
                            @endif
                        @elseif($deliveryAct->status === \App\Models\DeliveryAct::STATUS_DELIVERED)
                            Entregada — pendiente de aceptación
                        @else
                            Borrador — pendiente de entrega
                        @endif
                    </div>
                </div>
            </div>
        </header>

        <section class="section">
            <h2>Título de la entrega</h2>
            <div class="title-box">
                <div class="title-label">Título</div>
                <p class="title-value">{{ $deliveryAct->title }}</p>
            </div>
        </section>

        <section class="section">
            <h2>Información general</h2>
            <table class="info-grid">
                <tr>
                    <th>Proyecto</th>
                    <td>{{ $project ? $project->code.' · '.$project->name : 'Sin proyecto' }}</td>
                    <th>Fecha de entrega</th>
                    <td>{{ $deliveryDate }}</td>
                </tr>
                <tr>
                    <th>Versión / Hito</th>
                    <td>{{ $deliveryAct->version_or_milestone ?: 'No especificado' }}</td>
                    <th>Estado</th>
                    <td>{{ $deliveryAct->status_label }}</td>
                </tr>
                <tr>
                    <th>Entregado por</th>
                    <td>{{ $deliveryAct->delivered_by ?: 'Sin asignar' }}</td>
                    <th>Recibido por</th>
                    <td>{{ $deliveryAct->received_by ?: 'Sin asignar' }}</td>
                </tr>
                <tr>
                    <th>Registrada por</th>
                    <td>{{ $deliveryAct->creator?->name ?? 'Sistema' }}</td>
                    <th>Fecha de aceptación</th>
                    <td>{{ $acceptedAt ?? 'Pendiente / No aplica' }}</td>
                </tr>
            </table>
        </section>

        <section class="section">
            <h2>Resumen de la entrega</h2>
            <div class="text-box {{ filled($deliveryAct->summary) ? '' : 'muted' }}">{{ filled($deliveryAct->summary) ? $deliveryAct->summary : 'Sin resumen registrado.' }}</div>
        </section>

        <section class="section">
            <h2>Entregables ({{ $deliverableCount }})</h2>
            <table class="deliverables-table">
                <thead>
                    <tr>
                        <th class="col-index">#</th>
                        <th class="col-name">Entregable</th>
                        <th class="col-type">Tipo / Categoría</th>
                        <th class="col-notes">Observación / Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($deliverables as $deliverable)
                        @continue(! is_array($deliverable))
                        <tr>
                            <td class="col-index">{{ $loop->iteration }}</td>
                            <td class="col-name">{{ $deliverable['name'] ?? 'Sin nombre' }}</td>
                            <td class="col-type">{{ ! empty($deliverable['type']) ? $deliverable['type'] : '—' }}</td>
                            <td class="col-notes">{{ ! empty($deliverable['notes']) ? $deliverable['notes'] : 'Sin observación' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty-row">Sin entregables registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <div class="two-columns">
            <section class="section">
                <h2>Criterios de aceptación / Pruebas</h2>
                <div class="text-box {{ filled($deliveryAct->acceptance_criteria) ? '' : 'muted' }}">{{ filled($deliveryAct->acceptance_criteria) ? $deliveryAct->acceptance_criteria : 'Sin criterios de aceptación registrados.' }}</div>
            </section>

            <section class="section">
                <h2>Observaciones</h2>
                <div class="text-box {{ filled($deliveryAct->observations) ? '' : 'muted' }}">{{ filled($deliveryAct->observations) ? $deliveryAct->observations : 'Sin observaciones registradas.' }}</div>
            </section>
        </div>

        <section class="section">
            <h2>Constancia de entrega y aceptación</h2>
            <p class="declaration">
                En constancia de la entrega de los elementos descritos y de la revisión de los criterios establecidos, se firma la presente acta en señal de conformidad entre las partes responsables.
            </p>

            <div class="signatures">
                <div class="signature">
                    <div class="signature-line"></div>
                    <p class="signature-role">Entregado por</p>
                    <p class="signature-name">{{ $deliveryAct->delivered_by ?: 'Nombre y firma' }}</p>
                    <p class="signature-meta">Fecha: {{ $deliveryDate }}</p>
                </div>

                <div class="signature">
                    <div class="signature-line"></div>
                    <p class="signature-role">Recibido / Aceptado por</p>
                    <p class="signature-name">{{ $deliveryAct->received_by ?: 'Nombre y firma' }}</p>
                    <p class="signature-meta">
                        @if($acceptedAt)
                            Fecha de aceptación: {{ $acceptedAt }}
                        @else
                            Fecha: ______________________
                        @endif
                    </p>
                </div>
            </div>
        </section>

        <footer class="document-footer">
            <span>Documento generado desde {{ config('app.name', 'SeguimientoProyectos') }}</span>
            <span>{{ $deliveryAct->code }} · {{ now()->format('d/m/Y H:i') }}</span>
        </footer>
    </main>
</body>
</html>
