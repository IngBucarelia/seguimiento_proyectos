<div x-data="{ open: false }" class="space-y-4">

    <!-- Tarjeta de pruebas con estética Liquid Glass -->
    <x-glass-card class="shadow-sm">
        <div class="space-y-5">
            <div>
                <h3 class="text-lg font-semibold text-[var(--color-glass-text)] mb-1">Prueba de modal</h3>
                <p class="text-sm text-[var(--color-glass-text-muted)]">
                    Abre un <strong>x-glass-modal</strong> animado, con cierre mediante <kbd>ESC</kbd>, clic fuera
                    y scroll interno. Todo dentro de Livewire 3 + Alpine.js.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <x-glass-button variant="primary" @click="open = true">
                    Abrir modal de prueba
                </x-glass-button>
            </div>

            <!-- Modal Liquid Glass (estado gestionado por Alpine) -->
            <x-glass-modal title="Modal de prueba">
                <div class="space-y-4">
                    <p class="text-[var(--color-glass-text-muted)] leading-relaxed">
                        Este modal funciona con <strong>Livewire 3 + Alpine.js + Tailwind CSS</strong> bajo estética
                        Liquid Glass (vidrio translúcido, borde fino, sombra suave).
                    </p>
                    <div class="pt-4 border-t border-[var(--color-glass-border)]/40 space-y-2">
                        <label class="block text-sm font-medium text-[var(--color-glass-text)]">Campo de ejemplo</label>
                        <input
                            type="text"
                            placeholder="Escribe algo aquí..."
                            class="w-full rounded-xl border border-[var(--color-glass-border)] bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-3 text-sm text-[var(--color-glass-text)] focus:outline-none focus:border-[var(--color-glass-primary)] focus:ring-1 focus:ring-[var(--color-glass-primary)] transition-colors placeholder-[var(--color-glass-text-muted)]"
                        >
                    </div>
                </div>
                <x-slot name="footer">
                    <x-glass-button variant="ghost" @click="open = false">Descartar</x-glass-button>
                    <x-glass-button variant="primary" @click="open = false">Guardar cambios</x-glass-button>
                </x-slot>
            </x-glass-modal>

            <div class="mt-7 pt-6 border-t border-[var(--color-glass-border)]/50 space-y-3">
                <h4 class="text-sm font-semibold text-[var(--color-glass-text-muted)] uppercase tracking-wider">
                    Pruebas SweetAlert2
                </h4>

                <x-glass-button variant="danger" wire:click="askDelete" class="w-full sm:w-auto">
                    Probar confirmación de eliminación
                </x-glass-button>

                <x-glass-button variant="success" wire:click="showToast" class="w-full sm:w-auto">
                    Probar notificación toast
                </x-glass-button>
            </div>
        </div>
    </x-glass-card>

</div>
