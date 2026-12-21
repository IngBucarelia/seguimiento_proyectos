@extends('pdf.layouts.corporate')

@section('pdfTitle', 'Acta de Reunión '.$minute->code.' — '.$minute->title)

@section('content')
    @php
        $project = $minute->project;
        $creator = $minute->creator;
        $attendees = is_array($minute->attendees)
            ? array_values(array_filter($minute->attendees, 'is_array'))
            : [];
        $actionItems = is_array($minute->action_items)
            ? array_values(array_filter($minute->action_items, 'is_array'))
            : [];
        $meetingDate = $minute->meeting_date?->format('d/m/Y') ?? '—';
        $startTime = filled($minute->start_time) ? substr((string) $minute->start_time, 0, 5) : '—';
        $endTime = filled($minute->end_time) ? substr((string) $minute->end_time, 0, 5) : '—';

        $formatDueDate = static function (mixed $value): string {
            $value = trim((string) ($value ?? ''));

            if ($value === '') {
                return '—';
            }

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
                return $value;
            }

            try {
                return \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', $value)?->format('d/m/Y') ?? $value;
            } catch (\Throwable) {
                return $value;
            }
        };
    @endphp

    <div class="doc-title-box">
        <div class="doc-kicker">Acta de reunión</div>
        <h1>{{ $minute->title }}</h1>
        <p class="doc-subtitle">{{ $minute->code }}</p>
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
                <td class="mono">{{ $minute->code }}</td>
            </tr>
            <tr>
                <th>Fecha de reunión</th>
                <td>{{ $meetingDate }}</td>
            </tr>
            <tr>
                <th>Hora de inicio</th>
                <td>{{ $startTime }}</td>
            </tr>
            <tr>
                <th>Hora de fin</th>
                <td>{{ $endTime }}</td>
            </tr>
            <tr>
                <th>Proyecto</th>
                <td>{{ $project ? $project->code.' · '.$project->name : 'Sin proyecto asociado' }}</td>
            </tr>
            <tr>
                <th>Lugar / Enlace</th>
                <td>{{ filled($minute->location_or_link) ? $minute->location_or_link : '—' }}</td>
            </tr>
            <tr>
                <th>Creado por</th>
                <td>{{ $creator?->name ?? '—' }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section">
        <h2>Asistentes</h2>
        @if($attendees !== [])
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 65%">Nombre</th>
                        <th style="width: 35%">Rol / Cargo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($attendees as $attendee)
                        <tr>
                            <td>{{ filled($attendee['name'] ?? null) ? $attendee['name'] : '—' }}</td>
                            <td>{{ filled($attendee['role'] ?? null) ? $attendee['role'] : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin asistentes registrados.</p>
        @endif
    </div>

    <div class="section">
        <h2>Agenda de la reunión</h2>
        @if(filled($minute->agenda))
            <p>{!! nl2br(e($minute->agenda)) !!}</p>
        @else
            <p class="empty">Sin agenda registrada.</p>
        @endif
    </div>

    <div class="section">
        <h2>Notas</h2>
        @if(filled($minute->notes))
            <p>{!! nl2br(e($minute->notes)) !!}</p>
        @else
            <p class="empty">Sin notas registradas.</p>
        @endif
    </div>

    <div class="section">
        <h2>Acuerdos</h2>
        @if(filled($minute->agreements))
            <p>{!! nl2br(e($minute->agreements)) !!}</p>
        @else
            <p class="empty">Sin acuerdos registrados.</p>
        @endif
    </div>

    <div class="section">
        <h2>Compromisos y responsables</h2>
        @if($actionItems !== [])
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 44%">Compromiso</th>
                        <th style="width: 20%">Responsable</th>
                        <th style="width: 14%">Fecha límite</th>
                        <th style="width: 22%">Tarea vinculada</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($actionItems as $item)
                        <tr>
                            <td>{{ filled($item['description'] ?? null) ? $item['description'] : '—' }}</td>
                            <td>{{ filled($item['responsible'] ?? null) ? $item['responsible'] : '—' }}</td>
                            <td class="nowrap">{{ $formatDueDate($item['due_date'] ?? null) }}</td>
                            <td>{{ ! empty($item['converted_task_id']) ? 'Sí (tarea #'.$item['converted_task_id'].')' : 'No' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin compromisos registrados.</p>
        @endif
    </div>

    <table class="signature-table signature-table-single">
        <tr>
            <td>
                @if(filled($creatorSignatureDataUri))
                    <img
                        src="{{ $creatorSignatureDataUri }}"
                        alt="Firma de {{ $creator?->name ?? 'quien elaboró el acta' }}"
                        class="signature-image"
                    >
                @endif
                <div class="signature-line {{ filled($creatorSignatureDataUri) ? '' : 'signature-line-without-image' }}">
                    <div class="signature-name">{{ mb_strtoupper((string) ($creator?->name ?? '—')) }}</div>
                    @if(filled($creator?->job_title))
                        <div class="signature-meta">{{ $creator->job_title }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>
@endsection
