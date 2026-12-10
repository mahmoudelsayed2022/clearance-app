<?php

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A workflow move that is not allowed from the request's current status,
 * usually because someone else acted on it first (e.g. double submit).
 * Shown to the user as a warning instead of an error page.
 */
class InvalidTransitionException extends RuntimeException
{
    public function render(Request $request): RedirectResponse
    {
        return back()->with('warning', $this->getMessage());
    }
}
