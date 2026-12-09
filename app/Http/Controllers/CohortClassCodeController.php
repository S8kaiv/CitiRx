<?php

namespace App\Http\Controllers;

use App\Models\Cohort;
use App\Services\CohortClassCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use LogicException;

class CohortClassCodeController extends Controller
{
    public function regenerate(
        Request $request,
        Cohort $cohort,
        CohortClassCodeService $codes,
    ): RedirectResponse {
        $this->authorizeCohortManager($request, $cohort);

        try {
            $updated = $codes->regenerate($request->user(), $cohort);
        } catch (LogicException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "New class code generated: {$updated->class_code}");
    }

    public function toggle(
        Request $request,
        Cohort $cohort,
        CohortClassCodeService $codes,
    ): RedirectResponse {
        $this->authorizeCohortManager($request, $cohort);

        try {
            $updated = $codes->setEnabled($request->user(), $cohort, ! $cohort->class_code_enabled);
        } catch (LogicException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with(
            'status',
            $updated->class_code_enabled
                ? 'Class code joining unlocked for this cohort.'
                : 'Class code joining locked for this cohort.',
        );
    }

    public function join(
        Request $request,
        CohortClassCodeService $codes,
    ): RedirectResponse {
        $validated = $request->validate([
            'class_code' => ['required', 'string', 'max:20'],
        ]);

        try {
            $cohort = $codes->joinByCode($request->user(), $validated['class_code']);
        } catch (LogicException $exception) {
            return back()
                ->withErrors(['class_code' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()
            ->route('dashboard')
            ->with('status', "You joined {$cohort->cohort_name} (AY {$cohort->academic_year}).");
    }

    private function authorizeCohortManager(Request $request, Cohort $cohort): void
    {
        $user = $request->user();

        abort_unless(in_array($user->role, ['admin', 'dean', 'faculty'], true), 403);

        if ($user->role === 'faculty' && $user->cohort_id !== $cohort->cohort_id) {
            abort(403, 'You can only manage the class code for your assigned cohort.');
        }
    }
}
