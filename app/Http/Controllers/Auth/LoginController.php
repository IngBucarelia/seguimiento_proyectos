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

        $tooManyAttempts = RateLimiter::tooManyAttempts($request->throttleKey());

        if ($tooManyAttempts) {
            $seconds = RateLimiter::availableIn($request->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('demasiados_intentos_intenta_de_nuevo_en_segundos', ['seconds' => $seconds]),
            ]);
        }

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            RateLimiter::hit($request->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('las_credenciales_no_coinciden_con_nuestros_registros'),
            ]);
        }

        RateLimiter::clear($request->throttleKey());
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
