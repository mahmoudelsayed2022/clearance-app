<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Placeholder dashboard. Real counts and the requests table arrive in T16.
     */
    public function __invoke(): View
    {
        return view('dashboard');
    }
}
