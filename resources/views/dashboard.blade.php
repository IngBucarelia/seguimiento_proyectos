@extends('layouts.app')

@section('title', '| Dashboard')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    <!-- Cabecera del dashboard -->
    <div class="glass-strong p-6 rounded-[1.6rem] border border-[var(--color-glass-border)] shadow-[var(--color-glass-shadow-hover)]">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[var(--color-glass-text)] tracking-tight">Panel de control</h1>
                <p class="text-[var(--color-glass-text-muted)] text-sm mt-1">
                    Bienvenido de vuelta, <strong>{{ $user->name }}</strong>. Aquí podrás gestionar proyectos, tareas,
                    seguimiento diario y actas.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <x-glass-badge variant="primary">{{ ucfirst($user->getRoleNames()->first() ?? 'usuario') }}</x-glass-badge>
                <x-glass-badge variant="neutral">{{ $user->email }}</x-glass-badge>
            </div>
        </div>
    </div>

    <!-- Tarjetas de estado (placeholder Parte 1) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            ['proyectos', 'Proyectos', 'blue'],
            ['tareas', 'Tareas pendientes', 'emerald'],
            ['seguimiento', 'Seguimiento diario', 'indigo'],
            ['actas', 'Actas registradas', 'rose'],
        ] as [$key, $label, $color])
            <x-glass-card class="shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-[var(--color-glass-text-muted)] uppercase tracking-wider">{{ $label }}</p>
                        <p class="text-3xl font-bold text-[var(--color-glass-text)] mt-1">{{ $stats[$key] ?? 0 }}</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl glass-strong flex items-center justify-center border border-[var(--color-glass-border)] text-[var(--color-glass-text-muted)]">
                        @if($key === 'proyectos') 📁 @elseif($key === 'tareas') ✅ @elseif($key === 'seguimiento') 📅 @else 📄 @endif
                    </div>
                </div>
            </x-glass-card>
        @endforeach
    </div>

    <!-- Módulo de demostración (Livewire + Alpine + SweetAlert2) -->
    <div class="glass-strong p-6 rounded-[1.6rem] border border-[var(--color-glass-border)] shadow-[var(--color-glass-shadow-hover)]">
        <h2 class="text-lg font-semibold text-[var(--color-glass-text)] mb-4">Prueba de componentes (Parte 1)</h2>
        <p class="text-sm text-[var(--color-glass-text-muted)] mb-4">
            Valida que el modal Liquid Glass y las alertas SweetAlert2 funcionen antes de continuar con la Parte 2.
        </p>

        <livewire:demo-modal />
    </div>

</div>
@endsection
