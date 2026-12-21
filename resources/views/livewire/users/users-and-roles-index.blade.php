@php
    $inputClass = 'w-full rounded-xl border bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-2.5 text-sm text-[var(--color-glass-text)] focus:outline-none focus:ring-1 transition-colors placeholder-[var(--color-glass-text-muted)]';
    $inputNormal = 'border-[var(--color-glass-border)] focus:border-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]';
    $inputError = 'border-[var(--color-glass-danger)] focus:border-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]';
    $smallLabelClass = 'mb-1 block text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]';
    $labelClass = 'mb-1.5 block text-sm font-medium text-[var(--color-glass-text)]';
    $currentUserId = auth()->id();

    $kpis = [
        [
            'label' => 'Total de usuarios',
            'value' => $stats['total'],
            'hint' => 'Registrados en el sistema',
            'color' => '#2563eb',
            'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
        ],
        [
            'label' => 'Activos',
            'value' => $stats['active'],
            'hint' => 'Con acceso al sistema',
            'color' => '#059669',
            'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'label' => 'Desactivados',
            'value' => $stats['inactive'],
            'hint' => 'Sin acceso, con historial',
            'color' => '#dc2626',
            'icon' => 'M18.364 18.364A9 9 0 105.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636',
        ],
        [
            'label' => 'Administradores',
            'value' => $stats['admins'],
            'hint' => 'Con rol admin',
            'color' => '#7c3aed',
            'icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
        ],
    ];

    $kpiCellBorders = [
        'border-b border-r xl:border-b-0',
        'border-b xl:border-b-0 xl:border-r',
        'border-r',
        '',
    ];
@endphp

<div class="mx-auto max-w-7xl space-y-5">

    {{-- Encabezado --}}
    <div class="relative overflow-hidden rounded-[1.6rem] border border-[var(--color-glass-border)] glass-strong p-6 shadow-[var(--color-glass-shadow-hover)] md:p-7">
        <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-[var(--color-glass-primary)]/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-[var(--color-glass-primary)]">
                    <span class="flex h-5 w-5 items-center justify-center rounded-md bg-[var(--color-glass-primary)]/10">
                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </span>
                    Administración del sistema
                </div>
                <h1 class="mt-2 text-2xl font-bold leading-tight tracking-tight text-[var(--color-glass-text)] md:text-[28px]">
                    Usuarios y Roles
                </h1>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-[var(--color-glass-text-muted)]">
                    Gestiona las cuentas internas, sus roles y permisos. Los usuarios se desactivan en lugar de eliminarse para preservar la trazabilidad histórica del sistema.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2 self-start sm:self-auto">
                <x-glass-button variant="primary" wire:click="openCreateUserModal" class="gap-2">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nuevo Usuario
                </x-glass-button>

                <a
                    href="{{ route('users.report.generate') }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-transparent bg-[var(--color-glass-success)] px-4 py-2 text-sm font-medium text-white transition-all duration-200 hover:bg-[#047857] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-success)] focus-visible:ring-offset-2"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    PDF Directorio
                </a>
            </div>
        </div>
    </div>

    {{-- Pestañas --}}
    <div class="flex w-fit flex-wrap gap-1.5 rounded-2xl border border-[var(--color-glass-border)] glass-strong p-1.5 shadow-sm" role="tablist" aria-label="Secciones de administración">
        <button
            type="button"
            role="tab"
            aria-selected="{{ $activeTab === 'users' ? 'true' : 'false' }}"
            wire:click="setTab('users')"
            class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] {{ $activeTab === 'users' ? 'bg-[var(--color-glass-primary)] text-white shadow-sm' : 'text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.04)] hover:text-[var(--color-glass-text)]' }}"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
            Usuarios
            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $activeTab === 'users' ? 'bg-white/20 text-white' : 'bg-[#e2e8f0] text-[var(--color-glass-text-muted)]' }}">{{ $stats['total'] }}</span>
        </button>

        <button
            type="button"
            role="tab"
            aria-selected="{{ $activeTab === 'roles' ? 'true' : 'false' }}"
            wire:click="setTab('roles')"
            class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)] {{ $activeTab === 'roles' ? 'bg-[var(--color-glass-primary)] text-white shadow-sm' : 'text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.04)] hover:text-[var(--color-glass-text)]' }}"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
            </svg>
            Roles y Permisos
            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $activeTab === 'roles' ? 'bg-white/20 text-white' : 'bg-[#e2e8f0] text-[var(--color-glass-text-muted)]' }}">{{ $roles->count() }}</span>
        </button>
    </div>

    @if($activeTab === 'users')
        {{-- KPIs --}}
        <x-glass-card padding="p-0" class="shadow-sm">
            <div class="grid grid-cols-2 xl:grid-cols-4">
                @foreach($kpis as $index => $kpi)
                    <div class="flex items-center gap-3 border-[var(--color-glass-border)]/50 px-4 py-3.5 md:px-5 {{ $kpiCellBorders[$index] ?? '' }}">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border"
                            style="background-color: {{ $kpi['color'] }}1a; border-color: {{ $kpi['color'] }}33; color: {{ $kpi['color'] }};"
                            aria-hidden="true"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $kpi['icon'] }}" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xl font-bold leading-tight tracking-tight text-[var(--color-glass-text)] md:text-2xl">{{ $kpi['value'] }}</p>
                            <p class="mt-0.5 truncate text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)] md:text-[11px]">{{ $kpi['label'] }}</p>
                            <p class="mt-0.5 hidden truncate text-[10px] text-[var(--color-glass-text-muted)] lg:block">{{ $kpi['hint'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-glass-card>

        {{-- Filtros --}}
        <x-glass-card padding="p-0" class="shadow-sm">
            <div class="flex flex-col gap-4 p-4 md:p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[var(--color-glass-border)] bg-white/55 text-[var(--color-glass-primary)]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-[var(--color-glass-text)]">Filtros de búsqueda</p>
                            <p class="text-xs text-[var(--color-glass-text-muted)]">Encuentra usuarios por nombre, correo o cargo, rol y estado.</p>
                        </div>
                    </div>

                    @if($hasActiveFilters)
                        <button
                            type="button"
                            wire:click="clearFilters"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text-muted)] transition-colors hover:bg-white/80 hover:text-[var(--color-glass-text)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Limpiar filtros
                        </button>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-12 xl:items-end">
                    <div class="xl:col-span-6">
                        <label for="user-search" class="{{ $smallLabelClass }}">Buscar</label>
                        <div class="relative">
                            <svg
                                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--color-glass-text-muted)]"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                            </svg>
                            <input
                                id="user-search"
                                type="search"
                                wire:model.live.debounce.350ms="search"
                                placeholder="Nombre, correo electrónico o cargo..."
                                autocomplete="off"
                                class="{{ $inputClass }} {{ $inputNormal }} py-2 pl-9 pr-9"
                            >
                            @if($search !== '')
                                <button
                                    type="button"
                                    wire:click="$set('search', '')"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-lg p-1 text-[var(--color-glass-text-muted)] transition-colors hover:bg-black/5"
                                    aria-label="Limpiar búsqueda"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="xl:col-span-3">
                        <label for="user-role-filter" class="{{ $smallLabelClass }}">Rol</label>
                        <select
                            id="user-role-filter"
                            wire:model.live="roleFilter"
                            class="{{ $inputClass }} {{ $inputNormal }} py-2"
                        >
                            <option value="all">Todos los roles</option>
                            @foreach($availableRoles as $availableRoleName)
                                <option value="{{ $availableRoleName }}">{{ $availableRoleName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="xl:col-span-3">
                        <label for="user-status-filter" class="{{ $smallLabelClass }}">Estado</label>
                        <select
                            id="user-status-filter"
                            wire:model.live="statusFilter"
                            class="{{ $inputClass }} {{ $inputNormal }} py-2"
                        >
                            <option value="all">Todos</option>
                            <option value="active">Activos</option>
                            <option value="inactive">Desactivados</option>
                        </select>
                    </div>
                </div>
            </div>
        </x-glass-card>

        {{-- Listado de usuarios --}}
        <x-glass-card padding="p-0" class="shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/50 px-5 py-4 md:px-6">
                <div>
                    <h2 class="text-sm font-semibold text-[var(--color-glass-text)]">Usuarios registrados</h2>
                    <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                        @if($hasActiveFilters)
                            Mostrando {{ $users->total() }} resultado(s) con los filtros aplicados.
                        @else
                            {{ $users->total() }} usuario(s) registrados en el sistema.
                        @endif
                    </p>
                </div>
                @if($users->count() > 0)
                    <span class="text-[11px] font-medium text-[var(--color-glass-text-muted)]">
                        Página {{ $users->currentPage() }} de {{ $users->lastPage() }}
                    </span>
                @endif
            </div>

            @if($users->isEmpty())
                <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                    <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-[var(--color-glass-border)] glass-strong" aria-hidden="true">
                        <svg class="h-7 w-7 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-[var(--color-glass-text)]">No hay usuarios para mostrar</h3>
                    <p class="mt-1 max-w-sm text-sm text-[var(--color-glass-text-muted)]">
                        @if($hasActiveFilters)
                            No se encontraron usuarios que coincidan con los filtros aplicados.
                        @else
                            Aún no hay usuarios registrados en el sistema.
                        @endif
                    </p>
                    <div class="mt-5">
                        @if($hasActiveFilters)
                            <x-glass-button variant="outline" wire:click="clearFilters">Limpiar filtros</x-glass-button>
                        @else
                            <x-glass-button variant="primary" wire:click="openCreateUserModal" class="gap-2">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Nuevo Usuario
                            </x-glass-button>
                        @endif
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[var(--color-glass-border)]/60">
                        <thead class="bg-white/30">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Usuario</th>
                                <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Correo electrónico</th>
                                <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Rol(es)</th>
                                <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Estado</th>
                                <th scope="col" class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Creación</th>
                                <th scope="col" class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--color-glass-border)]/40">
                            @foreach($users as $user)
                                @php
                                    $isSelf = (int) $user->id === (int) $currentUserId;
                                @endphp
                                <tr wire:key="user-{{ $user->id }}" class="transition-colors hover:bg-white/40 {{ $user->is_active ? '' : 'bg-[#f8fafc]/40' }}">
                                    <td class="px-5 py-4 align-top">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border text-xs font-bold {{ $user->is_active ? 'border-[rgba(37,99,235,0.20)] bg-[#dbeafe] text-[var(--color-glass-primary)]' : 'border-[rgba(100,116,139,0.20)] bg-[#e2e8f0] text-[var(--color-glass-text-muted)]' }}"
                                                aria-hidden="true"
                                            >
                                                {{ $user->initials() }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="flex items-center gap-1.5 text-sm font-semibold text-[var(--color-glass-text)]">
                                                    {{ $user->name }}
                                                    @if($isSelf)
                                                        <span class="rounded-full bg-[#dbeafe] px-2 py-0.5 text-[10px] font-semibold text-[var(--color-glass-primary)]">Tú</span>
                                                    @endif
                                                </p>
                                                <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                                                    {{ filled($user->job_title) ? $user->job_title : 'Sin cargo registrado' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-5 py-4 align-top">
                                        <p class="text-sm text-[var(--color-glass-text)]">{{ $user->email }}</p>
                                    </td>

                                    <td class="px-5 py-4 align-top">
                                        <div class="flex flex-wrap gap-1.5">
                                            @forelse($user->roles as $assignedRole)
                                                <x-glass-badge :variant="$assignedRole->name === 'admin' ? 'primary' : 'neutral'">
                                                    {{ $assignedRole->name }}
                                                </x-glass-badge>
                                            @empty
                                                <x-glass-badge variant="neutral">Sin rol</x-glass-badge>
                                            @endforelse
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <x-glass-badge :variant="$user->is_active ? 'success' : 'danger'">
                                            <span class="mr-1.5 inline-block h-1.5 w-1.5 rounded-full {{ $user->is_active ? 'bg-[var(--color-glass-success)]' : 'bg-[var(--color-glass-danger)]' }}"></span>
                                            {{ $user->is_active ? 'Activo' : 'Desactivado' }}
                                        </x-glass-badge>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 align-top text-sm text-[var(--color-glass-text-muted)]">
                                        {{ $user->created_at?->format('d/m/Y') ?? '—' }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 align-top">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                wire:click="openDetailUserModal({{ $user->id }})"
                                                title="Ver detalle"
                                                aria-label="Ver detalle de {{ $user->name }}"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-primary)]/40 hover:bg-[#dbeafe] hover:text-[var(--color-glass-primary)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                                            >
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </button>

                                            <button
                                                type="button"
                                                wire:click="openEditUserModal({{ $user->id }})"
                                                title="Editar"
                                                aria-label="Editar usuario {{ $user->name }}"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-warning)]/40 hover:bg-[#fef3c7] hover:text-[var(--color-glass-warning)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-warning)]"
                                            >
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>

                                            @if($isSelf)
                                                <button
                                                    type="button"
                                                    disabled
                                                    title="No puedes desactivar tu propia cuenta"
                                                    aria-label="No puedes desactivar tu propia cuenta"
                                                    class="inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/30 text-[var(--color-glass-text-muted)] opacity-40"
                                                >
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 105.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                                    </svg>
                                                </button>
                                            @elseif($user->is_active)
                                                <button
                                                    type="button"
                                                    wire:click="confirmToggleUserStatus({{ $user->id }})"
                                                    title="Desactivar usuario"
                                                    aria-label="Desactivar usuario {{ $user->name }}"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-danger)]/40 hover:bg-[#fee2e2] hover:text-[var(--color-glass-danger)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-danger)]"
                                                >
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 105.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                                    </svg>
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    wire:click="confirmToggleUserStatus({{ $user->id }})"
                                                    title="Reactivar usuario"
                                                    aria-label="Reactivar usuario {{ $user->name }}"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--color-glass-border)] bg-white/50 text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-success)]/40 hover:bg-[#d1fae5] hover:text-[var(--color-glass-success)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-success)]"
                                                >
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($users->hasPages())
                    <div class="border-t border-[var(--color-glass-border)]/50 px-5 py-4">
                        {{ $users->links() }}
                    </div>
                @endif
            @endif
        </x-glass-card>
    @else
        {{-- Pestaña Roles y Permisos --}}
        <x-glass-card padding="p-0" class="shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-glass-border)]/50 px-5 py-4 md:px-6">
                <div>
                    <h2 class="text-sm font-semibold text-[var(--color-glass-text)]">Roles registrados</h2>
                    <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                        {{ $roles->count() }} rol(es) configurados con sus permisos asociados.
                    </p>
                </div>
                <x-glass-button variant="primary" wire:click="openCreateRoleModal" class="gap-2">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nuevo Rol
                </x-glass-button>
            </div>

            @if($roles->isEmpty())
                <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                    <h3 class="text-base font-semibold text-[var(--color-glass-text)]">No hay roles registrados</h3>
                    <p class="mt-1 max-w-sm text-sm text-[var(--color-glass-text-muted)]">Crea el primer rol para asignar permisos a los usuarios.</p>
                    <div class="mt-5">
                        <x-glass-button variant="primary" wire:click="openCreateRoleModal" class="gap-2">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo Rol
                        </x-glass-button>
                    </div>
                </div>
            @else
                <div class="grid gap-4 p-5 md:grid-cols-2 md:p-6">
                    @foreach($roles as $role)
                        <article
                            wire:key="role-{{ $role->id }}"
                            class="flex flex-col gap-4 rounded-2xl border border-[var(--color-glass-border)] bg-white/40 p-4"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-bold tracking-tight text-[var(--color-glass-text)]">{{ $role->name }}</h3>
                                        @if($role->name === 'admin')
                                            <x-glass-badge variant="primary">Rol protegido</x-glass-badge>
                                        @else
                                            <x-glass-badge variant="neutral">{{ $role->users_count }} usuario(s)</x-glass-badge>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs text-[var(--color-glass-text-muted)]">
                                        @if($role->name === 'admin')
                                            Acceso administrativo total · {{ $role->users_count }} usuario(s) asignado(s)
                                        @else
                                            {{ $role->permissions->count() }} permiso(s) asociado(s)
                                        @endif
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    wire:click="openEditRoleModal({{ $role->id }})"
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-[var(--color-glass-border)] bg-white/55 px-3 py-1.5 text-xs font-semibold text-[var(--color-glass-text-muted)] transition-colors hover:border-[var(--color-glass-primary)]/40 hover:bg-[#dbeafe] hover:text-[var(--color-glass-primary)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-glass-primary)]"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                    Editar Permisos
                                </button>
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                @if($role->name === 'admin')
                                    <x-glass-badge variant="primary">Acceso total al sistema</x-glass-badge>
                                @elseif($role->permissions->isEmpty())
                                    <span class="text-xs text-[var(--color-glass-text-muted)]">Sin permisos asociados.</span>
                                @else
                                    @foreach($role->permissions as $permission)
                                        <x-glass-badge variant="neutral">
                                            {{ $permissionLabels[$permission->name] ?? $permission->name }}
                                        </x-glass-badge>
                                    @endforeach
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-glass-card>
    @endif

    {{-- Modal Ver Detalle de Usuario --}}
    <div>
        <x-glass-modal title="Detalle del usuario" width="max-w-4xl" open-property="showDetailModal">
            @if($viewingUser)
                @php
                    $detailActivity = [
                        ['label' => 'Proyectos creados', 'value' => (int) $viewingUser->projects_count],
                        ['label' => 'Tareas creadas', 'value' => (int) $viewingUser->tasks_count],
                        ['label' => 'Actas de reunión', 'value' => (int) $viewingUser->meeting_minutes_count],
                        ['label' => 'Actas de entrega', 'value' => (int) $viewingUser->delivery_acts_count],
                        ['label' => 'Propuestas de mejora', 'value' => (int) $viewingUser->improvements_count],
                        ['label' => 'Seguimientos diarios', 'value' => (int) $viewingUser->daily_logs_count],
                    ];
                @endphp

                <div class="space-y-5">
                    <div class="flex flex-col gap-4 rounded-2xl border border-[var(--color-glass-border)] bg-white/40 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border text-sm font-bold {{ $viewingUser->is_active ? 'border-[rgba(37,99,235,0.20)] bg-[#dbeafe] text-[var(--color-glass-primary)]' : 'border-[rgba(100,116,139,0.20)] bg-[#e2e8f0] text-[var(--color-glass-text-muted)]' }}"
                                aria-hidden="true"
                            >
                                {{ $viewingUser->initials() }}
                            </span>
                            <div class="min-w-0">
                                <h4 class="truncate text-lg font-bold leading-snug tracking-tight text-[var(--color-glass-text)]">{{ $viewingUser->name }}</h4>
                                <p class="truncate text-sm text-[var(--color-glass-text-muted)]">{{ $viewingUser->email }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @forelse($viewingUser->roles as $assignedRole)
                                <x-glass-badge :variant="$assignedRole->name === 'admin' ? 'primary' : 'neutral'">{{ $assignedRole->name }}</x-glass-badge>
                            @empty
                                <x-glass-badge variant="neutral">Sin rol</x-glass-badge>
                            @endforelse
                            <x-glass-badge :variant="$viewingUser->is_active ? 'success' : 'danger'">
                                {{ $viewingUser->is_active ? 'Activo' : 'Desactivado' }}
                            </x-glass-badge>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Nombre completo</p>
                            <p class="mt-1 text-sm font-semibold text-[var(--color-glass-text)]">{{ $viewingUser->name }}</p>
                        </div>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Correo electrónico</p>
                            <p class="mt-1 break-all text-sm font-semibold text-[var(--color-glass-text)]">{{ $viewingUser->email }}</p>
                        </div>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Cargo</p>
                            <p class="mt-1 text-sm font-semibold text-[var(--color-glass-text)]">{{ filled($viewingUser->job_title) ? $viewingUser->job_title : 'Sin cargo registrado' }}</p>
                        </div>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Rol(es)</p>
                            <p class="mt-1 text-sm font-semibold text-[var(--color-glass-text)]">{{ $viewingUser->roles->pluck('name')->join(', ') ?: 'Sin rol' }}</p>
                        </div>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Estado actual</p>
                            <p class="mt-1 text-sm font-semibold {{ $viewingUser->is_active ? 'text-[var(--color-glass-success)]' : 'text-[var(--color-glass-danger)]' }}">
                                {{ $viewingUser->is_active ? 'Activo' : 'Desactivado' }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Fecha de creación</p>
                            <p class="mt-1 text-sm font-semibold text-[var(--color-glass-text)]">{{ $viewingUser->created_at?->format('d/m/Y H:i') ?? '—' }}</p>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[var(--color-glass-border)] bg-white/35 p-4">
                        <div class="mb-3">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">Firma registrada</p>
                            <p class="mt-1 text-xs text-[var(--color-glass-text-muted)]">Se utiliza en las actas de reunión elaboradas por este usuario.</p>
                        </div>
                        @if($viewingSignatureUrl)
                            <div class="flex min-h-24 items-center justify-center rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/60 p-3">
                                <img src="{{ $viewingSignatureUrl }}" alt="Firma de {{ $viewingUser->name }}" class="max-h-20 max-w-full object-contain">
                            </div>
                        @else
                            <p class="rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/40 px-4 py-5 text-center text-xs text-[var(--color-glass-text-muted)]">
                                El usuario no tiene una firma cargada.
                            </p>
                        @endif
                    </div>

                    @if(! $viewingUser->is_active)
                        <div class="rounded-2xl border border-[rgba(220,38,38,0.25)] bg-[#fee2e2]/40 p-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-[var(--color-glass-danger)]">Desactivación</p>
                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                <p class="text-sm text-[var(--color-glass-text)]">
                                    <span class="font-semibold">Fecha:</span>
                                    {{ $viewingUser->deactivated_at?->format('d/m/Y H:i') ?? 'No registrada' }}
                                </p>
                                <p class="text-sm text-[var(--color-glass-text)]">
                                    <span class="font-semibold">Responsable:</span>
                                    {{ $viewingUser->deactivatedBy?->name ?? 'No registrado' }}
                                </p>
                            </div>
                        </div>
                    @endif

                    <section class="space-y-3">
                        <div>
                            <h5 class="text-sm font-semibold text-[var(--color-glass-text)]">Actividad registrada</h5>
                            <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">Resumen de registros creados o asociados a este usuario.</p>
                        </div>
                        <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
                            @foreach($detailActivity as $item)
                                <div class="rounded-xl border border-[var(--color-glass-border)] bg-white/35 p-3.5 text-center">
                                    <p class="text-xl font-bold leading-tight text-[var(--color-glass-text)]">{{ $item['value'] }}</p>
                                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-wider text-[var(--color-glass-text-muted)]">{{ $item['label'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>
                </div>
            @else
                <p class="text-sm text-[var(--color-glass-text-muted)]">No se encontró la información del usuario.</p>
            @endif

            <x-slot name="footer">
                <x-glass-button variant="ghost" type="button" wire:click="$set('showDetailModal', false)">Cerrar</x-glass-button>
                @if($viewingUser)
                    <x-glass-button
                        variant="primary"
                        type="button"
                        wire:click="openEditUserModal({{ $viewingUser->id }})"
                        class="gap-2"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Editar usuario
                    </x-glass-button>
                @endif
            </x-slot>
        </x-glass-modal>
    </div>

    {{-- Modal Crear / Editar Usuario --}}
    <div>
        <x-glass-modal
            :title="$editingUserId ? 'Editar usuario' : 'Nuevo usuario'"
            width="max-w-3xl"
            open-property="showUserModal"
        >
            <form id="user-form" wire:submit="saveUser" class="space-y-5" novalidate>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="user-name" class="{{ $labelClass }}">
                            Nombre completo <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="user-name"
                            type="text"
                            wire:model="name"
                            maxlength="255"
                            required
                            placeholder="Ej. María Fernanda López"
                            autocomplete="off"
                            class="{{ $inputClass }} {{ $errors->has('name') ? $inputError : $inputNormal }}"
                            @error('name') aria-invalid="true" @enderror
                        >
                        @error('name')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="user-email" class="{{ $labelClass }}">
                            Correo electrónico <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="user-email"
                            type="email"
                            wire:model="email"
                            maxlength="255"
                            required
                            placeholder="usuario@dominio.local"
                            autocomplete="off"
                            class="{{ $inputClass }} {{ $errors->has('email') ? $inputError : $inputNormal }}"
                            @error('email') aria-invalid="true" @enderror
                        >
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="user-job-title" class="{{ $labelClass }}">Cargo</label>
                        <input
                            id="user-job-title"
                            type="text"
                            wire:model="jobTitle"
                            maxlength="120"
                            placeholder="Ej. Ingeniero de Desarrollo"
                            autocomplete="off"
                            class="{{ $inputClass }} {{ $errors->has('jobTitle') ? $inputError : $inputNormal }}"
                            @error('jobTitle') aria-invalid="true" @enderror
                        >
                        @error('jobTitle')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="user-role" class="{{ $labelClass }}">
                            Rol <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="user-role"
                            wire:model="role"
                            required
                            class="{{ $inputClass }} {{ $errors->has('role') ? $inputError : $inputNormal }}"
                            @error('role') aria-invalid="true" @enderror
                        >
                            <option value="">Selecciona un rol...</option>
                            @foreach($availableRoles as $availableRoleName)
                                <option value="{{ $availableRoleName }}">{{ $availableRoleName }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="rounded-2xl border border-[var(--color-glass-border)]/70 bg-white/30 p-4">
                    <div class="mb-3">
                        <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Firma para actas de reunión</h4>
                        <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                            Carga la firma que aparecerá en las actas elaboradas por este usuario.
                        </p>
                    </div>

                    @if($signaturePreviewUrl && ! $removeSignature)
                        <div class="mb-3 flex min-h-28 items-center justify-center rounded-xl border border-dashed border-[var(--color-glass-border)] bg-white/60 p-3">
                            <img
                                src="{{ $signaturePreviewUrl }}"
                                alt="Vista previa de la firma"
                                class="max-h-20 max-w-full object-contain"
                            >
                        </div>
                    @endif

                    <label for="user-signature" class="{{ $labelClass }}">Imagen de la firma</label>
                    <input
                        id="user-signature"
                        wire:key="user-signature-{{ $signatureInputKey }}"
                        type="file"
                        wire:model="signature"
                        accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                        class="block w-full cursor-pointer text-sm text-[var(--color-glass-text-muted)] file:mr-4 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[var(--color-glass-primary)] file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white file:transition-colors file:duration-200 hover:file:bg-[#1d4ed8]"
                        @error('signature') aria-invalid="true" @enderror
                    >

                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[11px] text-[var(--color-glass-text-muted)]">
                            PNG, JPG, JPEG o WEBP · Máximo 2 MB · Hasta 2000 × 1000 px.
                        </p>
                        <span wire:loading wire:target="signature" class="text-[11px] font-medium text-[var(--color-glass-primary)]">
                            Cargando imagen...
                        </span>
                    </div>

                    @if($signature)
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--color-glass-border)] bg-white/45 px-3 py-2">
                            <span class="min-w-0 truncate text-xs font-medium text-[var(--color-glass-text)]">
                                {{ $signature->getClientOriginalName() }}
                            </span>
                            <button
                                type="button"
                                wire:click="clearSignatureUpload"
                                class="text-xs font-semibold text-[var(--color-glass-danger)] hover:underline"
                            >
                                Quitar selección
                            </button>
                        </div>
                    @elseif($existingSignaturePath)
                        <label class="mt-3 flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--color-glass-text)]">
                            <input
                                type="checkbox"
                                wire:model.live="removeSignature"
                                class="h-4 w-4 rounded border-[var(--color-glass-border)] text-[var(--color-glass-danger)] focus:ring-[var(--color-glass-danger)]"
                            >
                            Quitar la firma actual al guardar
                        </label>
                    @endif

                    @error('signature')
                        <p class="mt-2 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                    @error('removeSignature')
                        <p class="mt-2 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-2xl border border-[var(--color-glass-border)]/70 bg-white/30 p-4">
                    <div class="mb-3">
                        <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">
                            {{ $editingUserId ? 'Restablecer contraseña (opcional)' : 'Contraseña de acceso' }}
                        </h4>
                        <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                            @if($editingUserId)
                                Deja estos campos vacíos para conservar la contraseña actual. Si escribes una nueva, debe tener al menos 8 caracteres.
                            @else
                                Obligatoria al crear el usuario, con un mínimo de 8 caracteres.
                            @endif
                        </p>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="user-password" class="{{ $labelClass }}">
                                Contraseña
                                @if(! $editingUserId)
                                    <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                @endif
                            </label>
                            <input
                                id="user-password"
                                type="password"
                                wire:model="password"
                                autocomplete="new-password"
                                class="{{ $inputClass }} {{ $errors->has('password') ? $inputError : $inputNormal }}"
                                @error('password') aria-invalid="true" @enderror
                            >
                            @error('password')
                                <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="user-password-confirmation" class="{{ $labelClass }}">
                                Confirmar contraseña
                                @if(! $editingUserId)
                                    <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                                @endif
                            </label>
                            <input
                                id="user-password-confirmation"
                                type="password"
                                wire:model="password_confirmation"
                                autocomplete="new-password"
                                class="{{ $inputClass }} {{ $inputNormal }}"
                            >
                        </div>
                    </div>
                </div>
            </form>

            <x-slot name="footer">
                <x-glass-button
                    variant="ghost"
                    type="button"
                    wire:click="$set('showUserModal', false)"
                    wire:loading.attr="disabled"
                    wire:target="saveUser"
                >
                    Cancelar
                </x-glass-button>
                <x-glass-button
                    variant="primary"
                    type="submit"
                    form="user-form"
                    wire:loading.attr="disabled"
                    wire:target="saveUser"
                    class="gap-2"
                >
                    <svg wire:loading.remove wire:target="saveUser" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg wire:loading wire:target="saveUser" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="saveUser">{{ $editingUserId ? 'Guardar cambios' : 'Crear usuario' }}</span>
                    <span wire:loading wire:target="saveUser">Guardando...</span>
                </x-glass-button>
            </x-slot>
        </x-glass-modal>
    </div>

    {{-- Modal Crear / Editar Rol --}}
    <div>
        <x-glass-modal
            :title="$editingRoleId ? 'Editar rol y permisos' : 'Nuevo rol'"
            width="max-w-3xl"
            open-property="showRoleModal"
        >
            <form id="role-form" wire:submit="saveRole" class="space-y-5" novalidate>
                @php
                    $isEditingAdminRole = $editingRoleId !== null && $roleName === 'admin';
                @endphp

                <div>
                    <label for="role-name" class="{{ $labelClass }}">
                        Nombre del rol <span class="text-[var(--color-glass-danger)]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="role-name"
                        type="text"
                        wire:model="roleName"
                        maxlength="50"
                        required
                        placeholder="Ej. supervisor"
                        autocomplete="off"
                        @readonly($isEditingAdminRole)
                        class="{{ $inputClass }} {{ $errors->has('roleName') ? $inputError : $inputNormal }} {{ $isEditingAdminRole ? 'cursor-not-allowed bg-[#f1f5f9]/70 text-[var(--color-glass-text-muted)]' : '' }}"
                        @error('roleName') aria-invalid="true" @enderror
                    >
                    <p class="mt-1.5 text-[11px] text-[var(--color-glass-text-muted)]">
                        @if($isEditingAdminRole)
                            El rol <strong>admin</strong> es el rol administrativo base y no puede renombrarse ni perder permisos.
                        @else
                            Usa minúsculas, números y guiones bajos (sin espacios). Ejemplo: <span class="font-mono">supervisor</span>.
                        @endif
                    </p>
                    @error('roleName')
                        <p class="mt-1.5 text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-3">
                    <div>
                        <h4 class="text-sm font-semibold text-[var(--color-glass-text)]">Permisos asociados</h4>
                        <p class="mt-0.5 text-xs text-[var(--color-glass-text-muted)]">
                            @if($isEditingAdminRole)
                                El rol admin conserva todos los permisos del sistema por diseño.
                            @else
                                Selecciona los permisos que tendrá este rol agrupados por módulo.
                            @endif
                        </p>
                    </div>

                    @foreach($permissionGroups as $groupLabel => $permissions)
                        <fieldset class="rounded-2xl border border-[var(--color-glass-border)]/70 bg-white/30 p-4">
                            <legend class="px-1 text-[11px] font-bold uppercase tracking-wider text-[var(--color-glass-text-muted)]">{{ $groupLabel }}</legend>
                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                @foreach($permissions as $permissionName)
                                    @php
                                        $isChecked = $isEditingAdminRole || in_array($permissionName, $selectedPermissions, true);
                                    @endphp
                                    <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-[var(--color-glass-border)]/70 bg-white/45 px-3 py-2.5 text-sm text-[var(--color-glass-text)] transition-colors hover:bg-white/70 {{ $isEditingAdminRole ? 'cursor-not-allowed opacity-80' : '' }}">
                                        @if($isEditingAdminRole)
                                            <input
                                                type="checkbox"
                                                checked
                                                disabled
                                                class="mt-0.5 h-4 w-4 rounded border-[var(--color-glass-border)] text-[var(--color-glass-primary)]"
                                            >
                                        @else
                                            <input
                                                type="checkbox"
                                                wire:model="selectedPermissions"
                                                value="{{ $permissionName }}"
                                                class="mt-0.5 h-4 w-4 rounded border-[var(--color-glass-border)] text-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]"
                                            >
                                        @endif
                                        <span class="min-w-0">
                                            <span class="block text-sm font-medium leading-snug text-[var(--color-glass-text)]">
                                                {{ $permissionLabels[$permissionName] ?? $permissionName }}
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach

                    @error('selectedPermissions')
                        <p class="text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                    @error('selectedPermissions.*')
                        <p class="text-xs font-medium text-[var(--color-glass-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </form>

            <x-slot name="footer">
                <x-glass-button
                    variant="ghost"
                    type="button"
                    wire:click="$set('showRoleModal', false)"
                    wire:loading.attr="disabled"
                    wire:target="saveRole"
                >
                    Cancelar
                </x-glass-button>
                <x-glass-button
                    variant="primary"
                    type="submit"
                    form="role-form"
                    wire:loading.attr="disabled"
                    wire:target="saveRole"
                    class="gap-2"
                >
                    <svg wire:loading.remove wire:target="saveRole" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg wire:loading wire:target="saveRole" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="saveRole">{{ $editingRoleId ? 'Guardar cambios' : 'Crear rol' }}</span>
                    <span wire:loading wire:target="saveRole">Guardando...</span>
                </x-glass-button>
            </x-slot>
        </x-glass-modal>
    </div>

</div>
