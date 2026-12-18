@php
    $canUseAi = auth()->user()?->hasAnyRole(['admin', 'colaborador']) ?? false;
@endphp

@if($canUseAi)
<div
    class="fixed bottom-5 right-5 z-40 flex flex-col items-end gap-3"
    x-data="{
        scrollToBottom(force = false) {
            this.$nextTick(() => {
                const el = this.$refs.messages;
                if (el) {
                    if (force || el.scrollHeight - el.scrollTop - el.clientHeight < 180) {
                        el.scrollTop = el.scrollHeight;
                    }
                }
            });
        }
    }"
    x-effect="scrollToBottom($wire.messages.length)"
>
    {{-- Panel del asistente --}}
    @if($isOpen)
        <div
            wire:key="ai-assistant-panel"
            class="glass-strong flex h-[min(76vh,720px)] w-[calc(100vw-2.5rem)] max-w-md flex-col overflow-hidden rounded-[1.6rem] border border-[var(--color-glass-border)] shadow-[var(--color-glass-shadow-hover)]"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        >
            {{-- Cabecera --}}
            <div class="flex items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/60 px-4 py-3">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[var(--color-glass-primary)] to-violet-500 text-base text-white shadow-sm">
                        ✨
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-[var(--color-glass-text)]">Asistente IA</p>
                        <p class="truncate text-[11px] text-[var(--color-glass-text-muted)]">Crea registros con confirmación previa</p>
                    </div>
                </div>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        wire:click="clearHistory"
                        wire:confirm="¿Deseas limpiar el historial de esta conversación?"
                        class="rounded-lg p-1.5 text-[var(--color-glass-text-muted)] transition-colors hover:bg-[rgba(0,0,0,0.06)]"
                        title="Limpiar historial"
                        aria-label="Limpiar historial"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        wire:click="close"
                        class="rounded-lg p-1.5 text-[var(--color-glass-text-muted)] transition-colors hover:bg-[rgba(0,0,0,0.06)]"
                        title="Cerrar"
                        aria-label="Cerrar asistente"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Configuración: modelo y proyecto --}}
            <div class="space-y-2 border-b border-[var(--color-glass-border)]/60 bg-white/30 px-4 py-3">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <div>
                        <label for="ai-floating-model" class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-[var(--color-glass-text-muted)]">
                            Modelo IA
                        </label>
                        @if($models !== [])
                            <div
                                x-data="{
                                    open: false,
                                    search: '',
                                    models: @js($models),
                                    filteredModels: @js($models),
                                    selected: @js($model),
                                    filterModels() {
                                        const query = this.search.trim().toLowerCase();
                                        this.filteredModels = query === ''
                                            ? this.models
                                            : this.models.filter(model => (model === 'openrouter/free' ? 'Free Models Router' : model).toLowerCase().includes(query));
                                    },
                                    selectModel(model) {
                                        this.selected = model;
                                        this.search = '';
                                        this.filteredModels = this.models;
                                        this.open = false;
                                        $wire.set('model', model, true);
                                    },
                                }"
                                x-init="
                                    $watch(() => $wire.models, (newModels) => {
                                        models = Array.isArray(newModels) ? newModels : [];
                                        filteredModels = models;
                                        if (models.length > 0 && selected === '') {
                                            selected = models[0];
                                        }
                                    });
                                    $watch(() => $wire.model, (newModel) => {
                                        if (typeof newModel === 'string' && newModel !== '') {
                                            selected = newModel;
                                        }
                                    });
                                "
                                @keydown.escape.stop="open = false"
                                @click.outside="open = false"
                                class="relative"
                            >
                                <button
                                    id="ai-floating-model"
                                    type="button"
                                    @click.stop="
                                        open = !open;
                                        if (open) {
                                            search = '';
                                            filteredModels = models;
                                            $nextTick(() => $refs.modelSearch && $refs.modelSearch.focus());
                                        }
                                    "
                                    :aria-expanded="open"
                                    aria-haspopup="listbox"
                                    class="flex w-full items-center justify-between rounded-lg border bg-white/70 px-2.5 py-2.5 text-xs text-[var(--color-glass-text)] transition-colors focus:outline-none"
                                    x-bind:class="{
                                        'border-[var(--color-glass-primary)]': open,
                                        'border-[var(--color-glass-border)]': !open,
                                    }"
                                >
                                    <span x-text="selected === '' ? 'Seleccionar modelo' : (selected === 'openrouter/free' ? 'Free Models Router' : selected)" class="truncate"></span>
                                    <svg class="h-4 w-4 shrink-0 text-[var(--color-glass-text-muted)]" x-bind:class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <div
                                    x-show="open"
                                    role="listbox"
                                    x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="opacity-0 translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-150"
                                    x-transition:leave-start="opacity-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 translate-y-1"
                                    @click.stop
                                    class="absolute z-50 mt-1 flex max-h-64 w-full flex-col overflow-hidden rounded-lg border border-[var(--color-glass-border)] bg-white shadow-[var(--color-glass-shadow-hover)]"
                                >
                                    <div class="border-b border-[var(--color-glass-border)]/50 p-2">
                                        <div class="relative">
                                            <svg class="absolute left-2.5 top-2.5 h-4 w-4 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                            </svg>
                                            <input
                                                x-ref="modelSearch"
                                                type="text"
                                                x-model="search"
                                                @input="filterModels()"
                                                @keydown.enter.prevent="if (filteredModels.length > 0) selectModel(filteredModels[0])"
                                                placeholder="Buscar modelo..."
                                                class="w-full border-none bg-transparent py-1.5 pl-9 pr-3 text-xs text-[var(--color-glass-text)] placeholder-[var(--color-glass-text-muted)] focus:outline-none"
                                            />
                                        </div>
                                    </div>

                                    <div class="max-h-52 overflow-y-auto">
                                        <template x-for="availableModel in filteredModels" :key="availableModel">
                                            <div
                                                role="option"
                                                @click.stop="selectModel(availableModel)"
                                                x-text="availableModel === 'openrouter/free' ? 'Free Models Router' : availableModel"
                                                class="cursor-pointer px-3 py-2 text-xs text-[var(--color-glass-text)] transition-colors hover:bg-[var(--color-glass-primary)]/10"
                                                x-bind:class="{
                                                    'bg-[var(--color-glass-primary)]/20 text-[var(--color-glass-primary)] font-medium': availableModel === selected,
                                                }"
                                            ></div>
                                        </template>
                                        <template x-if="filteredModels.length === 0">
                                            <div class="px-3 py-2 text-xs italic text-[var(--color-glass-text-muted)]">No se encontraron modelos</div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        @else
                            <input
                                id="ai-floating-model"
                                type="text"
                                wire:model="model"
                                placeholder="Nombre del modelo"
                                class="w-full rounded-lg border border-[var(--color-glass-border)] bg-white/70 px-2.5 py-1.5 text-xs text-[var(--color-glass-text)] placeholder-[var(--color-glass-text-muted)] focus:border-[var(--color-glass-primary)] focus:outline-none focus:ring-1 focus:ring-[var(--color-glass-primary)]"
                            />
                        @endif
                        @error('model')
                            <p class="mt-1 text-[11px] text-[var(--color-glass-danger)]">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="ai-floating-project" class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-[var(--color-glass-text-muted)]">
                            Proyecto (opcional)
                        </label>
                        <select
                            id="ai-floating-project"
                            wire:model="projectId"
                            class="w-full rounded-lg border border-[var(--color-glass-border)] bg-white/70 px-2.5 py-1.5 text-xs text-[var(--color-glass-text)] focus:border-[var(--color-glass-primary)] focus:outline-none focus:ring-1 focus:ring-[var(--color-glass-primary)]"
                        >
                            <option value="">Sin proyecto específico</option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                            @endforeach
                        </select>
                        @error('projectId')
                            <p class="mt-1 text-[11px] text-[var(--color-glass-danger)]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if($modelsError)
                    <div class="flex items-start justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50/80 px-2.5 py-2 text-[11px] leading-snug text-amber-800">
                        <span class="min-w-0 break-words">{{ $modelsError }}</span>
                        <button
                            type="button"
                            wire:click="refreshModels"
                            wire:loading.attr="disabled"
                            wire:target="refreshModels"
                            class="shrink-0 rounded-md border border-amber-300 bg-white/70 px-2 py-1 font-semibold text-amber-800 hover:bg-white"
                        >
                            Reintentar
                        </button>
                    </div>
                @elseif($models !== [])
                    <div class="flex justify-end">
                        <button
                            type="button"
                            wire:click="refreshModels"
                            wire:loading.attr="disabled"
                            wire:target="refreshModels"
                            class="text-[11px] font-medium text-[var(--color-glass-primary)] hover:underline disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="refreshModels">Actualizar modelos</span>
                            <span wire:loading wire:target="refreshModels">Actualizando...</span>
                        </button>
                    </div>
                @endif
            </div>

            {{-- Historial --}}
            <div
                x-ref="messages"
                wire:key="ai-floating-messages"
                class="flex-1 space-y-3 overflow-y-auto px-4 py-3"
            >
                @if($messages === [])
                    <div class="rounded-2xl border border-dashed border-[var(--color-glass-border)] bg-white/40 p-4 text-center">
                        <p class="text-2xl" aria-hidden="true">🤖</p>
                        <p class="mt-2 text-sm font-semibold text-[var(--color-glass-text)]">¿Qué deseas registrar?</p>
                        <p class="mt-1 text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                            Pídeme crear proyectos, tareas, seguimiento diario, actas, ERS o mejoras.
                            Te mostraré una vista previa antes de guardar en el sistema.
                        </p>
                    </div>
                @endif

                @foreach($messages as $index => $message)
                    @php
                        $role = (string) ($message['role'] ?? 'assistant');
                        $isUser = $role === 'user';
                    @endphp
                    <div wire:key="ai-floating-message-{{ $index }}" class="flex {{ $isUser ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[88%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed shadow-sm {{ $isUser ? 'bg-[var(--color-glass-primary)] text-white' : 'border border-[var(--color-glass-border)] bg-white/75 text-[var(--color-glass-text)]' }}">
                            @if(! $isUser && ! empty($message['module_label']))
                                <p class="mb-1 inline-flex items-center gap-1 rounded-full bg-[var(--color-glass-primary)]/10 px-2 py-0.5 text-[10px] font-semibold text-[var(--color-glass-primary)]">
                                    {{ $message['module_label'] }}
                                </p>
                            @endif
                            <div class="whitespace-pre-line break-words">{{ $message['content'] ?? '' }}</div>
                        </div>
                    </div>
                @endforeach

                {{-- Indicador de carga --}}
                <div wire:loading.flex wire:target="sendMessage,confirmSave" class="items-start justify-start">
                    <div class="inline-flex items-center gap-2 rounded-2xl border border-[var(--color-glass-border)] bg-white/75 px-3.5 py-2.5 text-xs text-[var(--color-glass-text-muted)] shadow-sm">
                        <svg class="h-3.5 w-3.5 animate-spin text-[var(--color-glass-primary)]" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="confirmSave">Consultando a la IA...</span>
                        <span wire:loading wire:target="confirmSave">Guardando registro...</span>
                    </div>
                </div>
            </div>

            {{-- Vista previa de la propuesta --}}
            @if($preview)
                <div class="border-t border-[var(--color-glass-border)]/60 bg-white/55 px-4 py-3">
                    <div class="rounded-2xl border border-[var(--color-glass-primary)]/30 bg-white/85 p-3 shadow-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-glass-primary)]">
                                    Vista previa · {{ $preview['label'] ?? '' }}
                                </p>
                                <p class="mt-0.5 truncate text-sm font-semibold text-[var(--color-glass-text)]">
                                    {{ $preview['preview']['title'] ?? '' }}
                                </p>
                            </div>
                            <button
                                type="button"
                                wire:click="dismissPreview"
                                class="shrink-0 rounded-lg p-1 text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.06)]"
                                title="Descartar propuesta"
                                aria-label="Descartar propuesta"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        @if(! empty($preview['summary']))
                            <p class="mt-1.5 text-[11px] leading-snug text-[var(--color-glass-text-muted)]">
                                {{ \Illuminate\Support\Str::limit((string) $preview['summary'], 220) }}
                            </p>
                        @endif

                        <div class="mt-2 max-h-36 space-y-1 overflow-y-auto pr-1">
                            @foreach(($preview['preview']['lines'] ?? []) as $line)
                                <div class="grid grid-cols-[88px_1fr] gap-2 text-[11px] leading-snug">
                                    <span class="font-semibold text-[var(--color-glass-text-muted)]">{{ $line['label'] ?? '' }}</span>
                                    <span class="break-words text-[var(--color-glass-text)]">{{ $line['value'] ?? '—' }}</span>
                                </div>
                            @endforeach
                        </div>

                        @if($previewRequiresProject && blank($projectId))
                            <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50/80 px-2.5 py-1.5 text-[11px] text-amber-800">
                                Este módulo requiere un proyecto asociado. Selecciónalo arriba antes de guardar.
                            </p>
                        @endif

                        @error('preview')
                            <p class="mt-2 text-[11px] text-[var(--color-glass-danger)]">{{ $message }}</p>
                        @enderror

                        <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
                            <x-glass-button variant="ghost" size="sm" type="button" wire:click="dismissPreview">
                                Descartar
                            </x-glass-button>
                            <x-glass-button
                                variant="success"
                                size="sm"
                                type="button"
                                wire:click="confirmSave"
                                wire:loading.attr="disabled"
                                wire:target="confirmSave"
                                class="gap-1.5"
                            >
                                <svg wire:loading.remove wire:target="confirmSave" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <svg wire:loading wire:target="confirmSave" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span wire:loading.remove wire:target="confirmSave">Confirmar y Guardar en el Sistema</span>
                                <span wire:loading wire:target="confirmSave">Guardando...</span>
                            </x-glass-button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Último registro guardado --}}
            @if($lastSaved)
                <div class="border-t border-[var(--color-glass-border)]/60 bg-emerald-50/70 px-4 py-3">
                    <div class="rounded-2xl border border-emerald-200 bg-white/85 p-3 shadow-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-glass-success)]">Guardado correctamente</p>
                                <p class="mt-0.5 break-words text-xs font-semibold text-[var(--color-glass-text)]">{{ $lastSaved['label'] }}</p>
                            </div>
                            <button
                                type="button"
                                wire:click="dismissSaved"
                                class="shrink-0 rounded-lg p-1 text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.06)]"
                                title="Cerrar aviso"
                                aria-label="Cerrar aviso"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <a
                                href="{{ $lastSaved['record_url'] }}"
                                class="inline-flex items-center gap-1 rounded-lg border border-[var(--color-glass-border)] bg-white/80 px-2.5 py-1 text-[11px] font-medium text-[var(--color-glass-text)] hover:bg-white"
                            >
                                Ver registro
                            </a>
                            @if(! empty($lastSaved['pdf_url']))
                                <a
                                    href="{{ $lastSaved['pdf_url'] }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 rounded-lg border border-[var(--color-glass-border)] bg-white/80 px-2.5 py-1 text-[11px] font-medium text-[var(--color-glass-text)] hover:bg-white"
                                >
                                    Abrir PDF
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            {{-- Error visible --}}
            @if($errorMessage)
                <div class="border-t border-[var(--color-glass-border)]/60 bg-red-50/80 px-4 py-2 text-[11px] leading-snug text-red-700">
                    {{ $errorMessage }}
                </div>
            @endif

            {{-- Adjuntos --}}
            <div class="border-t border-[var(--color-glass-border)]/60 bg-white/35 px-4 py-2.5">
                <div class="flex flex-wrap items-center gap-2">
                    <label
                        for="ai-floating-files"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/70 px-2.5 py-1.5 text-[11px] font-medium text-[var(--color-glass-text)] transition-colors hover:bg-white"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                        </svg>
                        Adjuntar contexto
                    </label>
                    <input
                        id="ai-floating-files"
                        key="ai-floating-files-{{ $contextInputKey }}"
                        type="file"
                        wire:model="contextFiles"
                        multiple
                        accept=".pdf,.md,.txt,.json,application/pdf,text/plain,text/markdown,application/json"
                        class="sr-only"
                    />
                    <span class="text-[10px] text-[var(--color-glass-text-muted)]">
                        PDF, MD, TXT o JSON · máx. {{ (int) config('ai.uploads.max_files', 5) }} archivos
                    </span>
                    <span wire:loading wire:target="contextFiles" class="text-[10px] font-medium text-[var(--color-glass-primary)]">
                        Validando archivos...
                    </span>
                </div>

                @if($contextFiles !== [])
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach($contextFiles as $fileIndex => $file)
                            <span
                                wire:key="ai-floating-file-{{ $fileIndex }}"
                                class="inline-flex max-w-full items-center gap-1 rounded-full border border-[var(--color-glass-border)] bg-white/80 py-1 pl-2.5 pr-1 text-[10px] text-[var(--color-glass-text)]"
                            >
                                <span class="max-w-[190px] truncate">{{ method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : 'Archivo' }}</span>
                                <button
                                    type="button"
                                    wire:click="removeContextFile({{ $fileIndex }})"
                                    class="rounded-full p-0.5 text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.08)]"
                                    title="Quitar archivo"
                                    aria-label="Quitar archivo"
                                >
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </span>
                        @endforeach
                    </div>
                @endif

                @error('contextFiles')
                    <p class="mt-1.5 text-[11px] text-[var(--color-glass-danger)]">{{ $message }}</p>
                @enderror
                @error('contextFiles.*')
                    <p class="mt-1.5 text-[11px] text-[var(--color-glass-danger)]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Entrada --}}
            <div class="border-t border-[var(--color-glass-border)]/60 bg-white/50 p-3">
                <div class="flex items-end gap-2">
                    <textarea
                        wire:model="input"
                        rows="2"
                        placeholder="Ej.: Crea una tarea de alta prioridad para... (Shift+Enter para nueva línea)"
                        x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.sendMessage(); }"
                        class="max-h-32 min-h-[46px] flex-1 resize-y rounded-xl border border-[var(--color-glass-border)] bg-white/80 px-3 py-2.5 text-xs text-[var(--color-glass-text)] placeholder-[var(--color-glass-text-muted)] focus:border-[var(--color-glass-primary)] focus:outline-none focus:ring-1 focus:ring-[var(--color-glass-primary)]"
                    ></textarea>
                    <x-glass-button
                        variant="primary"
                        type="button"
                        wire:click="sendMessage"
                        wire:loading.attr="disabled"
                        wire:target="sendMessage"
                        class="h-[46px] shrink-0 gap-1.5 px-3"
                        aria-label="Enviar mensaje"
                    >
                        <svg wire:loading.remove wire:target="sendMessage" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        <svg wire:loading wire:target="sendMessage" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                    </x-glass-button>
                </div>
                @error('input')
                    <p class="mt-1.5 text-[11px] text-[var(--color-glass-danger)]">{{ $message }}</p>
                @enderror
            </div>
        </div>
    @endif

    {{-- Botón flotante --}}
    <button
        type="button"
        @if($isOpen) wire:click="close" @else wire:click="open" @endif
        wire:loading.attr="disabled"
        wire:target="open"
        class="group relative flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-[var(--color-glass-primary)] to-violet-600 text-white shadow-[0_10px_30px_rgba(37,99,235,0.40)] transition-transform duration-200 hover:scale-105 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] focus-visible:ring-offset-2"
        aria-label="{{ $isOpen ? 'Cerrar asistente de IA' : 'Abrir asistente de IA' }}"
        title="Asistente IA"
    >
        @if($isOpen)
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        @else
            <span class="text-2xl leading-none" aria-hidden="true">✨</span>
            <span class="absolute -right-0.5 -top-0.5 flex h-3.5 w-3.5">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex h-3.5 w-3.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>
            </span>
        @endif
    </button>
</div>
@endif
