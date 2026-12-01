@props(['student', 'action'])

@inject('makeups', 'App\Services\DiagnosticMakeupService')

@if ($student->role === 'student' && ! $student->trashed() && ! $student->is_diagnostic_completed
    && \App\Models\PilotControl::query()->first()?->postTestIsOpen())
    @php($expiry = $makeups->activeExpiry($student))
    <x-ui.card class="space-y-4">
        <h2 class="text-lg font-bold text-ink">Form A make-up</h2>

        @if ($makeups->hasDiagnostic($student))
            <p class="text-sm text-ink-muted">This student already has a diagnostic attempt.</p>
        @elseif ($expiry)
            <p class="text-sm text-ink-muted">
                The student can start Diagnostic until {{ $expiry->setTimezone('Asia/Manila')->format('M j, Y g:i A') }} Manila time.
            </p>
        @else
            <p class="text-sm text-ink-muted">
                Allow this student to start Form A once while the pilot stays in Post Test Open.
                The expiry applies to starting the attempt. The student can still resume it afterward.
            </p>
            <form method="POST" action="{{ $action }}" class="space-y-4">
                @csrf
                <x-ui.field name="makeup_expires_at" label="Start by (Manila time)" type="datetime-local" required />
                <x-ui.field name="makeup_reason" label="Reason for make-up" type="textarea" :rows="2" maxlength="500" required />
                <x-ui.button type="submit">Grant Form A make-up</x-ui.button>
            </form>
        @endif
    </x-ui.card>
@endif
