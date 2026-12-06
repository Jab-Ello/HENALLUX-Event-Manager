<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Simple aiguillage vers le tableau de bord approprie selon le role.
     */
    public function index(): RedirectResponse
    {
        $user = Auth::user();

        return $user->isAdmin()
            ? redirect()->route('admin.dashboard.index')
            : redirect()->route('professeur.events.index');
    }
}
