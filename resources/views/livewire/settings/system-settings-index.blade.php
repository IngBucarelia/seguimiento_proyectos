@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 px-4 py-3 text-sm text-[var(--color-glass-text)] transition-colors placeholder-[var(--color-glass-text-muted)] focus:outline-none focus:ring-1';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
@endphp

<div class="mx-auto max-w-5xl space-y-5">
    <div class="relative overflow-hidden rounded-[1.6rem] border border-[var(--color-glass-border)] glass-strong p-6 shadow-[var(--color-glass-shadow-hover)] md:p-7">
        <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-[var(--color-glass-primary)]/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-[var(--color-glass-primary)]">
                    <span class="flex h-5 w-5 items-center justify-center rounded-md bg-[var(--color-glass-primary)]/10">
                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.757.426 1.757 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.757-2.924 1.757-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.757-.426-1.757-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.607 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                    Administración del sistema
                </div>
                <h1 class="mt-2 text-2xl font-bold leading-tight tracking-tight text-[var(--color-glass-text)] md:text-[28px]">
                    Configuración del Sistema
                </h1>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-[var(--color-glass-text-muted)]">
                    Administra parámetros generales desde la base de datos, sin editar archivos del servidor.
                </p>
            </div>
        </div>
    </div>

    <form wire:submit="save" class="space-y-5">
        <x-glass-card padding="p-0" class="shadow-sm">
            <div class="border-b border-[var(--color-glass-border)]/50 px-5 py-4 md:px-6">
                <h2 class="text-sm font-semibold text-[var(--color-glass-text)]">Identidad del sistema</h2>
                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                    Este nombre se mostrará en el encabezado, títulos de página y documentos que usen la configuración general.
                </p>
            </div>

            <div class="p-5 md:p-6">
                <label for="application-name" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">Nombre de la aplicación</label>
                <input
                    id="application-name"
                    type="text"
                    wire:model="applicationName"
                    maxlength="120"
                    autocomplete="organization"
                    class="{{ $inputClass }} {{ $errors->has('applicationName') ? $inputError : $inputNormal }}"
                >
                @error('applicationName')
                    <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </x-glass-card>

        <x-glass-card padding="p-0" class="shadow-sm">
            <div class="border-b border-[var(--color-glass-border)]/50 px-5 py-4 md:px-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-[var(--color-glass-text)]">Integración con OpenRouter</h2>
                        <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                            Configura la conexión desde la base de datos. El modelo gratuito predeterminado es Free Models Router.
                        </p>
                    </div>
                    <x-glass-badge variant="success">OpenRouter</x-glass-badge>
                </div>
            </div>

            <div class="grid gap-5 p-5 md:grid-cols-2 md:p-6">
                <div>
                    <label for="ai-base-url" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">Endpoint de la API</label>
                    <input
                        id="ai-base-url"
                        type="url"
                        wire:model="aiBaseUrl"
                        maxlength="500"
                        placeholder="https://openrouter.ai/api/v1"
                        autocomplete="url"
                        class="{{ $inputClass }} {{ $errors->has('aiBaseUrl') ? $inputError : $inputNormal }}"
                    >
                    <p class="mt-1.5 text-xs text-[var(--color-glass-text-muted)]">
                        URL base compatible con OpenRouter, sin incluir <code class="font-mono">/chat/completions</code>.
                    </p>
                    @error('aiBaseUrl')
                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ai-default-model" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">Modelo predeterminado</label>
                    <input
                        id="ai-default-model"
                        type="text"
                        wire:model="aiDefaultModel"
                        maxlength="200"
                        placeholder="openrouter/free"
                        class="{{ $inputClass }} {{ $errors->has('aiDefaultModel') ? $inputError : $inputNormal }}"
                    >
                    <p class="mt-1.5 text-xs text-[var(--color-glass-text-muted)]">
                        <code class="font-mono">openrouter/free</code> corresponde a <strong>Free Models Router</strong>.
                    </p>
                    @error('aiDefaultModel')
                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                        <label for="ai-api-key" class="text-sm font-medium text-[var(--color-glass-text)]">Clave API</label>
                        @if($aiApiKeyConfigured)
                            <x-glass-badge variant="success">Clave guardada</x-glass-badge>
                        @else
                            <x-glass-badge variant="warning">Sin configurar</x-glass-badge>
                        @endif
                    </div>
                    <input
                        id="ai-api-key"
                        type="password"
                        wire:model="aiApiKey"
                        maxlength="5000"
                        autocomplete="new-password"
                        placeholder="{{ $aiApiKeyConfigured ? 'Déjala vacía para conservar la clave actual' : 'Ingresa tu clave API de OpenRouter' }}"
                        class="{{ $inputClass }} {{ $errors->has('aiApiKey') ? $inputError : $inputNormal }}"
                    >
                    <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-[var(--color-glass-text-muted)]">
                            La clave se cifra antes de guardarse y nunca vuelve a mostrarse en el navegador.
                        </p>
                        @if($aiApiKeyConfigured)
                            <label class="flex shrink-0 items-center gap-2 text-xs font-medium text-[var(--color-glass-danger)]">
                                <input
                                    type="checkbox"
                                    wire:model="clearAiApiKey"
                                    class="h-4 w-4 rounded border-[var(--color-glass-border)] accent-[var(--color-glass-danger)]"
                                >
                                Eliminar clave guardada
                            </label>
                        @endif
                    </div>
                    @error('aiApiKey')
                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ai-timeout" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">Tiempo de respuesta (segundos)</label>
                    <input
                        id="ai-timeout"
                        type="number"
                        min="10"
                        max="600"
                        step="1"
                        wire:model="aiTimeout"
                        class="{{ $inputClass }} {{ $errors->has('aiTimeout') ? $inputError : $inputNormal }}"
                    >
                    @error('aiTimeout')
                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ai-models-timeout" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">Tiempo de consulta de modelos (segundos)</label>
                    <input
                        id="ai-models-timeout"
                        type="number"
                        min="10"
                        max="120"
                        step="1"
                        wire:model="aiModelsTimeout"
                        class="{{ $inputClass }} {{ $errors->has('aiModelsTimeout') ? $inputError : $inputNormal }}"
                    >
                    @error('aiModelsTimeout')
                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ai-temperature" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">Temperatura</label>
                    <input
                        id="ai-temperature"
                        type="number"
                        min="0"
                        max="2"
                        step="0.1"
                        wire:model="aiTemperature"
                        class="{{ $inputClass }} {{ $errors->has('aiTemperature') ? $inputError : $inputNormal }}"
                    >
                    @error('aiTemperature')
                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ai-models-cache" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">Caché de modelos (minutos)</label>
                    <input
                        id="ai-models-cache"
                        type="number"
                        min="1"
                        max="1440"
                        step="1"
                        wire:model="aiModelsCacheMinutes"
                        class="{{ $inputClass }} {{ $errors->has('aiModelsCacheMinutes') ? $inputError : $inputNormal }}"
                    >
                    @error('aiModelsCacheMinutes')
                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </x-glass-card>

        <x-glass-card padding="p-0" class="shadow-sm">
            <div class="border-b border-[var(--color-glass-border)]/50 px-5 py-4 md:px-6">
                <h2 class="text-sm font-semibold text-[var(--color-glass-text)]">Límites de Inteligencia Artificial</h2>
                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                    Controlan cuánto contenido puede leer la IA y cuánta información puede devolver en una sola generación.
                </p>
            </div>

            <div class="grid gap-5 p-5 md:grid-cols-2 md:p-6">
                <div class="md:col-span-2">
                    <label for="ai-max-tokens" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">Tokens máximos de salida</label>
                    <input
                        id="ai-max-tokens"
                        type="number"
                        min="1024"
                        max="131072"
                        step="1"
                        wire:model="aiMaxTokens"
                        class="{{ $inputClass }} {{ $errors->has('aiMaxTokens') ? $inputError : $inputNormal }}"
                    >
                    <p class="mt-1.5 text-xs text-[var(--color-glass-text-muted)]">
                        Un valor mayor permite respuestas más largas. El modelo seleccionado debe soportar el límite configurado.
                    </p>
                    @error('aiMaxTokens')
                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ai-max-chars-per-file" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">Caracteres por archivo</label>
                    <input
                        id="ai-max-chars-per-file"
                        type="number"
                        min="1000"
                        max="1000000"
                        step="1000"
                        wire:model="aiMaxCharsPerFile"
                        class="{{ $inputClass }} {{ $errors->has('aiMaxCharsPerFile') ? $inputError : $inputNormal }}"
                    >
                    @error('aiMaxCharsPerFile')
                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ai-max-chars-total" class="mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]">Caracteres totales</label>
                    <input
                        id="ai-max-chars-total"
                        type="number"
                        min="1000"
                        max="2000000"
                        step="1000"
                        wire:model="aiMaxCharsTotal"
                        class="{{ $inputClass }} {{ $errors->has('aiMaxCharsTotal') ? $inputError : $inputNormal }}"
                    >
                    @error('aiMaxCharsTotal')
                        <p class="mt-1 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </x-glass-card>

        <div class="flex flex-col gap-3 rounded-2xl border border-[#bfdbfe] bg-[#eff6ff]/70 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#2563eb]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="text-xs leading-relaxed text-[#1e3a8a]">
                    Esta pantalla guarda la configuración de OpenRouter en la base de datos. La clave API queda cifrada y no se devuelve al formulario después de guardarla.
                </p>
            </div>

            <x-glass-button type="submit" variant="primary" class="shrink-0 gap-2" wire:loading.attr="disabled">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                Guardar configuración
            </x-glass-button>
        </div>
    </form>
</div>
