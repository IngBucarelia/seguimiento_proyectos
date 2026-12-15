@php
    $minuteDate = $minute->meeting_date?->format('d/m/Y') ?? '—';
    $schedule = ($minute->start_time || $minute->end_time)
        ? (($minute->start_time ? substr((string) $minute->start_time, 0, 5) : '--:--').' – '.($minute->end_time ? substr((string) $minute->end_time, 0, 5) : '--:--'))
        : 'Sin horario definido';
    $attendees = is_array($minute->attendees) ? $minute->attendees : [];
    $actionItems = is_array($minute->action_items) ? $minute->action_items : [];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Acta de reunión {{ $minute->code }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; font-size: 12px; line-height: 1.5; margin: 0; padding: 32px; }
        .header { border-bottom: 3px solid #2563eb; padding-bottom: 16px; margin-bottom: 20px; }
        .eyebrow { color: #2563eb; font-size: 10px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; }
        h1 { font-size: 20px; margin: 6px 0 4px; }
        .muted { color: #64748b; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .meta td { padding: 6px 8px; border: 1px solid #cbd5e1; vertical-align: top; }
        .meta .label { width: 20%; background: #f1f5f9; color: #475569; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; }
        h2 { font-size: 12px; text-transform: uppercase; letter-spacing: .8px; color: #1e3a8a; margin: 20px 0 8px; }
        p { margin: 0 0 8px; }
        .box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px; white-space: pre-line; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #f1f5f9; color: #334155; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; text-align: left; padding: 7px 8px; border: 1px solid #cbd5e1; }
        table.data td { padding: 7px 8px; border: 1px solid #cbd5e1; vertical-align: top; }
        .footer { margin-top: 24px; padding-top: 12px; border-top: 1px solid #cbd5e1; color: #64748b; font-size: 10px; text-align: right; }
        @media print {
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="eyebrow">Acta de reunión</div>
        <h1>{{ $minute->title }}</h1>
        <div class="muted">Código: <strong>{{ $minute->code }}</strong></div>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Fecha</td>
            <td>{{ $minuteDate }}</td>
            <td class="label">Horario</td>
            <td>{{ $schedule }}</td>
        </tr>
        <tr>
            <td class="label">Proyecto</td>
            <td>{{ $minute->project ? $minute->project->code.' · '.$minute->project->name : 'General / Sin proyecto' }}</td>
            <td class="label">Lugar / Enlace</td>
            <td>{{ $minute->location_or_link ?: 'No especificado' }}</td>
        </tr>
        <tr>
            <td class="label">Registrada por</td>
            <td colspan="3">{{ $minute->creator?->name ?? 'Sistema' }}</td>
        </tr>
    </table>

    <h2>Asistentes</h2>
    @if($attendees === [])
        <p class="muted">Sin asistentes registrados.</p>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 45%;">Nombre</th>
                    <th>Rol / Área</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attendees as $attendee)
                    @continue(! is_array($attendee))
                    <tr>
                        <td>{{ $attendee['name'] ?? '—' }}</td>
                        <td>{{ ! empty($attendee['role']) ? $attendee['role'] : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Agenda / Temas</h2>
    <div class="box">{{ $minute->agenda ?: 'Sin agenda registrada.' }}</div>

    <h2>Desarrollo / Notas</h2>
    <div class="box">{{ $minute->notes ?: 'Sin notas registradas.' }}</div>

    <h2>Acuerdos y decisiones</h2>
    <div class="box">{{ $minute->agreements ?: 'Sin acuerdos registrados.' }}</div>

    <h2>Compromisos y tareas acordadas</h2>
    @if($actionItems === [])
        <p class="muted">Sin compromisos registrados.</p>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 46%;">Compromiso</th>
                    <th style="width: 22%;">Responsable</th>
                    <th style="width: 16%;">Fecha límite</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach($actionItems as $item)
                    @continue(! is_array($item))
                    @php
                        $dueDate = trim((string) ($item['due_date'] ?? ''));
                        $formattedDueDate = 'Sin fecha';

                        if ($dueDate !== '') {
                            try {
                                $formattedDueDate = \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', $dueDate)?->format('d/m/Y') ?? $dueDate;
                            } catch (\Throwable) {
                                $formattedDueDate = $dueDate;
                            }
                        }

                        $convertedTaskId = ! empty($item['converted_task_id']) ? (int) $item['converted_task_id'] : null;
                    @endphp
                    <tr>
                        <td>{{ $item['description'] ?? '—' }}</td>
                        <td>{{ ! empty($item['responsible']) ? $item['responsible'] : 'Sin asignar' }}</td>
                        <td>{{ $formattedDueDate }}</td>
                        <td>{{ $convertedTaskId !== null ? 'Convertido en tarea #'.$convertedTaskId : 'Pendiente' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">Documento generado desde el sistema {{ config('app.name', 'SeguimientoProyectos') }}</div>
</body>
</html>
