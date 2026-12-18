<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'SeguimientoProyectos') }} @yield('title', $title ?? '')</title>

    <!-- Tipografía Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>@yield('styles')</style>
</head>
<body class="antialiased selection:bg-[var(--color-glass-primary)] selection:text-white text-[var(--color-glass-text)] bg-white font-sans">

    <!-- Fondo ambiental con luces sutiles (no recarga la vista) -->
    <div class="ambient-bg" aria-hidden="true"></div>

    <!-- Barra superior (topbar) -->
    <header class="fixed top-0 left-0 right-0 h-16 glass z-40 flex items-center justify-between px-6 md:px-8" id="topbar">
        <div class="flex items-center gap-3">
            <button
                id="toggleSidebar"
                class="md:hidden p-2.5 rounded-lg hover:bg-[rgba(0,0,0,0.06)] text-[var(--color-glass-text)] transition-colors"
                aria-label="Abrir menú"
                aria-expanded="false"
                aria-controls="sidebar"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl glass-strong flex items-center justify-center border border-[var(--color-glass-border)] shadow-sm">
                    <span class="text-xs font-bold text-[var(--color-glass-primary)]">S</span>
                </div>
                <span class="font-semibold text-[var(--color-glass-text)] text-sm tracking-tight hidden sm:block">{{ config('app.name', 'SeguimientoProyectos') }}</span>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('dashboard') }}" class="hidden sm:flex items-center gap-2 px-3 py-2 rounded-xl glass-strong text-[var(--color-glass-text)] text-sm font-medium hover:bg-[rgba(0,0,0,0.04)] transition-colors border border-transparent hover:border-[var(--color-glass-border)]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                Ir al Dashboard
            </a>

            <form id="logout-form" method="POST" action="{{ route('logout') }}" class="inline" @submit.prevent="document.getElementById('logout-form').submit()">
                @csrf
                <button
                    id="logoutBtn"
                    type="submit"
                    class="flex items-center gap-2 px-3 py-2 rounded-xl border border-[var(--color-glass-border)] text-[var(--color-glass-text)] text-sm font-medium hover:bg-[#fee2e2] hover:text-[var(--color-glass-danger)] transition-colors"
                    aria-label="Cerrar sesión"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                    <span class="hidden sm:block">Cerrar sesión</span>
                </button>
            </form>
        </div>
    </header>

    <!-- Sidebar colapsable / responsive -->
    <aside
        id="sidebar"
        class="fixed top-16 left-0 bottom-0 w-64 glass-strong z-30 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out border-r border-[var(--color-glass-border)]/60 shadow-[var(--color-glass-shadow-hover)] flex flex-col"
    >
        <div class="p-5 border-b border-[var(--color-glass-border)]/50">
            <h2 class="text-sm font-bold text-[var(--color-glass-text)] tracking-tighter uppercase">Menú</h2>
            <p class="text-[10px] text-[var(--color-glass-text-muted)] mt-0.5">Sistema interno</p>
        </div>

        <nav class="flex-1 overflow-y-auto p-3 space-y-1">
            <ul class="space-y-0.5">
                {{-- Dashboard --}}
                <li>
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 border-transparent {{ request()->routeIs('dashboard') ? 'bg-[var(--color-glass-primary)]/10 text-[var(--color-glass-primary)] border border-[var(--color-glass-primary)]/20 shadow-sm' : 'text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.04)] hover:text-[var(--color-glass-text)]' )}">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 002 2z" /></svg>
                        Dashboard
                    </a>
                </li>

                {{-- Proyectos --}}
                @if(auth()->user()?->hasAnyRole(['admin', 'colaborador']))
                    <li>
                        <a href="{{ route('projects.index') }}"
                           class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 border {{ request()->routeIs('projects.*') ? 'bg-[var(--color-glass-primary)]/10 text-[var(--color-glass-primary)] border-[var(--color-glass-primary)]/20 shadow-sm' : 'text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.04)] hover:text-[var(--color-glass-text)] border-transparent' }}">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" /></svg>
                            Proyectos
                        </a>
                    </li>
                @endif

                {{-- Requisitos ERS --}}
                @if(auth()->user()?->hasAnyRole(['admin', 'colaborador']))
                    <li>
                        <a href="{{ route('requirements-specs.index') }}"
                           class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 border {{ request()->routeIs('requirements-specs.*') ? 'bg-[var(--color-glass-primary)]/10 text-[var(--color-glass-primary)] border-[var(--color-glass-primary)]/20 shadow-sm' : 'text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.04)] hover:text-[var(--color-glass-text)] border-transparent' }}">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6z" /><path stroke-linecap="round" stroke-linejoin="round" d="M14 2v6h6M9 13h6M9 17h6" /></svg>
                            Requisitos (ERS)
                        </a>
                    </li>
                @endif

                {{-- Módulos "Próximamente" --}}
                @foreach([
                    'tareas'           => 'Tareas',
                    'seguimiento'      => 'Seguimiento Diario',
                    'actas_reunion'    => 'Actas de Reunión',
                    'actas_entrega'    => 'Actas de Entrega',
                    'mejoras'          => 'Mejoras',
                ] as $key => $label)
                    <li>
                        @php
                            $canAccessModules = auth()->user()?->hasAnyRole(['admin', 'colaborador']);
                            $implementedModule = match ($key) {
                                'tareas' => $canAccessModules ? ['route' => 'tasks.index', 'active' => request()->routeIs('tasks.*')] : null,
                                'seguimiento' => $canAccessModules ? ['route' => 'daily-logs.index', 'active' => request()->routeIs('daily-logs.*')] : null,
                                'actas_reunion' => $canAccessModules ? ['route' => 'meeting-minutes.index', 'active' => request()->routeIs('meeting-minutes.*')] : null,
                                'actas_entrega' => $canAccessModules ? ['route' => 'delivery-acts.index', 'active' => request()->routeIs('delivery-acts.*')] : null,
                                'mejoras' => $canAccessModules ? ['route' => 'improvement-suggestions.index', 'active' => request()->routeIs('improvement-suggestions.*')] : null,
                                default => null,
                            };
                        @endphp

                        @if($implementedModule !== null)
                            <a href="{{ route($implementedModule['route']) }}"
                               class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 border {{ $implementedModule['active'] ? 'bg-[var(--color-glass-primary)]/10 text-[var(--color-glass-primary)] border-[var(--color-glass-primary)]/20 shadow-sm' : 'text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.04)] hover:text-[var(--color-glass-text)] border-transparent' }}">
                                @if($key === 'tareas')
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                                @elseif($key === 'seguimiento')
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                @elseif($key === 'actas_entrega')
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                @elseif($key === 'mejoras')
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" /></svg>
                                @else
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                                @endif
                                {{ $label }}
                            </a>
                        @else
                            <a href="{{ route('soon', ['modulo' => $key]) }}"
                               class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.04)] hover:text-[var(--color-glass-text)] border-transparent">
                                <svg class="w-5 h-5 text-[var(--color-glass-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                                {{ $label }}
                                <span class="ml-auto px-2 py-0.5 rounded-full bg-[#e2e8f0] text-[var(--color-glass-text-muted)] text-[10px] font-bold">Pronto</span>
                            </a>
                        @endif
                    </li>
                @endforeach

                {{-- Administración: Usuarios y Roles --}}
                @if(auth()->user()?->hasRole('admin'))
                    <li class="pt-3">
                        <p class="px-4 pb-1.5 text-[10px] font-bold uppercase tracking-[0.16em] text-[var(--color-glass-text-muted)]">Administración</p>
                    </li>
                    <li>
                        <a href="{{ route('users.index') }}"
                           class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 border {{ request()->routeIs('users.*') ? 'bg-[var(--color-glass-primary)]/10 text-[var(--color-glass-primary)] border-[var(--color-glass-primary)]/20 shadow-sm' : 'text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.04)] hover:text-[var(--color-glass-text)] border-transparent' }}">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            Usuarios y Roles
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('system-settings.index') }}"
                           class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 border {{ request()->routeIs('system-settings.*') ? 'bg-[var(--color-glass-primary)]/10 text-[var(--color-glass-primary)] border-[var(--color-glass-primary)]/20 shadow-sm' : 'text-[var(--color-glass-text-muted)] hover:bg-[rgba(0,0,0,0.04)] hover:text-[var(--color-glass-text)] border-transparent' }}">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.757.426 1.757 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.757-2.924 1.757-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.757-.426-1.757-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.607 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Configuración
                        </a>
                    </li>
                @endif
            </ul>
        </nav>

        <div class="p-4 border-t border-[var(--color-glass-border)]/50">
            <x-glass-badge variant="info">{{ auth()->user()->name ?? 'Usuario' }}</x-glass-badge>
            <x-glass-badge variant="neutral" class="ml-2">{{ ucfirst(auth()->user()->getRoleNames()->first() ?? 'sin rol') }}</x-glass-badge>
        </div>
    </aside>

    <!-- Overlay para cerrar sidebar en móviles (oculto por defecto) -->
    <div
        id="sidebarOverlay"
        class="fixed inset-0 z-20 bg-black/20 backdrop-blur-sm hidden transition-opacity duration-300"
        onclick="closeSidebar()"
    ></div>

    <!-- Contenido principal -->
    <main class="mt-16 md:ml-64 min-h-screen p-4 md:p-8 relative z-10">
        @yield('content')
    </main>

    @if(auth()->user()?->hasAnyRole(['admin', 'colaborador']))
        <livewire:ai.floating-ai-assistant />
    @endif

    @livewireScripts
    <script>
        // Sidebar colapsable
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const toggleBtn = document.getElementById('toggleSidebar');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            overlay?.classList.remove('hidden');
            toggleBtn?.setAttribute('aria-expanded', 'true');
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            overlay?.classList.add('hidden');
            toggleBtn?.setAttribute('aria-expanded', 'false');
        }

        toggleBtn?.addEventListener('click', () => {
            sidebar.classList.contains('-translate-x-full') ? openSidebar() : closeSidebar();
        });

        // Cerrar sidebar al cambiar de ruta en móviles (Livewire navega sin recarga)
        window.addEventListener('navigate', () => {
            if (window.innerWidth < 768) closeSidebar();
        });
    </script>
</body>
</html>
