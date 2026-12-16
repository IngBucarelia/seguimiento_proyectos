<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Resultado de despliegue · {{ config('app.name', 'Laravel') }}</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: linear-gradient(135deg, #eff6ff, #f8fafc 48%, #f5f3ff); }
        .shell { width: min(1120px, calc(100% - 2rem)); margin: 0 auto; padding: 2rem 0 4rem; }
        .card { overflow: hidden; border: 1px solid #cbd5e1; border-radius: 1.25rem; background: rgba(255, 255, 255, .94); box-shadow: 0 20px 60px rgba(15, 23, 42, .10); }
        .header { padding: 1.5rem; border-bottom: 1px solid #e2e8f0; background: rgba(248, 250, 252, .8); }
        .title-row, .meta-grid, .step-title { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; }
        .title-row { justify-content: space-between; }
        h1 { margin: 0; font-size: clamp(1.4rem, 4vw, 2rem); letter-spacing: -.03em; }
        .eyebrow { margin: 0 0 .35rem; color: #2563eb; font-size: .72rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        .message { margin: .75rem 0 0; color: #475569; line-height: 1.55; }
        .badge, .step-status { display: inline-flex; align-items: center; border-radius: 999px; padding: .35rem .7rem; font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; }
        .badge-ok { color: #047857; background: #d1fae5; }
        .badge-error { color: #b91c1c; background: #fee2e2; }
        .badge-locked { color: #92400e; background: #fef3c7; }
        .content { padding: 1.5rem; display: grid; gap: 1.5rem; }
        .meta-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); align-items: stretch; }
        .meta { min-width: 0; padding: 1rem; border: 1px solid #e2e8f0; border-radius: .9rem; background: #f8fafc; }
        .meta-label, .section-label { color: #64748b; font-size: .68rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
        .meta-value { margin-top: .35rem; overflow-wrap: anywhere; font-size: .9rem; font-weight: 700; }
        .files { margin: .75rem 0 0; padding: 0; list-style: none; display: grid; gap: .4rem; }
        .files li, .empty { padding: .65rem .75rem; border: 1px solid #e2e8f0; border-radius: .65rem; background: #f8fafc; color: #334155; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: .78rem; overflow-wrap: anywhere; }
        .steps { display: grid; gap: .8rem; margin-top: .75rem; }
        .step { overflow: hidden; border: 1px solid #e2e8f0; border-radius: .9rem; }
        .step-header { padding: .8rem 1rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        .step-name { min-width: 0; font-size: .88rem; font-weight: 750; overflow-wrap: anywhere; }
        .status-ok { color: #047857; background: #d1fae5; }
        .status-error { color: #b91c1c; background: #fee2e2; }
        .status-warning { color: #92400e; background: #fef3c7; }
        .status-info { color: #1d4ed8; background: #dbeafe; }
        .status-skipped { color: #475569; background: #e2e8f0; }
        pre { margin: 0; max-height: 22rem; overflow: auto; padding: 1rem; background: #0f172a; color: #e2e8f0; font: .76rem/1.55 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; white-space: pre-wrap; overflow-wrap: anywhere; }
        @media (max-width: 640px) {
            .shell { width: min(100% - 1rem, 1120px); padding-top: .5rem; }
            .header, .content { padding: 1rem; }
            .step-header { align-items: flex-start; }
        }
    </style>
</head>
<body>
@php
    $isSuccessful = (bool) ($result['ok'] ?? false);
    $statusCode = (int) ($result['status_code'] ?? 500);
    $overallClass = $isSuccessful
        ? 'badge-ok'
        : ($statusCode === 423 ? 'badge-locked' : 'badge-error');
    $overallLabel = $isSuccessful
        ? 'Completado'
        : ($statusCode === 423 ? 'En curso' : 'Error');
    $stepStatuses = [
        'ok' => 'status-ok',
        'error' => 'status-error',
        'warning' => 'status-warning',
        'info' => 'status-info',
        'skipped' => 'status-skipped',
    ];
@endphp
<main class="shell">
    <section class="card" aria-labelledby="deploy-title">
        <header class="header">
            <div class="title-row">
                <div>
                    <p class="eyebrow">Despliegue protegido</p>
                    <h1 id="deploy-title">{{ config('app.name', 'Laravel') }}</h1>
                </div>
                <span class="badge {{ $overallClass }}">{{ $overallLabel }}</span>
            </div>
            <p class="message">{{ $result['message'] ?? 'No se recibió un mensaje de resultado.' }}</p>
        </header>

        <div class="content">
            <div class="meta-grid">
                <div class="meta">
                    <div class="meta-label">Remoto</div>
                    <div class="meta-value">{{ $result['remote'] ?? '—' }}</div>
                </div>
                <div class="meta">
                    <div class="meta-label">Rama</div>
                    <div class="meta-value">{{ $result['branch'] ?? '—' }}</div>
                </div>
                <div class="meta">
                    <div class="meta-label">Commit anterior</div>
                    <div class="meta-value">{{ $result['before_commit'] ?? 'No disponible' }}</div>
                </div>
                <div class="meta">
                    <div class="meta-label">Commit actual</div>
                    <div class="meta-value">{{ $result['after_commit'] ?? 'No disponible' }}</div>
                </div>
                <div class="meta">
                    <div class="meta-label">Ejecutado</div>
                    <div class="meta-value">{{ $result['executed_at'] ?? '—' }}</div>
                </div>
            </div>

            <section aria-labelledby="changed-files-title">
                <div id="changed-files-title" class="section-label">Archivos modificados</div>
                @if(($result['changed_files'] ?? []) !== [])
                    <ul class="files">
                        @foreach($result['changed_files'] as $changedFile)
                            <li>{{ $changedFile }}</li>
                        @endforeach
                    </ul>
                @else
                    <div class="empty">No se registraron cambios de archivos.</div>
                @endif
            </section>

            <section aria-labelledby="steps-title">
                <div id="steps-title" class="section-label">Pasos ejecutados</div>
                <div class="steps">
                    @forelse(($result['steps'] ?? []) as $step)
                        @php
                            $stepStatus = (string) ($step['status'] ?? 'info');
                            $stepClass = $stepStatuses[$stepStatus] ?? $stepStatuses['info'];
                        @endphp
                        <article class="step">
                            <div class="step-header">
                                <div class="step-name">{{ $step['name'] ?? 'Paso' }}</div>
                                <span class="step-status {{ $stepClass }}">{{ $stepStatus }}</span>
                            </div>
                            <pre>{{ $step['output'] ?? 'Sin salida.' }}</pre>
                        </article>
                    @empty
                        <div class="empty">No se ejecutaron pasos.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </section>
</main>
</body>
</html>
