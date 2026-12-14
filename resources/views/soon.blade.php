@extends('layouts.app')

@section('title', '| {{ ucfirst($modulo) }}')

@section('content')
<div class="max-w-xl mx-auto">
    <x-glass-card class="shadow-sm">
        <div class="flex flex-col items-center justify-center text-center py-10">
            <div class="w-16 h-16 rounded-2xl glass-strong flex items-center justify-center mb-4 border border-[var(--color-glass-border)]">
                <svg class="w-8 h-8 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-6 6M20 6l-3 3 6 6" />
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-[var(--color-glass-text)] mb-2">{{ ucfirst($modulo) }}</h2>
            <p class="text-[var(--color-glass-text-muted)] text-sm mb-6">Este módulo estará disponible próximamente en la siguiente parte del desarrollo.</p>

            <a href="{{ route('dashboard') }}" class="x-glass-button-primary inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[var(--color-glass-primary)] text-white font-medium hover:bg-[#1d4ed8] transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                Volver al Dashboard
            </a>
        </div>
    </x-glass-card>
</div>
@endsection
