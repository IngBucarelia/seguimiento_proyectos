@props(['variant' => 'primary', 'size' => 'md', 'class' => null, 'type' => 'button'])

@php
    $base = 'inline-flex items-center justify-center rounded-xl font-medium transition-all duration-200 border border-transparent disabled:opacity-60 disabled:pointer-events-none focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2';

    $variants = [
        'primary'   => 'bg-[var(--color-glass-primary)] text-white hover:bg-[#1d4ed8] focus-visible:ring-[var(--color-glass-primary)]',
        'outline'   => 'bg-transparent text-[var(--color-glass-text)] border-[var(--color-glass-border)] hover:bg-[#f8fafc] focus-visible:ring-[var(--color-glass-primary)]',
        'danger'    => 'bg-[var(--color-glass-danger)] text-white hover:bg-[#b91c1c] focus-visible:ring-[var(--color-glass-danger)]',
        'success'   => 'bg-[var(--color-glass-success)] text-white hover:bg-[#047857] focus-visible:ring-[var(--color-glass-success)]',
        'ghost'     => 'bg-transparent text-[var(--color-glass-text-muted)] hover:bg-[#f1f5f9]',
    ];

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2 text-sm',
        'lg' => 'px-6 py-3 text-base',
    ];

    $classes = collect([
        $base,
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
        $class,
    ])->filter()->join(' ');
@endphp

<button {{ $attributes->merge(['type' => $type, 'class' => $classes]) }}>
    {{ $slot }}
</button>
