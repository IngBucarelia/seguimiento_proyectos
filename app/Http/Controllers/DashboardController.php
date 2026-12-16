<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    /**
     * Muestra el panel de inicio del sistema.
     */
    public function index(): RedirectResponse
    {
        return redirect()->route('dashboard.executive');
    }
}
