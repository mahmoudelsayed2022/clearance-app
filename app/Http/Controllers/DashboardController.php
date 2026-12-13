<?php

namespace App\Http\Controllers;

use App\Models\ClearanceRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Placeholder tiles; real counts and the requests table arrive in T16.
     * Managers also see how many requests are waiting for them.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'awaitingMe' => $user->can('manager.decide')
                ? ClearanceRequest::query()->awaitingManager($user)->count()
                : null,
        ]);
    }
}
