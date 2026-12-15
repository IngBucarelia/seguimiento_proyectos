@props(['class' => null, 'padding' => 'p-6', 'bordered' => true])

<div class="{{ collect([
    'glass rounded-[1.3rem] overflow-hidden transition-all duration-300',
    'hover:shadow-[var(--color-glass-shadow-hover)]',
    $bordered ? 'border border-[var(--color-glass-border)]' : null,
    $class,
])->filter()->join(' ') }}">

    <div class="{{ $padding }}">{{ $slot }}</div>
</div>
