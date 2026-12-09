<x-app-layout surface="admin">
    <x-slot name="header">
        <x-admin.page-header :title="$filters['assign'] ? 'Assign students to a cohort' : 'Users'">
            <x-slot:actions>
                @if ($filters['assign'])
                    <x-ui.button variant="secondary"
                        :href="route('admin.users.index', [...$filters, 'assign' => null])">
                        Back to users
                    </x-ui.button>
                @else
                    <x-ui.button variant="secondary"
                        :href="route('admin.users.index', [...($filters['role'] === 'student' ? $filters : []), 'assign' => 1])">
                        Assign cohorts
                    </x-ui.button>

                    <x-ui.button :href="route('admin.users.roster.index')">
                        Bulk import students
                    </x-ui.button>
                @endif
            </x-slot:actions>
        </x-admin.page-header>
    </x-slot>

    @php
        $assigning = (bool) $filters['assign'];
        $studentsOnly = $filters['role'] === 'student';
        $unassigned = (bool) $filters['no_cohort'];
        $activeCohorts = $cohorts->whereNull('archived_at');
        $canSelect = $assigning && $activeCohorts->isNotEmpty();
        $canAssign = $canSelect && $users->getCollection()->contains(fn ($student) => ! $student->research_locked);

        $roleLabels = [
            'student' => 'Student',
            'faculty' => 'Faculty',
            'dean' => 'Dean',
            'admin' => 'Administrator',
        ];

        $selectedCohort = $filters['cohort_id']
            ? $cohorts->firstWhere('cohort_id', $filters['cohort_id'])
            : null;

        $roleFilterActive = filled($filters['role']) && ! in_array($filters['role'], ['student', 'faculty'], true);
        $moreFiltersOpen = $filters['status'] !== 'active'
            || $roleFilterActive
            || $filters['verification'] === 'verified';

        $hasFilters = filled($filters['q'])
            || filled($filters['cohort_id'])
            || $unassigned
            || filled($filters['verification'])
            || $filters['status'] !== 'active'
            || (! $assigning && filled($filters['role']));

        $resetFilters = $assigning ? ['assign' => 1] : [];

        $userGroups = $studentsOnly
            ? $users->getCollection()->groupBy(fn ($student) => $student->cohort_id ?? 'unassigned')
            : collect([$users->getCollection()]);

        $scopeLinks = [
            [
                'label' => 'All users',
                'selected' => $filters['role'] === null && ! $unassigned && $filters['verification'] === null,
                'params' => ['role' => null, 'no_cohort' => null, 'verification' => null],
            ],
            [
                'label' => 'Students',
                'selected' => $studentsOnly && ! $unassigned && $filters['verification'] === null,
                'params' => ['role' => 'student', 'no_cohort' => null, 'verification' => null],
            ],
            [
                'label' => 'Unassigned',
                'selected' => $unassigned && $filters['verification'] === null,
                'params' => ['role' => null, 'cohort_id' => null, 'no_cohort' => 1, 'verification' => null],
            ],
            [
                'label' => 'Unverified',
                'selected' => $filters['verification'] === 'unverified',
                'params' => ['role' => null, 'no_cohort' => null, 'verification' => 'unverified'],
            ],
            [
                'label' => 'Faculty',
                'selected' => $filters['role'] === 'faculty' && ! $unassigned && $filters['verification'] === null,
                'params' => ['role' => 'faculty', 'no_cohort' => null, 'verification' => null],
            ],
        ];

        $activeChips = array_values(array_filter([
            filled($filters['q']) ? [
                'label' => 'Search: “'.$filters['q'].'”',
                'url' => route('admin.users.index', [...$filters, 'q' => null]),
            ] : null,
            (! $assigning && filled($filters['role'])) ? [
                'label' => 'Role: '.($roleLabels[$filters['role']] ?? ucfirst($filters['role'])),
                'url' => route('admin.users.index', [...$filters, 'role' => null]),
            ] : null,
            $unassigned ? [
                'label' => 'Without a cohort',
                'url' => route('admin.users.index', [...$filters, 'no_cohort' => null]),
            ] : null,
            (! $unassigned && $selectedCohort) ? [
                'label' => 'Cohort: '.$selectedCohort->cohort_name,
                'url' => route('admin.users.index', [...$filters, 'cohort_id' => null]),
            ] : null,
            filled($filters['verification']) ? [
                'label' => 'Email: '.ucfirst($filters['verification']),
                'url' => route('admin.users.index', [...$filters, 'verification' => null]),
            ] : null,
            $filters['status'] !== 'active' ? [
                'label' => 'Account: '.ucfirst($filters['status']),
                'url' => route('admin.users.index', [...$filters, 'status' => 'active']),
            ] : null,
        ]));
    @endphp

    <div class="admin-surface py-6 sm:pb-8">
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
            <x-admin.flash />

            <section aria-labelledby="users-heading" class="space-y-4">
                {{-- Top summary bar --}}
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="users-heading" class="font-display text-lg font-extrabold text-ink">
                        {{ $assigning ? 'Eligible students' : 'Account directory' }}
                    </h2>

                    <p class="text-sm font-medium tabular-nums text-ink-muted">
                        {{ number_format($users->total()) }}
                        {{ str('account')->plural($users->total()) }}
                        @if ($hasFilters)
                            matching filters
                        @endif
                    </p>
                </div>

                {{-- Search & filter panel --}}
                <form method="GET" action="{{ route('admin.users.index') }}"
                    class="space-y-4 rounded-2xl border border-line bg-surface p-4 sm:p-5">
                    @if ($assigning)
                        <input type="hidden" name="assign" value="1">
                    @else
                        <nav aria-label="Quick user views" class="flex flex-wrap gap-1.5 border-b border-line pb-3">
                            @foreach ($scopeLinks as $scope)
                                <a href="{{ route('admin.users.index', [...$filters, ...$scope['params']]) }}"
                                    @if ($scope['selected']) aria-current="page" @endif
                                    class="inline-flex min-h-11 items-center justify-center rounded-xl px-3.5 py-2 text-sm font-bold transition-[background-color,color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none
                                        {{ $scope['selected']
                                            ? 'border border-primary/30 bg-primary-tint text-primary-ink'
                                            : 'border border-transparent text-ink-muted hover:bg-surface-2 hover:text-ink' }}">
                                    {{ $scope['label'] }}
                                </a>
                            @endforeach
                        </nav>
                    @endif

                    <div class="grid items-end gap-3 md:grid-cols-[minmax(0,2fr)_minmax(0,1.1fr)_auto]">
                        <div class="min-w-0">
                            <x-ui.field id="users-search" name="q" type="search" label="Find a person"
                                :value="$filters['q']" maxlength="100" placeholder="Type a name, email, or student ID…" />
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <label for="users-cohort" class="block text-sm font-bold text-ink">Cohort</label>
                            <select id="users-cohort" name="cohort_id" class="ui-field-control">
                                <option value="">All cohorts</option>
                                <option value="unassigned" @selected($unassigned)>Without a cohort</option>
                                @foreach ($cohorts as $cohort)
                                    <option value="{{ $cohort->cohort_id }}"
                                        @selected(! $unassigned && $filters['cohort_id'] === $cohort->cohort_id)>
                                        {{ $cohort->cohort_name }} ({{ $cohort->academic_year }}){{ $cohort->archived_at ? ' · Archived' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <x-ui.button type="submit" class="min-h-11 w-full md:w-auto">
                            Search
                        </x-ui.button>
                    </div>

                    <x-admin.disclosure title="More filters (role, email, deleted accounts)" :open="$moreFiltersOpen">
                        <div class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
                            @unless ($assigning)
                                <x-ui.field id="users-role" name="role" type="select" label="Role">
                                    <option value="">All roles</option>
                                    @foreach ($roleLabels as $role => $label)
                                        <option value="{{ $role }}" @selected($filters['role'] === $role)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </x-ui.field>
                            @endunless

                            <x-ui.field id="users-verification" name="verification" type="select" label="Email verification">
                                <option value="">Any email status</option>
                                <option value="verified" @selected($filters['verification'] === 'verified')>Verified</option>
                                <option value="unverified" @selected($filters['verification'] === 'unverified')>Unverified</option>
                            </x-ui.field>

                            @unless ($assigning)
                                <x-ui.field id="users-status" name="status" type="select" label="Account status">
                                    <option value="active" @selected($filters['status'] === 'active')>Active only</option>
                                    <option value="deleted" @selected($filters['status'] === 'deleted')>Deleted only</option>
                                    <option value="all" @selected($filters['status'] === 'all')>Active &amp; deleted</option>
                                </x-ui.field>
                            @endunless
                        </div>
                    </x-admin.disclosure>

                    @if ($activeChips !== [])
                        <div class="flex flex-wrap items-center gap-2 border-t border-line pt-3" aria-label="Active filters">
                            <span class="text-xs font-bold text-ink-muted">Showing:</span>

                            @foreach ($activeChips as $chip)
                                <a href="{{ $chip['url'] }}"
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-line bg-surface-2 px-3 py-1 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary/40 hover:bg-primary-tint hover:text-primary-ink">
                                    <span>{{ $chip['label'] }}</span>
                                    <span aria-hidden="true" class="text-ink-muted">&times;</span>
                                    <span class="sr-only">Remove filter</span>
                                </a>
                            @endforeach

                            <a href="{{ route('admin.users.index', $resetFilters) }}"
                                class="ml-auto inline-flex min-h-9 items-center text-xs font-bold text-primary-ink underline underline-offset-4 hover:text-primary">
                                Clear all
                            </a>
                        </div>
                    @endif
                </form>

                {{-- Bulk cohort assignment wrapper --}}
                @if ($assigning)
                    <form id="bulk-cohort" method="POST" action="{{ route('admin.users.assign-cohort') }}"
                        data-bulk data-confirm="Move the selected students to the chosen cohort? This is recorded in Audit History."
                        class="space-y-4">
                        @csrf

                        @if ($errors->hasAny(['student_ids', 'student_ids.*', 'original_cohorts', 'original_cohorts.*']))
                            <x-ui.alert variant="danger">
                                {{ $errors->first('student_ids') ?: $errors->first('student_ids.*') ?: $errors->first('original_cohorts') ?: $errors->first('original_cohorts.*') }}
                            </x-ui.alert>
                        @endif

                        @if ($canAssign)
                            <div class="space-y-3 rounded-2xl border border-primary/30 bg-surface p-4 shadow-sm md:sticky md:top-20 md:z-10">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-bold text-ink">
                                        Move selected students into a cohort
                                    </p>
                                    <p class="text-xs text-ink-muted">
                                        Students who already started an official exam are locked and cannot be moved.
                                    </p>
                                </div>

                                <x-ui.selection-controls />

                                <div class="grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                                    <x-ui.field id="bulk-cohort-target" name="cohort_id" type="select"
                                        label="Destination cohort" data-cohort-target required>
                                        <option value="">Choose an active cohort…</option>
                                        @foreach ($activeCohorts as $cohort)
                                            <option value="{{ $cohort->cohort_id }}"
                                                @selected(old('cohort_id') === $cohort->cohort_id)>
                                                {{ $cohort->cohort_name }} ({{ $cohort->academic_year }})
                                            </option>
                                        @endforeach
                                    </x-ui.field>

                                    <x-ui.button type="submit" data-bulk-submit disabled class="min-h-11 w-full sm:w-auto">
                                        Assign selected students
                                    </x-ui.button>
                                </div>
                            </div>
                        @elseif ($errors->has('cohort_id'))
                            <x-ui.alert variant="danger">{{ $errors->first('cohort_id') }}</x-ui.alert>
                        @elseif ($users->isNotEmpty())
                            <x-ui.alert variant="warning">
                                {{ $activeCohorts->isEmpty()
                                    ? 'Create or restore an active cohort before assigning students.'
                                    : 'Every student on this page is research-locked and cannot be moved.' }}
                            </x-ui.alert>
                        @endif
                @endif

                {{-- Results list or clear empty state --}}
                @if ($users->isEmpty())
                    <div class="rounded-2xl border border-line bg-surface p-8 text-center">
                        <p class="font-display text-base font-extrabold text-ink">
                            {{ $hasFilters ? 'No users match your filters' : 'No accounts yet' }}
                        </p>
                        <p class="mt-1 text-sm text-ink-muted">
                            {{ $hasFilters
                                ? 'Try a different search term or clear one of the active filters above.'
                                : 'Registered student, faculty, and administrator accounts will appear here.' }}
                        </p>

                        @if ($hasFilters)
                            <div class="mt-4">
                                <x-ui.button variant="secondary" :href="route('admin.users.index', $resetFilters)">
                                    Clear all filters
                                </x-ui.button>
                            </div>
                        @endif
                    </div>
                @else
                    @foreach ($userGroups as $group)
                        @php
                            ($cohort = $group->first()->cohort)
                        @endphp

                        <div class="overflow-hidden rounded-2xl border border-line bg-surface">
                            @if ($studentsOnly)
                                <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-line bg-surface-2 px-4 py-3">
                                    <div>
                                        <h3 class="font-display text-sm font-extrabold text-ink">
                                            {{ $cohort?->cohort_name ?? 'Without a cohort' }}
                                        </h3>
                                        @if ($cohort)
                                            <p class="mt-0.5 text-xs text-ink-muted">
                                                {{ $cohort->academic_year }}{{ $cohort->archived_at ? ' · Archived' : '' }}
                                            </p>
                                        @endif
                                    </div>

                                    <span class="text-xs font-bold tabular-nums text-ink-muted">
                                        {{ $group->count() }} on this page
                                    </span>
                                </div>
                            @endif

                            <ul class="divide-y divide-line">
                                @foreach ($group as $managedUser)
                                    @php
                                        $fullName = trim($managedUser->fullName());
                                        $parts = preg_split('/\s+/', $fullName, -1, PREG_SPLIT_NO_EMPTY);
                                        $userInitials = strtoupper(
                                            substr($parts[0] ?? 'U', 0, 1)
                                            . (count($parts) > 1 ? substr($parts[array_key_last($parts)], 0, 1) : '')
                                        );
                                    @endphp

                                    <li class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-3 gap-y-2.5 px-4 py-3.5 transition-colors duration-150 ease-out hover:bg-surface-2/40 has-[:checked]:bg-primary-tint/25
                                        md:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)_minmax(0,1fr)_auto] md:items-center md:gap-x-4 md:py-4">
                                        {{-- Person --}}
                                        <div class="col-start-1 row-start-1 flex min-w-0 items-center gap-3">
                                            <span aria-hidden="true"
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-line bg-surface-2 font-display text-xs font-extrabold text-ink">
                                                {{ $userInitials }}
                                            </span>

                                            <div class="min-w-0">
                                                <p class="break-words text-sm font-bold leading-snug text-ink sm:text-base">
                                                    {{ $fullName }}
                                                </p>
                                                <p class="mt-0.5 text-xs leading-5 text-ink-muted [overflow-wrap:anywhere] sm:text-sm">
                                                    {{ $managedUser->email }}
                                                </p>
                                            </div>
                                        </div>

                                        {{-- Role / Cohort / Student ID --}}
                                        <div class="col-span-2 flex min-w-0 flex-wrap items-baseline gap-x-2 gap-y-0.5 pl-[3.25rem] text-sm md:col-span-1 md:block md:pl-0">
                                            @if ($studentsOnly)
                                                <span class="text-xs text-ink-muted md:block">Student ID</span>
                                                <span class="break-words font-semibold tabular-nums text-ink md:block">
                                                    {{ $managedUser->student_id ?? 'Not set' }}
                                                </span>
                                            @else
                                                <span class="font-semibold text-ink md:block">
                                                    {{ $roleLabels[$managedUser->role] ?? ucfirst($managedUser->role) }}
                                                </span>
                                                @if ($managedUser->role === 'student' || $managedUser->role === 'faculty')
                                                    <span class="break-words text-xs {{ $managedUser->cohort ? 'text-ink-muted' : 'font-semibold text-warning-ink' }} md:block">
                                                        {{ $managedUser->cohort?->cohort_name ?? 'Without a cohort' }}
                                                    </span>
                                                @endif
                                                @if ($managedUser->student_id)
                                                    <span class="text-xs tabular-nums text-ink-muted md:block">
                                                        ID {{ $managedUser->student_id }}
                                                    </span>
                                                @endif
                                            @endif
                                        </div>

                                        {{-- Status badges --}}
                                        <div class="col-span-2 flex min-w-0 flex-wrap gap-1.5 pl-[3.25rem] md:col-span-1 md:pl-0">
                                            @if ($managedUser->email_verified_at)
                                                <x-ui.badge variant="success">Email verified</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="warning">Email unverified</x-ui.badge>
                                            @endif

                                            @if ($managedUser->trashed())
                                                <x-ui.badge variant="danger">Deleted</x-ui.badge>
                                            @endif

                                            @if ($managedUser->research_locked)
                                                <x-ui.badge>Research locked</x-ui.badge>
                                            @endif
                                        </div>

                                        {{-- Row action --}}
                                        <div class="col-start-2 row-start-1 justify-self-end md:col-start-4">
                                            @if (! $assigning)
                                                <x-ui.button variant="secondary"
                                                    class="min-h-11 px-3.5 transition-[background-color,border-color,color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none"
                                                    :href="route('admin.users.edit', ['userId' => $managedUser->user_id])"
                                                    :aria-label="'Manage '.$fullName">
                                                    Manage
                                                </x-ui.button>
                                            @elseif ($canSelect && ! $managedUser->research_locked)
                                                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-line bg-surface px-3 text-sm font-bold text-ink transition-[background-color,border-color,transform] duration-150 ease-out hover:border-primary/40 hover:bg-surface-2 active:scale-[0.98] has-[:checked]:border-primary has-[:checked]:bg-primary-tint has-[:checked]:text-primary-ink motion-reduce:transform-none">
                                                    <input type="checkbox" class="rounded border-line" name="student_ids[]"
                                                        value="{{ $managedUser->user_id }}" data-row-select
                                                        data-cohort="{{ $managedUser->cohort_id }}"
                                                        aria-label="Select {{ $fullName }} for cohort assignment">
                                                    <span>Select</span>
                                                </label>
                                                <input type="hidden" name="original_cohorts[{{ $managedUser->user_id }}]"
                                                    value="{{ $managedUser->cohort_id }}">
                                            @elseif ($managedUser->research_locked)
                                                <span class="inline-flex min-h-11 items-center text-xs font-semibold text-ink-muted">
                                                    Locked
                                                </span>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                @endif

                @if ($assigning)
                    </form>
                @endif

                <x-admin.pager :paginator="$users" label="Users" />
            </section>
        </div>
    </div>
</x-app-layout>
