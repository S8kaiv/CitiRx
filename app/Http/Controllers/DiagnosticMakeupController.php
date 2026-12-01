<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DiagnosticMakeupService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DiagnosticMakeupController extends Controller
{
    public function __invoke(Request $request, User $student, DiagnosticMakeupService $makeups): RedirectResponse
    {
        $data = $request->validate([
            'makeup_expires_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'makeup_reason' => ['required', 'string', 'max:500'],
        ]);

        $makeups->grant(
            $request->user(),
            $student,
            CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['makeup_expires_at'], 'Asia/Manila'),
            $data['makeup_reason'],
        );

        return back()->with('status', 'Form A make-up granted. The student can now start Diagnostic.');
    }
}
