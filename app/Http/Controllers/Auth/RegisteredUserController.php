<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Models\EnrolledStudent;
use App\Models\User;
use App\Services\CohortClassCodeService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(
        RegisterUserRequest $request,
        CohortClassCodeService $classCodes,
    ): RedirectResponse {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $classCodes): User {
            $roster = EnrolledStudent::query()
                ->where('student_id', $validated['student_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $classCodeCohortId = filled($validated['class_code'] ?? null)
                ? $classCodes->findJoinableCohort($validated['class_code'])?->cohort_id
                : null;

            $user = User::query()->create([
                'student_id' => $roster->student_id,
                'first_name' => $validated['first_name'],
                'middle_name' => $validated['middle_name'] ?? $roster->middle_name,
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'cohort_id' => $classCodeCohortId ?? $roster->cohort_id,
            ]);

            $roster->forceFill([
                'claimed_by_user_id' => $user->user_id,
                'claimed_at' => now(),
            ])->save();

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('verification.notice');
    }
}
