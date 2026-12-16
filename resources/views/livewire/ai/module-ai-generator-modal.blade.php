@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-2.5 text-sm text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors placeholder-[var(--color-glass-text-muted)]';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
@endphp

<div x-data="{ open: $wire.entangle('showModal').live }" wire:key="module-ai-generator-{{ $module }}">
    <x-glass-modal :title="'✨ Generar con IA · '.$moduleLabel" width="max-w-2xl">
        <div class="space-y-4">
            {{-- Ayuda --}}
            <div class="rounded-2xl border border-[var(--color-glass-primary)]/25 bg-[var(--color-glass-primary)]/[0.06] px-4 py-3">
                <p class="text-xs leading-relaxed text-[var(--color-glass-text-muted)]">
                    Describe lo que necesitas y la IA preparará una propuesta con los datos del módulo.
                    Podrás revisarla y ajustarla en el formulario antes de guardarla.
                </p>
                <p class="mt-1.5 text-[11px] leading-relaxed text-[var(--color-glass-text-muted)]">
                    <span class="font-semibold text-[var(--color-glass-primary)]">Ejemplo:</span> {{ $hint }}
                </p>
            </div>

            {{-- Proyecto y modelo --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @if($allowsProject)
                    <div>
                        <label for="ai-generator-project-{{ $module }}" class="mb-1.5 block text-xs font-semibold text-[var(--color-glass-text)]">
                            Proyecto asociado
                            @if($requiresProject)
                                <span class="text-[var(--color-glass-danger)]">*</span>
                            @else
                                <span class="font-normal text-[var(--color-glass-text-muted)]">(opcional)</span>
                            @endif
                        </label>
                        <select
                            id="ai-generator-project-{{ $module }}"
                            wire:model="projectId"
                            class="{{ $inputClass }} {{ $errors->has('projectId') ? $inputError : $inputNormal }}"
                        >
                            <option value="">{{ $requiresProject ? 'Selecciona un proyecto' : 'Sin proyecto específico' }}</option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->code }} · {{ $project->name }}</option>
                            @endforeach
                        </select>
                        @error('projectId')
                            <p class="mt-1 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div>
                    <label for="ai-generator-model-{{ $module }}" class="mb-1.5 block text-xs font-semibold text-[var(--color-glass-text)]">
                        Modelo IA
                    </label>
                    @if($models !== [] || true)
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
                                        : this.models.filter(model => model.toLowerCase().includes(query));
                                },
                                selectModel(model) {
                                    this.selected = model;
                                    this.search = '';
                                    this.filteredModels = this.models;
                                    this.open = false;
                                    $wire.set('model', model, false);
                                },
                            }"
                            x-init="
                                $watch('search', () => filterModels());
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
                            @keydown.escape="open = false"
                            @click.outside="open = false"
                            class="relative"
                        >
                            <!-- Trigger del select -->
                            <button
                                id="ai-generator-model-{{ $module }}"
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
                                class="{{ $inputClass }} {{ $errors->has('model') ? $inputError : $inputNormal }} cursor-pointer flex items-center justify-between transition-colors"
                                x-bind:class="{
                                    'border-[var(--color-glass-primary)]': open,
                                    'border-[var(--color-glass-border)]': !open,
                                }"
                            >
                                <span x-text="selected === '' ? 'Seleccionar modelo' : selected" class="truncate"></span>
                                <svg class="w-4 h-4 text-[var(--color-glass-text-muted)]" x-bind:class="{'rotate-180': open}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <!-- Dropdown con buscador integrado -->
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
                                class="absolute z-50 w-full mt-1 rounded-lg border border-[var(--color-glass-border)] bg-white shadow-[var(--color-glass-shadow-hover)] max-h-64 overflow-hidden flex flex-col"
                            >
                                <!-- Buscador dentro del dropdown -->
                                <div class="p-2 border-b border-[var(--color-glass-border)]/50">
                                    <div class="relative">
                                        <svg class="w-4 h-4 absolute left-2.5 top-2.5 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                        </svg>
                                        <input
                                            x-ref="modelSearch"
                                            type="text"
                                            x-model="search"
                                            placeholder="Buscar modelo..."
                                            @keydown.enter.prevent="if (filteredModels.length > 0) selectModel(filteredModels[0])"
                                            class="w-full pl-9 pr-3 py-1.5 text-xs border-none focus:outline-none bg-transparent text-[var(--color-glass-text)] placeholder-[var(--color-glass-text-muted)]"
                                        />
                                    </div>
                                </div>

                                <!-- Opciones filtradas -->
                                <div class="overflow-y-auto max-h-52">
                                    <template x-for="m in filteredModels" :key="m">
                                        <div
                                            role="option"
                                            @click.stop="selectModel(m)"
                                            x-text="m"
                                            class="px-3 py-2 text-xs cursor-pointer hover:bg-[var(--color-glass-primary)]/10 text-[var(--color-glass-text)] transition-colors"
                                            x-bind:class="{
                                                'bg-[var(--color-glass-primary)]/20 text-[var(--color-glass-primary)] font-medium': m === selected,
                                            }"
                                        ></div>
                                    </template>
                                    <template x-if="filteredModels.length === 0">
                                        <div class="px-3 py-2 text-xs text-[var(--color-glass-text-muted)] italic">No se encontraron modelos</div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    @else
                        <input
                            id="ai-generator-model-{{ $module }}"
                            type="text"
                            wire:model="model"
                            placeholder="Nombre del modelo"
                            class="{{ $inputClass }} {{ $errors->has('model') ? $inputError : $inputNormal }}"
                        />
                    @endif
                    @error('model')
                        <p class="mt-1 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if($modelsError)
                <div class="flex items-start justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50/80 px-3 py-2 text-xs leading-snug text-amber-800">
                    <span class="min-w-0 break-words">{{ $modelsError }}</span>
                    <button
                        type="button"
                        wire:click="refreshModels"
                        wire:loading.attr="disabled"
                        wire:target="refreshModels"
                        class="shrink-0 rounded-lg border border-amber-300 bg-white/70 px-2.5 py-1 text-[11px] font-semibold text-amber-800 hover:bg-white"
                    >
                        <span wire:loading.remove wire:target="refreshModels">Reintentar</span>
                        <span wire:loading wire:target="refreshModels">Cargando...</span>
                    </button>
                </div>
            @endif

            {{-- Prompt --}}
            <div>
                <label for="ai-generator-prompt-{{ $module }}" class="mb-1.5 block text-xs font-semibold text-[var(--color-glass-text)]">
                    Indica qué deseas generar <span class="text-[var(--color-glass-danger)]">*</span>
                </label>
                <textarea
                    id="ai-generator-prompt-{{ $module }}"
                    wire:model="prompt"
                    rows="5"
                    placeholder="{{ $hint }}"
                    class="{{ $inputClass }} {{ $errors->has('prompt') ? $inputError : $inputNormal }} resize-y"
                ></textarea>
                @error('prompt')
                    <p class="mt-1 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Archivos de contexto --}}
            <div>
                <label for="ai-generator-files-{{ $module }}" class="mb-1.5 block text-xs font-semibold text-[var(--color-glass-text)]">
                    Archivos de contexto <span class="font-normal text-[var(--color-glass-text-muted)]">(opcional)</span>
                </label>
                <label
                    for="ai-generator-files-{{ $module }}"
                    class="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-2xl border border-dashed border-[var(--color-glass-border)] bg-[var(--color-glass-surface)]/40 px-4 py-5 text-center transition-colors hover:bg-[var(--color-glass-surface)]/70"
                >
                    <svg class="h-6 w-6 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    <span class="text-xs font-medium text-[var(--color-glass-text)]">Haz clic para adjuntar archivos</span>
                    <span class="text-[11px] text-[var(--color-glass-text-muted)]">
                        PDF, MD, TXT o JSON · máx. {{ (int) config('ai.uploads.max_files', 5) }} archivos
                    </span>
                    <span wire:loading wire:target="contextFiles" class="text-[11px] font-medium text-[var(--color-glass-primary)]">
                        Validando archivos...
                    </span>
                </label>
                <input
                    id="ai-generator-files-{{ $module }}"
                    key="ai-generator-files-{{ $module }}-{{ $contextInputKey }}"
                    type="file"
                    wire:model="contextFiles"
                    multiple
                    accept=".pdf,.md,.txt,.json,application/pdf,text/plain,text/markdown,application/json"
                    class="sr-only"
                />

                @if($contextFiles !== [])
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @foreach($contextFiles as $fileIndex => $file)
                            <span
                                wire:key="ai-generator-file-{{ $module }}-{{ $fileIndex }}"
                                class="inline-flex max-w-full items-center gap-1.5 rounded-full border border-[var(--color-glass-border)] bg-white/75 py-1 pl-3 pr-1.5 text-[11px] text-[var(--color-glass-text)]"
                            >
                                <span class="max-w-[220px] truncate">{{ method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : 'Archivo' }}</span>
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
                    <p class="mt-1.5 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                @enderror
                @error('contextFiles.*')
                    <p class="mt-1.5 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                @enderror
            </div>

            @if($errorMessage)
                <div class="rounded-xl border border-red-200 bg-red-50/80 px-3.5 py-2.5 text-xs leading-relaxed text-red-700">
                    {{ $errorMessage }}
                </div>
            @endif
        </div>

        <x-slot name="footer">
            <x-glass-button variant="ghost" type="button" wire:click="close" wire:loading.attr="disabled" wire:target="generate">
                Cancelar
            </x-glass-button>
            <x-glass-button
                variant="primary"
                type="button"
                wire:click="generate"
                wire:loading.attr="disabled"
                wire:target="generate"
                class="gap-2"
            >
                <svg wire:loading.remove wire:target="generate" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                </svg>
                <svg wire:loading wire:target="generate" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span wire:loading.remove wire:target="generate">Generar propuesta</span>
                <span wire:loading wire:target="generate">Generando con IA...</span>
            </x-glass-button>
        </x-slot>
    </x-glass-modal>
</div>
