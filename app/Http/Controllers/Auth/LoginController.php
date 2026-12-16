<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Muestra el formulario de inicio de sesión.
     */
    public function create()
    {
        return view('auth.login');
    }

    /**
     * Autentica al usuario.
     *
     * Acceso interno: no existe registro público. Solo pueden entrar usuarios
     * creados previamente (seeder).
     */
    public function store(Request $request)
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Clave de rate limiting por email + IP (Laravel 12 no expone throttleKey() en Request)
        $throttleKey = $request->input('email') . '|' . $request->ip();

        $tooManyAttempts = RateLimiter::tooManyAttempts($throttleKey, 5);

        if ($tooManyAttempts) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('demasiados_intentos_intenta_de_nuevo_en_segundos', ['seconds' => $seconds]),
            ]);
        }

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('las_credenciales_no_coinciden_con_nuestros_registros'),
            ]);
        }

        $user = Auth::user();

        if ($user !== null && ! $user->is_active) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Tu cuenta se encuentra desactivada. Contacta al administrador.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
