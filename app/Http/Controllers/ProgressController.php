<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class ProgressController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->to(
            route('profile.edit', ['progress' => 1]).'#level-progression'
        );
    }
}
