<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Muestra el panel de inicio del sistema.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        return view('dashboard', [
            'user'  => $user,
            'stats' => [
                'proyectos'   => 0,
                'tareas'      => 0,
                'seguimiento' => 0,
                'actas'       => 0,
            ],
        ]);
    }
}
