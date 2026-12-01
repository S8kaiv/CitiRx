<?php

namespace App\Services;

use App\Models\AssessmentSession;
use App\Models\PilotControl;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class DiagnosticMakeupService
{
    public function __construct(protected AdminAuditService $audit) {}

    public function hasDiagnostic(User $student): bool
    {
        return $student->is_diagnostic_completed
            || $student->assessmentSessions()->where('session_type', 'diagnostic')->exists();
    }

    public function activeExpiry(User $student): ?CarbonImmutable
    {
        $expires = $this->unusedFor($student)->value('expires_at');

        return $expires === null ? null : CarbonImmutable::parse($expires, config('app.timezone'));
    }

    public function grant(User $reviewer, User $student, CarbonImmutable $expires, string $reason): void
    {
        abort_unless(in_array($reviewer->role, ['admin', 'dean'], true), 403);

        DB::transaction(function () use ($reviewer, $student, $expires, $reason): void {
            $student = User::query()->lockForUpdate()->findOrFail($student->getKey());
            abort_unless($student->role === 'student', 404);

            if (! PilotControl::query()->lockForUpdate()->sole()->postTestIsOpen()) {
                throw ValidationException::withMessages([
                    'makeup_reason' => 'Form A make-ups can only be granted during Post Test Open.',
                ]);
            }

            if ($expires->lte(now())) {
                throw ValidationException::withMessages([
                    'makeup_expires_at' => 'Choose a future time in Manila.',
                ]);
            }

            $grant = DB::table('diagnostic_makeups')->where('student_id', $student->getKey())->first();
            if ($this->hasDiagnostic($student) || $grant?->used_at !== null) {
                throw ValidationException::withMessages([
                    'makeup_reason' => 'This student already started Form A and can use their existing attempt.',
                ]);
            }

            if ($grant && CarbonImmutable::parse($grant->expires_at, config('app.timezone'))->isFuture()) {
                throw ValidationException::withMessages([
                    'makeup_reason' => 'This student already has an active Form A make-up grant.',
                ]);
            }

            $expiry = $expires->setTimezone(config('app.timezone'))->toDateTimeString();
            DB::table('diagnostic_makeups')->updateOrInsert(
                ['student_id' => $student->getKey()],
                ['granted_by' => $reviewer->getKey(), 'expires_at' => $expiry],
            );

            $this->audit->record($reviewer, 'diagnostic.makeup_granted', $student, [
                'expires_at' => ['old' => $grant?->expires_at, 'new' => $expiry],
            ], $reason);
        });
    }

    public function consume(User $student, AssessmentSession $session): void
    {
        $updated = $this->unusedFor($student)->update([
            'session_id' => $session->getKey(),
            'used_at' => now(),
        ]);

        if ($updated !== 1) {
            throw new LogicException('Your Form A make-up grant is no longer available.');
        }
    }

    private function unusedFor(User $student): Builder
    {
        return DB::table('diagnostic_makeups')
            ->where('student_id', $student->getKey())
            ->whereNull('used_at')
            ->where('expires_at', '>', now());
    }
}
