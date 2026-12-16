@props([
    'title' => 'Modal',
    'class' => null,
    'width' => 'max-w-2xl',
    'openProperty' => null,
])

@php
    $visibilityExpression = $openProperty !== null
        ? '$wire.'.$openProperty
        : 'open';
    $closeExpression = $openProperty !== null
        ? "\$wire.set('{$openProperty}', false)"
        : 'open = false';
@endphp

<!-- Sin open-property, el estado open/close lo gestiona Alpine en el componente padre. -->
<!-- Se teletransporta a body para que ancestros con backdrop-filter/overflow no rompan el position: fixed. -->
<template x-teleport="body">
<div
    x-show="{{ $visibilityExpression }}"
    x-cloak
    @keydown.escape="{{ $closeExpression }}"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 md:p-6"
>
    <!-- Fondo vidrio difuminado -->
    <div
        @click="{{ $closeExpression }}"
        class="absolute inset-0 bg-black/35 backdrop-blur-sm transition-opacity duration-200"
        aria-hidden="true"
    ></div>

    <!-- Panel modal -->
    <div
        @click.stop
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-92 translate-y-6"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-92 translate-y-6"
        class="{{ collect([
            'glass-strong rounded-[1.6rem] border border-[var(--color-glass-border)] shadow-[var(--color-glass-shadow-hover)] flex flex-col overflow-hidden',
            'animate-[modal-enter_220ms_ease-out_forwards]',
            $width,
            $class,
        ])->filter()->join(' ') }}"
    >
        <!-- Cabecera -->
        <div class="p-6 border-b border-[var(--color-glass-border)]/50 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-[var(--color-glass-text)] tracking-tight">{{ $title }}</h3>
            <button
                type="button"
                @click="{{ $closeExpression }}"
                class="rounded-xl p-2 hover:bg-[rgba(0,0,0,0.06)] transition-colors flex items-center justify-center"
                aria-label="Cerrar modal"
            >
                <svg class="w-5 h-5 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Cuerpo (con scroll interno propio) -->
        <div class="p-6 overflow-y-auto max-h-[70vh]">{{ $slot }}</div>

        <!-- Pie (slot opcional) -->
        @if(isset($footer))
            <div class="p-6 border-t border-[var(--color-glass-border)]/50 flex justify-end gap-2">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>
</template>
