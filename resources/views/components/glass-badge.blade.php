@props(['variant' => 'neutral', 'class' => null])

@php
    $variants = [
        'neutral'  => 'bg-[#e2e8f0] text-[var(--color-glass-text-muted)] border border-[rgba(0,0,0,0.06)]',
        'primary'  => 'bg-[#dbeafe] text-[var(--color-glass-primary)] border border-[rgba(37,99,235,0.20)]',
        'success'  => 'bg-[#d1fae5] text-[var(--color-glass-success)] border border-[rgba(5,150,105,0.20)]',
        'danger'   => 'bg-[#fee2e2] text-[var(--color-glass-danger)] border border-[rgba(220,38,38,0.20)]',
        'warning'  => 'bg-[#fef3c7] text-[var(--color-glass-warning)] border border-[rgba(217,119,6,0.20)]',
        'info'     => 'bg-[#e0f2fe] text-[#0369a1] border border-[rgba(3,105,161,0.20)]',
    ];

    $classes = collect([
        'inline-flex items-center rounded-full border px-3 py-0.5 text-xs font-medium leading-none',
        $variants[$variant] ?? $variants['neutral'],
        $class,
    ])->filter()->join(' ');
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</span>
