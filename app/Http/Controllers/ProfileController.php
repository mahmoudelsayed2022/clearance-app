<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Change-password form. The update itself is handled by Fortify
     * (PUT /user/password, named "user-password.update").
     */
    public function editPassword(): View
    {
        return view('profile.password');
    }
}
