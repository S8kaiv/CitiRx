<x-app-layout>
    @php
        $isFaculty = auth()->user()->role === 'faculty';
        $isDean = auth()->user()->role === 'dean';
        $searchTerm = $search ?? '';
        $activeFilter = $studentFilter ?? 'all';
        $hasFilter = $searchTerm !== '' || $activeFilter !== 'all';

        $diagPct = $cohort->students_count > 0
            ? round(($cohort->diagnostic_completed_count / $cohort->students_count) * 100, 1)
            : 0;

        $windowStatus = $cohort->postTestWindowStatus();
        $windowLabel = match ($windowStatus) {
            'open' => 'Open now',
            'scheduled' => 'Scheduled',
            'closed' => 'Closed',
            default => 'Not scheduled yet',
        };

        $daysUntilPhle = null;
        if ($cohort->target_phle_date) {
            $diff = (int) now()->startOfDay()->diffInDays($cohort->target_phle_date->copy()->startOfDay(), false);
            $daysUntilPhle = $diff > 0
                ? $diff.' '.\Illuminate\Support\Str::plural('day', $diff).' away'
                : ($diff === 0 ? 'Today' : abs($diff).' '.\Illuminate\Support\Str::plural('day', abs($diff)).' ago');
        }
    @endphp

    <x-slot name="header">
        @if ($isFaculty)
            <x-faculty.page-header :title="$cohort->cohort_name">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route('faculty.dashboard')">
                        Faculty Dashboard
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route('faculty.interventions.index', ['status' => 'open'])">
                        Open Support
                    </x-ui.button>
                </x-slot:actions>
            </x-faculty.page-header>
        @else
            <x-ui.page-header :title="$cohort->cohort_name">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route($routePrefix.'.index')">
                        Back to cohorts
                    </x-ui.button>
                    @if (! $cohort->archived_at)
                        <x-ui.button :href="route('dean.cohorts.assignments', ['cohort_id' => $cohort->cohort_id])">
                            Assign students
                        </x-ui.button>
                    @endif
                </x-slot:actions>
            </x-ui.page-header>
        @endif
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if ($isDean && session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Top 2-Column Summary: Cohort Details & Schedule (Left) + Assigned Faculty (Right) --}}
        <section class="grid gap-6 lg:grid-cols-12 lg:items-stretch" aria-label="Cohort overview">
            <x-ui.card class="flex flex-col justify-between space-y-5 lg:col-span-8">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-display text-lg font-extrabold text-ink">Cohort Details</h2>
                            <span class="inline-flex items-center rounded-full bg-surface-2 px-2.5 py-0.5 text-xs font-bold text-ink-muted">
                                AY {{ $cohort->academic_year }}
                            </span>
                        </div>
                        <x-ui.badge :variant="$cohort->archived_at ? 'neutral' : 'success'">
                            {{ $cohort->archived_at ? 'Archived' : 'Active' }}
                        </x-ui.badge>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="rounded-xl bg-surface-2 p-3.5">
                            <dt class="text-xs font-semibold text-ink-muted">Students</dt>
                            <dd class="mt-1 font-display text-xl font-extrabold tabular-nums text-ink">
                                {{ number_format($cohort->students_count) }}
                            </dd>
                        </div>

                        <div class="rounded-xl bg-surface-2 p-3.5">
                            <dt class="text-xs font-semibold text-ink-muted">Diagnostic</dt>
                            <dd class="mt-1 font-display text-xl font-extrabold tabular-nums text-ink">
                                {{ $cohort->diagnostic_completed_count }} of {{ $cohort->students_count }}
                            </dd>
                            <p class="mt-0.5 text-[11px] tabular-nums text-ink-muted">{{ $diagPct }}% done</p>
                        </div>

                        <div class="rounded-xl bg-surface-2 p-3.5">
                            <dt class="text-xs font-semibold text-ink-muted">Target PhLE</dt>
                            <dd class="mt-1 text-sm font-extrabold text-ink">
                                {{ $cohort->target_phle_date?->format('M j, Y') ?? 'Not set' }}
                            </dd>
                            @if ($daysUntilPhle)
                                <p class="mt-0.5 text-[11px] text-ink-muted">{{ $daysUntilPhle }}</p>
                            @endif
                        </div>

                        <div class="rounded-xl bg-surface-2 p-3.5">
                            <dt class="text-xs font-semibold text-ink-muted">Post-Test Window</dt>
                            <dd class="mt-1 text-sm font-extrabold text-ink">
                                {{ $windowLabel }}
                            </dd>
                            @if (($cohort->at_risk_count ?? 0) > 0)
                                <p class="mt-0.5 text-[11px] font-semibold text-danger-ink">
                                    {{ $cohort->at_risk_count }} at risk (&lt;25%)
                                </p>
                            @endif
                        </div>
                    </dl>

                    <x-cohort-class-code-card :cohort="$cohort" :route-prefix="$routePrefix" />

                    @if ($cohort->post_test_opens_at && $cohort->post_test_closes_at)
                        <p class="rounded-xl bg-surface-2 px-3.5 py-2.5 text-xs leading-relaxed text-ink-muted">
                            <strong class="text-ink">Post-test schedule:</strong>
                            {{ $cohort->post_test_opens_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }}
                            to {{ $cohort->post_test_closes_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} (Asia/Manila).
                        </p>
                    @endif
                </div>

                <p class="border-t border-line pt-3.5 text-xs text-ink-muted">
                    @if ($isDean)
                        Use <strong>Assign students</strong> to manage cohort membership. Assessment-window controls remain administrator-only.
                    @else
                        Cohort membership and assessment schedules are managed by administrators.
                    @endif
                </p>
            </x-ui.card>

            <x-ui.card class="flex flex-col lg:col-span-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display text-lg font-extrabold text-ink">Assigned Faculty</h2>
                    <span class="rounded-full bg-surface-2 px-2.5 py-0.5 text-xs font-bold tabular-nums text-ink-muted">
                        {{ $faculty->count() }}
                    </span>
                </div>

                <ul class="mt-3 flex-1 divide-y divide-line text-sm text-ink">
                    @forelse ($faculty as $member)
                        <li class="flex items-center justify-between gap-2 py-2.5">
                            <span class="break-words font-semibold text-ink">{{ $member->fullName() }}</span>
                            @if ($member->user_id === auth()->id())
                                <span class="shrink-0 rounded-full bg-primary-tint px-2 py-0.5 text-[11px] font-bold text-primary-ink">
                                    You
                                </span>
                            @endif
                        </li>
                    @empty
                        <li class="py-3 text-ink-muted">No faculty assigned to this cohort.</li>
                    @endforelse
                </ul>
            </x-ui.card>
        </section>

        {{-- Searchable, Filterable Student Roster (100+ Students Ready) --}}
        <x-ui.card :padded="false" id="cohort-students" class="overflow-hidden">
            <div class="border-b border-line p-4 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-extrabold text-ink">Students</h2>
                        <p class="mt-1 text-sm text-ink-muted">
                            @if ($students->total() > 0)
                                Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ number_format($students->total()) }}
                                {{ \Illuminate\Support\Str::plural('student', $students->total()) }} in {{ $cohort->cohort_name }}.
                            @else
                                Only students currently assigned to this cohort are listed.
                            @endif
                        </p>
                    </div>

                    @if ($hasFilter)
                        <a
                            href="{{ route($routePrefix.'.show', $cohort) }}#cohort-students"
                            class="inline-flex min-h-[44px] items-center text-xs font-bold text-primary-ink underline hover:no-underline"
                        >
                            Clear filters
                        </a>
                    @endif
                </div>

                <form
                    method="GET"
                    action="{{ route($routePrefix.'.show', $cohort) }}#cohort-students"
                    class="mt-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        @php
                            $filterTabs = [
                                'all' => 'All students',
                                'diagnostic_done' => 'Diagnostic done',
                                'diagnostic_pending' => 'Pending diagnostic',
                                'at_risk' => 'At risk (<25%)',
                            ];
                        @endphp
                        @foreach ($filterTabs as $tabKey => $tabLabel)
                            <a
                                href="{{ route($routePrefix.'.show', array_filter([
                                    'cohort' => $cohort,
                                    'search' => $searchTerm !== '' ? $searchTerm : null,
                                    'filter' => $tabKey !== 'all' ? $tabKey : null,
                                ])) }}#cohort-students"
                                class="inline-flex min-h-[44px] items-center rounded-xl border px-3.5 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $activeFilter === $tabKey
                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                    : 'border-line bg-surface text-ink-muted hover:text-ink' }}"
                            >
                                {{ $tabLabel }}
                            </a>
                        @endforeach
                    </div>

                    <div class="flex items-center gap-2">
                        @if ($activeFilter !== 'all')
                            <input type="hidden" name="filter" value="{{ $activeFilter }}">
                        @endif
                        <label for="cohort-student-search" class="sr-only">Search students by name or ID</label>
                        <input
                            id="cohort-student-search"
                            type="search"
                            name="search"
                            value="{{ $searchTerm }}"
                            placeholder="Search name or Student ID..."
                            class="w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted sm:w-64"
                        />
                        <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
                    </div>
                </form>
            </div>

            {{-- Mobile Cards (< md) --}}
            <ul class="divide-y divide-line md:hidden">
                @forelse ($students as $student)
                    <li class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="break-words font-semibold text-ink">{{ $student->fullName() }}</p>
                                <p class="mt-0.5 text-xs text-ink-muted">
                                    Student ID: {{ $student->student_id ?? 'Not assigned' }}
                                </p>
                            </div>
                            <span class="shrink-0 font-display text-base font-extrabold tabular-nums text-ink">
                                {{ $student->predicted_readiness_pct !== null
                                    ? number_format((float) $student->predicted_readiness_pct, 1).'%'
                                    : '—' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-ui.badge :variant="$student->is_diagnostic_completed ? 'success' : 'neutral'">
                                {{ $student->is_diagnostic_completed ? 'Diagnostic completed' : 'Diagnostic not completed' }}
                            </x-ui.badge>

                            @if ($isDean)
                                <x-ui.button
                                    variant="secondary"
                                    :href="route('dean.students.show', $student)"
                                    :aria-label="'View student '.$student->fullName()"
                                >
                                    View student
                                </x-ui.button>
                            @else
                                <x-ui.button
                                    variant="secondary"
                                    :href="route('faculty.dashboard', ['student' => $student->user_id]).'#assign-intervention'"
                                    :aria-label="'Send support to '.$student->fullName()"
                                >
                                    Send support
                                </x-ui.button>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="p-6 text-center text-sm text-ink-muted">
                        @if ($hasFilter)
                            No students match your current search or filter.
                        @else
                            No students assigned to this cohort.
                        @endif
                    </li>
                @endforelse
            </ul>

            {{-- Desktop Table (md+) --}}
            <div class="hidden md:block">
                <table class="w-full text-sm">
                    <thead class="bg-surface-2 text-left text-ink-muted">
                        <tr>
                            <th scope="col" class="px-6 py-3 font-bold">Student</th>
                            <th scope="col" class="px-4 py-3 font-bold">Student ID</th>
                            <th scope="col" class="px-4 py-3 font-bold">Diagnostic</th>
                            <th scope="col" class="px-4 py-3 text-right font-bold">Readiness</th>
                            <th scope="col" class="px-6 py-3 text-right font-bold">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-line">
                        @forelse ($students as $student)
                            <tr>
                                <td class="px-6 py-3.5 font-semibold text-ink">
                                    {{ $student->fullName() }}
                                </td>

                                <td class="px-4 py-3.5 text-ink-muted">
                                    {{ $student->student_id ?? 'Not assigned' }}
                                </td>

                                <td class="px-4 py-3.5">
                                    <x-ui.badge :variant="$student->is_diagnostic_completed ? 'success' : 'neutral'">
                                        {{ $student->is_diagnostic_completed ? 'Diagnostic completed' : 'Diagnostic not completed' }}
                                    </x-ui.badge>
                                </td>

                                <td class="px-4 py-3.5 text-right font-semibold tabular-nums text-ink">
                                    {{ $student->predicted_readiness_pct !== null
                                        ? number_format((float) $student->predicted_readiness_pct, 1).'%'
                                        : '—' }}
                                </td>

                                <td class="px-6 py-3.5 text-right">
                                    @if ($isDean)
                                        <x-ui.button
                                            variant="secondary"
                                            :href="route('dean.students.show', $student)"
                                            :aria-label="'View student '.$student->fullName()"
                                        >
                                            View student
                                        </x-ui.button>
                                    @else
                                        <x-ui.button
                                            variant="secondary"
                                            :href="route('faculty.dashboard', ['student' => $student->user_id]).'#assign-intervention'"
                                            :aria-label="'Send support to '.$student->fullName()"
                                        >
                                            Send support
                                        </x-ui.button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-ink-muted">
                                    @if ($hasFilter)
                                        No students match your current search or filter.
                                    @else
                                        No students assigned to this cohort.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($students->hasPages())
                <div class="border-t border-line px-4 py-4 sm:px-6">
                    {{ $students->links() }}
                </div>
            @endif
        </x-ui.card>
    </div>
</x-app-layout>
