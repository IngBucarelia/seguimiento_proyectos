@extends('pdf.layouts.corporate')

@section('pdfTitle', 'Directorio de Usuarios y Roles')

@section('content')
    @php
        $users = $users ?? collect();
        $stats = $stats ?? ['total' => 0, 'active' => 0, 'inactive' => 0, 'admins' => 0];
        $elaboratedBy = $generatedBy ?? null;
    @endphp

    <div class="doc-title-box">
        <div class="doc-kicker">Sistema de Seguimiento de Proyectos</div>
        <h1>Directorio de Usuarios y Roles</h1>
        <p class="doc-subtitle">Usuarios registrados: {{ $stats['total'] }}</p>
        <p class="doc-note">Generado el {{ now()->format('d/m/Y H:i') }} · Activos: {{ $stats['active'] }} · Desactivados: {{ $stats['inactive'] }}</p>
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
                <th>Total de usuarios</th>
                <td>{{ $stats['total'] }}</td>
            </tr>
            <tr>
                <th>Usuarios activos</th>
                <td>{{ $stats['active'] }}</td>
            </tr>
            <tr>
                <th>Usuarios desactivados</th>
                <td>{{ $stats['inactive'] }}</td>
            </tr>
            <tr>
                <th>Administradores</th>
                <td>{{ $stats['admins'] }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section">
        <h2>Listado de usuarios</h2>
        @if($users->isEmpty())
            <p class="empty">No hay usuarios registrados en el sistema.</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 19%">Usuario</th>
                        <th style="width: 20%">Correo electrónico</th>
                        <th style="width: 17%">Cargo / Área</th>
                        <th style="width: 11%">Rol(es)</th>
                        <th style="width: 11%">Estado</th>
                        <th style="width: 10%">Creación</th>
                        <th style="width: 12%">Desactivación</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ filled($user->job_title) ? $user->job_title : '—' }}</td>
                            <td>{{ $user->roles->pluck('name')->join(', ') ?: '—' }}</td>
                            <td>
                                <span class="badge badge-{{ $user->is_active ? 'success' : 'danger' }}">
                                    {{ $user->is_active ? 'Activo' : 'Desactivado' }}
                                </span>
                            </td>
                            <td class="nowrap">{{ $user->created_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                @if($user->is_active)
                                    —
                                @else
                                    {{ $user->deactivated_at?->format('d/m/Y H:i') ?? 'No registrada' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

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
