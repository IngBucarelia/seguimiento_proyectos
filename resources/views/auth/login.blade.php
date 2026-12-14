<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'SeguimientoProyectos') }} - Iniciar sesión</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>@yield('styles')</style>
</head>
<body class="antialiased text-[var(--color-glass-text)] bg-white font-sans">

    <!-- Fondo ambiental -->
    <div class="ambient-bg" aria-hidden="true"></div>

    <div class="min-h-screen flex items-center justify-center p-4 md:p-10">
        <div class="glass-strong w-full max-w-md rounded-[1.8rem] border border-[var(--color-glass-border)] shadow-[var(--color-glass-shadow-hover)] overflow-hidden relative p-8 md:p-12">
            <div class="absolute top-0 left-0 w-full h-1 bg-[var(--color-glass-primary)]" aria-hidden="true"></div>

            <div class="text-center mb-8">
                <div class="w-14 h-14 rounded-2xl glass-strong flex items-center justify-center mx-auto mb-4 border border-[var(--color-glass-border)] shadow-sm">
                    <span class="text-2xl">📁</span>
                </div>
                <h2 class="text-2xl font-bold text-[var(--color-glass-text)] tracking-tight">Bienvenido</h2>
                <p class="text-[var(--color-glass-text-muted)] text-sm mt-2">Inicia sesión para acceder al sistema de seguimiento de proyectos.</p>
            </div>

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-[var(--color-glass-text)] mb-1.5">Correo electrónico</label>
                    <input type="email" name="email" required
                           class="w-full rounded-xl border border-[var(--color-glass-border)] bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-3 text-sm text-[var(--color-glass-text)] focus:outline-none focus:border-[var(--color-glass-primary)] focus:ring-1 focus:ring-[var(--color-glass-primary)] transition-colors placeholder-[var(--color-glass-text-muted)]"
                           placeholder="admin@revision.local" value="{{ old('email') }}">
                    @error('email')
                        <p class="mt-1 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-[var(--color-glass-text)] mb-1.5">Contraseña</label>
                    <input type="password" name="password" required
                           class="w-full rounded-xl border border-[var(--color-glass-border)] bg-[var(--color-glass-surface)]/60 backdrop-blur-sm px-4 py-3 text-sm text-[var(--color-glass-text)] focus:outline-none focus:border-[var(--color-glass-primary)] focus:ring-1 focus:ring-[var(--color-glass-primary)] transition-colors"
                           placeholder="••••••••">
                    @error('password')
                        <p class="mt-1 text-xs text-[var(--color-glass-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <input id="remember" type="checkbox" name="remember"
                               class="rounded border-[var(--color-glass-border)] text-[var(--color-glass-primary)] focus:ring-[var(--color-glass-primary)]">
                        <label for="remember" class="text-sm text-[var(--color-glass-text-muted)]">Recordarme</label>
                    </div>
                    <a href="#" class="text-xs text-[var(--color-glass-primary)] font-medium hover:underline">¿Olvidaste tu contraseña?</a>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-[var(--color-glass-primary)] text-white font-semibold py-3.5 hover:bg-[#1d4ed8] focus:outline-none focus:ring-2 focus:ring-[var(--color-glass-primary)] focus:ring-offset-2 transition-colors shadow-sm">
                    Iniciar sesión
                </button>
            </form>

            <p class="mt-8 text-center text-[var(--color-glass-text-muted)] text-xs">
                Acceso interno del sistema. Usuario por defecto: <strong>admin@revision.local</strong> / <strong>password</strong>
            </p>
        </div>
    </div>

</body>
</html>
