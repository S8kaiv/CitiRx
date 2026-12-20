<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F8FAFC">

    <title>{{ config('app.name', 'CitiRx') }} PhLE Review</title>

    <x-ui.brand-favicon />
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    <x-ui.comfort-bootstrap />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
    $themeLevel = Auth::user()?->role === 'student' ? max(1, (int) (Auth::user()->current_level ?? 1)) : 1;

    /*
     * Hide navigation while the student is actively
     * answering Practice, Diagnostic, or Mock Board questions.
     */
    $isFocusMode = request()->routeIs(
        'practice.show',
        'practice.answer',
        'diagnostic.take',
        'diagnostic.answer',
        'mock-board.take',
        'mock-board.answer',
    );
@endphp

<body
    data-authenticated-page="true"
    data-surface="{{ $surface }}"
    x-data="themeManager(
        @js($themeLevel),
        @js($surface),
        @js(array_values(config('student-themes'))),
        @js(request()->routeIs('dashboard') ? request()->query('preview-theme') : null),
    )"
    :class="[
        globalTheme,
        {
            'has-earned-theme': globalTheme !== 'theme-standard',
            'theme-animations-paused': animationsPaused,
        },
    ]"
    class="isolate relative min-h-dvh bg-canvas font-sans
        text-ink antialiased selection:bg-primary-tint
        selection:text-primary-ink role-{{ $surface }}"
>

    @includeWhen($surface === 'student' && ! $isFocusMode, 'layouts.partials.student-theme-environment')
    
    @php
        /*
         * Auth::user() is appropriate in this shared layout.
         * Route middleware still provides the actual security.
         */
        $authUser = Auth::user();

        /*
         * Levels only apply to student accounts.
         */
        if ($authUser?->role === 'student') {
            $authUser->loadMissing('level.tier');
        }

        /*
         * User display name.
         */
        $displayName = trim($authUser?->fullName() ?? '');

        if ($displayName === '') {
            $displayName = 'User';
        }

        /*
         * Build profile initials from the first and last
         * parts of the user's full name.
         */
        $nameParts = preg_split('/\s+/', $displayName, -1, PREG_SPLIT_NO_EMPTY);
        $firstName = $nameParts[0] ?? 'U';
        $lastName = count($nameParts) > 1 ? $nameParts[array_key_last($nameParts)] : '';
        $initials = strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));

        /*
         * Resolve Level and Tier using the CitiRx User relationship.
         */
        $userLevel = $authUser?->role === 'student' ? $authUser->level : null;
        $levelNumber = (int) ($userLevel?->level_number ?? ($authUser?->current_level ?? 1));
        $tierName = strtolower($userLevel?->tier?->tier_name ?? 'beginner');

        /*
         * Text shown below the user's name.
         */
        $profileLabel =
            $authUser?->role === 'student'
                ? $userLevel?->tier?->tier_name ?? 'Beginner'
                : ucfirst($authUser?->role ?? 'Reviewee');

        /*
         * Avatar border styling based on the student's tier.
         */
        $tierRingClasses = match (true) {
            str_contains($tierName, 'expert')
                => 'ring-2 ring-primary border-primary/40 bg-primary-tint text-primary shadow-[0_0_10px_rgba(109,74,255,0.35)]',

            str_contains($tierName, 'advanced')
                => 'ring-2 ring-[#0EA5A4] border-[#0EA5A4]/40 bg-[#0EA5A4]/10 text-[#0E7A79] shadow-[0_0_10px_rgba(14,165,164,0.35)]',

            str_contains($tierName, 'intermediate')
                => 'ring-2 ring-[#F5A623] border-[#F5A623]/40 bg-[#F5A623]/10 text-[#B45309] shadow-[0_0_10px_rgba(245,166,35,0.3)]',

            default => 'border-line bg-surface-2 text-ink',
        };

        /*
         * Small Level badge attached to the avatar.
         */
        $levelBadgeBg = match (true) {
            str_contains($tierName, 'expert') => 'bg-primary text-white',
            str_contains($tierName, 'advanced') => 'bg-[#0EA5A4] text-white',
            str_contains($tierName, 'intermediate') => 'bg-[#F5A623] text-white',
            default => 'bg-slate-700 text-white',
        };

        $adminMoreActive = $authUser?->role === 'admin' && request()->routeIs(
            'admin.cohorts.*',
            'admin.questions.*',
            'admin.practice-questions.*',
            'content.pearls.*',
            'admin.research-participants.*',
            'admin.research-analytics.*',
            'admin.audit-logs.*',
            'admin.system-health.*',
            'profile.*',
        );
    @endphp

    <div class="relative z-10 min-h-screen flex flex-col md:flex-row">

        @if (!$isFocusMode)
            {{-- DESKTOP PERSISTENT LEFT SIDEBAR --}}
            <aside class="admin-sidebar hidden bg-surface px-4 py-5 md:fixed md:inset-y-0 md:z-30 md:flex md:w-64 md:flex-col md:justify-between">
                <div class="flex min-h-0 flex-1 flex-col">

                    {{-- Logo --}}
                    <div class="shrink-0 px-2 pb-5">
                        <a
                            href="{{ route('dashboard') }}"
                            class="group flex items-center gap-3 rounded-2xl p-1 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/25"
                        >
                            <span class="theme-reward-art relative block h-12 w-12 shrink-0 transition-transform duration-150 group-active:translate-y-0.5"
                                :data-theme-reward="globalTheme.slice('theme-'.length)">
                                <x-application-logo class="h-full w-full" />
                            </span>

                            <span class="min-w-0">
                                <span class="block font-display text-xl font-black leading-none tracking-[-0.02em] text-ink">
                                    CitiRx
                                </span>

                                <span class="mt-1 block text-[10px] font-extrabold uppercase tracking-[0.1em] text-ink-muted">
                                    {{ match ($authUser?->role) {
                                        'admin' => 'Admin Center',
                                        'faculty' => 'Faculty Workspace',
                            'dean' => 'Dean Workspace',
                                        default => 'PHLE Adaptive Prep',
                                    } }}
                                </span>
                            </span>
                        </a>
                    </div>

                    {{-- Navigation Rail --}}
                    <nav class="admin-sidebar-scroll min-h-0 flex-1 space-y-1 overflow-y-auto pr-1 font-display" aria-label="{{ match ($authUser?->role) {
                        'admin' => 'Administration',
                        'faculty' => 'Faculty navigation',
                        'dean' => 'Dean and administration',
                        default => 'Student navigation',
                    } }}">
                        @if (! in_array($authUser?->role, ['faculty', 'dean'], true))
                            <x-admin.nav-link
                                :href="route('dashboard')"
                                label="Dashboard"
                                icon="dashboard"
                                :active="request()->routeIs('dashboard')"
                            />
                        @endif

                        @if ($authUser?->role === 'student')
                            <x-admin.nav-link
                                :href="route('pearls.index')"
                                label="Micro Pearls"
                                icon="pearls"
                                :active="request()->routeIs('pearls.*')"
                            />

                            <x-admin.nav-link
                                :href="route('flashcards.index')"
                                label="Flashcards"
                                icon="questions"
                                :active="request()->routeIs('flashcards.*')"
                            />

                            <x-admin.nav-link
                                :href="route('leaderboard.index')"
                                label="Leaderboard"
                                icon="leaderboard"
                                :active="request()->routeIs('leaderboard.*')"
                            />

                            <x-admin.nav-link
                                :href="route('mock-board.intro')"
                                label="Mock Board"
                                icon="mock-board"
                                :active="request()->routeIs('mock-board.*')"
                            />

                            <x-admin.nav-link
                                :href="route('vault.index')"
                                label="Rx Vault"
                                icon="vault"
                                :active="request()->routeIs('vault.*')"
                            />

                            <x-admin.nav-link
                                :href="route('readiness.show')"
                                label="Readiness"
                                icon="readiness"
                                :active="request()->routeIs('readiness.*')"
                            />
                        @endif

                        @if ($authUser?->role === 'faculty')
                            <x-faculty.desktop-navigation />
                        @endif

                        @if ($authUser?->role === 'dean')
                            @php
                                $deanOpenInterventions = \App\Models\FacultyIntervention::query()->where('is_completed', false)->count();
                                $deanPendingNames = \App\Models\StudentNameRequest::query()->where('status', 'pending')->count();
                                $deanPendingReviews = \App\Models\ResearchFormVersion::query()->where('status', \App\Models\ResearchFormVersion::STATUS_IN_REVIEW)->count();
                            @endphp

                            <x-admin.nav-link
                                :href="route('dean.dashboard')"
                                label="Dashboard"
                                icon="dashboard"
                                :active="request()->routeIs('dean.dashboard')"
                            />

                            <x-admin.nav-link
                                :href="route('dean.students.index')"
                                label="Students"
                                icon="users"
                                :badge="$deanPendingNames"
                                :active="request()->routeIs('dean.students.*', 'dean.names.*')"
                            />

                            <x-admin.nav-link
                                :href="route('dean.cohorts.index')"
                                label="Cohorts"
                                icon="cohorts"
                                :active="request()->routeIs('dean.cohorts.*')"
                            />

                            <div class="admin-nav-group-label">
                                Operations
                            </div>

                            <x-admin.nav-link
                                :href="route('dean.interventions.index')"
                                label="Interventions"
                                icon="participants"
                                :badge="$deanOpenInterventions"
                                :active="request()->routeIs('dean.interventions.*')"
                            />

                            <x-admin.nav-link
                                :href="route('content.pearls.index')"
                                label="Micro Pearls"
                                icon="pearls"
                                :active="request()->routeIs('content.pearls.*')"
                            />

                            <x-admin.nav-link
                                :href="route('dean.practice-questions.index')"
                                label="Practice questions"
                                icon="questions"
                                :active="request()->routeIs('dean.practice-questions.*')"
                            />

                            <div class="admin-nav-group-label">
                                Research
                            </div>

                            <x-admin.nav-link
                                :href="route('dean.research-forms.index')"
                                label="Research reviews"
                                icon="forms"
                                :badge="$deanPendingReviews"
                                :active="request()->routeIs('dean.research-forms.*')"
                            />

                            <x-admin.nav-link
                                :href="route('dean.item-analysis.index')"
                                label="Item Analysis"
                                icon="analytics"
                                :active="request()->routeIs('dean.item-analysis.*')"
                            />

                            <x-admin.nav-link
                                :href="route('research-editor.index')"
                                label="Form editor"
                                icon="questions"
                                :active="request()->routeIs('research-editor.*')"
                            />
                        @endif

                        @if ($authUser?->role === 'admin')
                            <div class="admin-nav-group-label">
                                People &amp; Cohorts
                            </div>

                            <x-admin.nav-link
                                :href="route('admin.users.index')"
                                label="Users"
                                icon="users"
                                :active="request()->routeIs(
                                    'admin.users.*',
                                )"
                            />

                            <x-admin.nav-link
                                :href="route('admin.cohorts.index')"
                                label="Cohorts"
                                icon="cohorts"
                                :active="request()->routeIs('admin.cohorts.*')"
                            />

                            <div class="admin-nav-group-label">
                                Content &amp; Forms
                            </div>

                            <x-admin.nav-link
                                :href="route('admin.questions.index')"
                                label="Question Bank"
                                icon="questions"
                                :active="request()->routeIs('admin.questions.*', 'admin.practice-questions.*')"
                            />

                            <x-admin.nav-link
                                :href="route('content.pearls.index')"
                                label="Micro Pearls"
                                icon="pearls"
                                :active="request()->routeIs('content.pearls.*')"
                            />

                            <x-admin.nav-link
                                :href="route('admin.research-forms.index')"
                                label="Research Forms"
                                icon="forms"
                                :active="request()->routeIs(
                                    'admin.research-forms.*',
                                    'admin.research-form-imports.*',
                                    'research-editor.*',
                                )"
                            />

                            <div class="admin-nav-group-label">
                                Research &amp; Pilot
                            </div>

                            <x-admin.nav-link
                                :href="route('admin.research-participants.index')"
                                label="Participant Scope"
                                icon="participants"
                                :active="request()->routeIs(
                                    'admin.research-participants.*',
                                )"
                            />

                            <x-admin.nav-link
                                :href="route('admin.research-analytics.index')"
                                label="Research Analytics"
                                icon="analytics"
                                :active="request()->routeIs(
                                    'admin.research-analytics.*',
                                )"
                            />

                            <div class="admin-nav-group-label">
                                System
                            </div>

                            <x-admin.nav-link
                                :href="route('admin.audit-logs.index')"
                                label="Audit History"
                                icon="audit"
                                :active="request()->routeIs(
                                    'admin.audit-logs.*',
                                )"
                            />

                            <x-admin.nav-link
                                :href="route('admin.system-health.index')"
                                label="System Health"
                                icon="health"
                                :active="request()->routeIs(
                                    'admin.system-health.*',
                                )"
                            />
                        @endif
                    </nav>
                </div>

                <div class="mt-4 shrink-0 border-t-2 border-line pt-4">
                    <div class="mb-2 px-2">
                        <span
                            class="inline-flex rounded-lg bg-primary-tint px-2.5 py-1
                                text-[10px] font-extrabold uppercase tracking-[0.1em]
                                text-primary"
                        >
                            {{ match ($authUser?->role) {
                                'admin' => 'Administrator',
                                'faculty' => 'Faculty',
                                'dean' => 'Dean',
                                'student' => 'Student',
                                default => 'Account',
                            } }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2 px-1">
                        <a
                            href="{{ route('profile.edit') }}"
                            title="Account Settings"
                            class="group flex min-w-0 flex-1 items-center gap-2.5
                                rounded-2xl border-2 border-transparent p-2
                                transition-[background-color,border-color] duration-150 ease-out
                                hover:border-line hover:bg-surface-2"
                        >
                            <div class="relative shrink-0">
                                <div
                                    class="flex h-10 w-10 items-center justify-center
                                        rounded-xl border-2 border-b-4 font-display
                                        text-xs font-black transition-[background-color,border-color,color] duration-150 ease-out
                                        {{ $tierRingClasses }}"
                                >
                                    {{ $initials }}
                                </div>

                                @if ($authUser?->role === 'student')
                                    <span
                                        class="profile-level-badge absolute -bottom-1 -right-1 flex h-4 min-w-4
                                            items-center justify-center rounded-full px-1
                                            font-mono text-[9px] font-black shadow-xs
                                            ring-2 ring-surface {{ $levelBadgeBg }}"
                                    >
                                        {{ $levelNumber }}
                                    </span>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1 text-left">
                                <span
                                    class="block truncate font-display text-xs font-extrabold
                                        text-ink transition-colors duration-150 group-hover:text-primary"
                                >
                                    {{ $displayName }}
                                </span>

                                <span
                                    class="block truncate text-[10px] font-semibold
                                        capitalize text-ink-muted"
                                >
                                    {{ $profileLabel }}
                                </span>
                            </div>
                        </a>

                        <form
                            method="POST"
                            action="{{ route('logout') }}"
                            class="shrink-0"
                        >
                            @csrf

                            <button
                                type="submit"
                                title="Log Out"
                                aria-label="Log out"
                                class="rounded-xl border-2 border-b-4 border-line
                                    p-2.5 text-ink-muted transition-[background-color,color,transform] duration-150 ease-out
                                    hover:bg-surface-2 hover:text-ink
                                    active:translate-y-0.5 active:border-b-2 motion-reduce:transform-none"
                            >
                                <svg
                                    class="h-4 w-4"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke-width="2.25"
                                    stroke="currentColor"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M15.75 9V5.25A2.25 2.25 0 0 0
                                            13.5 3h-6a2.25 2.25 0 0 0-2.25
                                            2.25v13.5A2.25 2.25 0 0 0 7.5
                                            21h6a2.25 2.25 0 0 0 2.25-2.25V15M12
                                            9l-3 3m0 0 3 3m-3-3h12.75"
                                    />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>

            </aside>

            {{-- MOBILE BOTTOM NAVIGATION BAR --}}
            <nav
                aria-label="Mobile navigation"
                class="app-mobile-nav fixed inset-x-0 bottom-0 z-40 flex items-center justify-around border-t border-line bg-surface/95 font-display text-[10px] font-bold shadow-lg backdrop-blur-md md:hidden"
            >
                {{-- Home --}}
                @if (! in_array($authUser?->role, ['faculty', 'dean'], true))
                    <x-admin.mobile-link :href="route('dashboard')" label="Home" icon="dashboard" :active="request()->routeIs('dashboard')"/>
                @endif

                @if ($authUser?->role === 'student')
                    <x-admin.mobile-link
                        :href="route('leaderboard.index')"
                        label="Ranks"
                        icon="leaderboard"
                        :active="request()->routeIs('leaderboard.*')"
                    />

                    <x-admin.mobile-link
                        :href="route('vault.index')"
                        label="Vault"
                        icon="vault"
                        :active="request()->routeIs('vault.*')"
                    />
                @endif

                @if ($authUser?->role === 'faculty')
                    <x-faculty.mobile-navigation />
                @endif

                @if ($authUser?->role === 'dean')
                    <x-admin.mobile-link
                        :href="route('dean.dashboard')"
                        label="Home"
                        icon="dashboard"
                        :active="request()->routeIs('dean.students.*') || (request()->routeIs('dean.dashboard') && request()->query('view') !== 'interventions')"
                    />
                    <x-admin.mobile-link
                        :href="route('dean.cohorts.index')"
                        label="Cohorts"
                        icon="cohorts"
                        :active="request()->routeIs('dean.cohorts.*')"
                    />
                    <x-admin.mobile-link
                        :href="route('dean.interventions.index')"
                        label="Support"
                        icon="participants"
                        :active="request()->routeIs('dean.interventions.*')"
                    />
                    <x-admin.mobile-link :href="route('dean.names.index')" label="Names" icon="users" :active="request()->routeIs('dean.names.*')" />
                    <x-admin.mobile-link :href="route('research-editor.index')" label="Editor" icon="questions" :active="request()->routeIs('research-editor.*')" />
                    <x-admin.mobile-link :href="route('dean.item-analysis.index')" label="Items" icon="analytics" :active="request()->routeIs('dean.item-analysis.*')" />
                    <x-admin.mobile-link
                        :href="route('dean.research-forms.index')"
                        label="Reviews"
                        icon="forms"
                        :active="request()->routeIs('dean.research-forms.*')"
                    />
                @endif

                @if ($authUser?->role === 'admin')
                    <x-admin.mobile-link
                        :href="route('admin.users.index')"
                        label="Users"
                        icon="users"
                        :active="request()->routeIs('admin.users.*')"
                    />

                    <x-admin.mobile-link
                        :href="route('admin.research-forms.index')"
                        label="Forms"
                        icon="forms"
                        :active="request()->routeIs(
                            'admin.research-forms.*',
                            'admin.research-form-imports.*',
                            'research-editor.*',
                        )"
                    />

                    <div
                        x-data="{ menuOpen: false }"
                        class="app-mobile-more min-w-0"
                    >
                        <button
                            type="button"
                            class="admin-mobile-link {{ $adminMoreActive ? 'text-primary' : 'text-ink-muted' }}"
                            @if ($adminMoreActive) aria-current="page" @endif
                            aria-haspopup="dialog"
                            aria-controls="admin-mobile-menu"
                            x-bind:aria-expanded="menuOpen ? 'true' : 'false'"
                            x-on:click="
                                $refs.adminMenu.showModal();
                                menuOpen = true;
                            "
                        >
                            <x-admin.icon
                                name="menu"
                                class="h-5 w-5"
                            />

                            <span>More</span>
                        </button>

                        <dialog
                            id="admin-mobile-menu"
                            x-ref="adminMenu"
                            x-on:close="menuOpen = false"
                            class="admin-mobile-dialog"
                            aria-labelledby="admin-mobile-menu-title"
                        >
                            <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-line bg-surface px-5 py-4">
                                <div>
                                    <h2
                                        id="admin-mobile-menu-title"
                                        class="font-display text-lg font-extrabold text-ink"
                                    >
                                        Administration
                                    </h2>

                                    <p class="mt-0.5 text-xs text-ink-muted">
                                        Additional management tools
                                    </p>
                                </div>

                                <form method="dialog">
                                    <button
                                        type="submit"
                                        class="flex h-11 w-11 items-center justify-center rounded-xl text-ink-muted hover:bg-surface-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/25"
                                        aria-label="Close admin menu"
                                    >
                                        <x-admin.icon
                                            name="close"
                                            class="h-5 w-5"
                                        />
                                    </button>
                                </form>
                            </div>

                            <nav
                                class="grid gap-1 p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]"
                                aria-label="Additional administration"
                            >
                                <div class="admin-nav-group-label">
                                    People &amp; Cohorts
                                </div>

                                <x-admin.nav-link
                                    :href="route('admin.cohorts.index')"
                                    label="Cohorts"
                                    icon="cohorts"
                                    :active="request()->routeIs('admin.cohorts.*')"
                                />

                                <div class="admin-nav-group-label">
                                    Content &amp; Forms
                                </div>

                                <x-admin.nav-link
                                    :href="route('admin.questions.index')"
                                    label="Question Bank"
                                    icon="questions"
                                    :active="request()->routeIs(
                                        'admin.questions.*',
                                        'admin.practice-questions.*',
                                    )"
                                />

                                <x-admin.nav-link
                                    :href="route('content.pearls.index')"
                                    label="Micro Pearls"
                                    icon="pearls"
                                    :active="request()->routeIs('content.pearls.*')"
                                />

                                <x-admin.nav-link
                                    :href="route('admin.research-form-imports.index')"
                                    label="Research Imports"
                                    icon="imports"
                                    :active="request()->routeIs('admin.research-form-imports.*')"
                                />

                                <div class="admin-nav-group-label">
                                    Research &amp; Pilot
                                </div>

                                <x-admin.nav-link
                                    :href="route('admin.research-participants.index')"
                                    label="Participant Scope"
                                    icon="participants"
                                    :active="request()->routeIs('admin.research-participants.*')"
                                />

                                <x-admin.nav-link
                                    :href="route('admin.research-analytics.index')"
                                    label="Research Analytics"
                                    icon="analytics"
                                    :active="request()->routeIs('admin.research-analytics.*')"
                                />

                                <div class="admin-nav-group-label">
                                    System
                                </div>

                                <x-admin.nav-link
                                    :href="route('admin.audit-logs.index')"
                                    label="Audit History"
                                    icon="audit"
                                    :active="request()->routeIs('admin.audit-logs.*')"
                                />

                                <x-admin.nav-link
                                    :href="route('admin.system-health.index')"
                                    label="System Health"
                                    icon="health"
                                    :active="request()->routeIs('admin.system-health.*')"
                                />

                                <div class="admin-nav-group-label">
                                    Account
                                </div>

                                <x-admin.nav-link
                                    :href="route('profile.edit')"
                                    label="Profile"
                                    icon="profile"
                                    :active="request()->routeIs('profile.*')"
                                />
                            </nav>
                        </dialog>
                    </div>
                @endif

                {{-- Profile --}}
                @if ($authUser?->role === 'student')
                    <div
                        x-data="{ menuOpen: false }"
                        class="app-mobile-more min-w-0"
                    >
                        <button
                            type="button"
                            class="admin-mobile-link text-ink-muted"
                            aria-haspopup="dialog"
                            aria-controls="student-mobile-menu"
                            x-bind:aria-expanded="menuOpen ? 'true' : 'false'"
                            x-on:click="
                                $refs.studentMenu.showModal();
                                menuOpen = true;
                            "
                        >
                            <x-admin.icon name="menu" class="h-5 w-5" />
                            <span>More</span>
                        </button>

                        <dialog
                            id="student-mobile-menu"
                            x-ref="studentMenu"
                            x-on:close="menuOpen = false"
                            class="admin-mobile-dialog"
                            aria-labelledby="student-mobile-menu-title"
                        >
                            <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-line bg-surface px-5 py-4">
                                <h2
                                    id="student-mobile-menu-title"
                                    class="font-display text-lg font-extrabold text-ink"
                                >
                                    More
                                </h2>

                                <form method="dialog">
                                    <button
                                        type="submit"
                                        aria-label="Close student menu"
                                        class="flex h-11 w-11 items-center justify-center rounded-xl text-ink-muted hover:bg-surface-2"
                                    >
                                        <x-admin.icon name="close" class="h-5 w-5" />
                                    </button>
                                </form>
                            </div>

                            <nav
                                aria-label="Additional student navigation"
                                class="grid gap-1 p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]"
                            >
                                <x-admin.nav-link
                                    :href="route('pearls.index')"
                                    label="Micro Pearls"
                                    icon="pearls"
                                    :active="request()->routeIs('pearls.*')"
                                />

                                <x-admin.nav-link
                                    :href="route('flashcards.index')"
                                    label="Flashcards"
                                    icon="questions"
                                    :active="request()->routeIs('flashcards.*')"
                                />

                                <x-admin.nav-link
                                    :href="route('mock-board.intro')"
                                    label="Mock Board"
                                    icon="mock-board"
                                    :active="request()->routeIs('mock-board.*')"
                                />

                                <x-admin.nav-link
                                    :href="route('readiness.show')"
                                    label="Readiness"
                                    icon="readiness"
                                    :active="request()->routeIs('readiness.*')"
                                />

                                <x-admin.nav-link
                                    :href="route('profile.edit')"
                                    label="Profile"
                                    icon="profile"
                                    :active="request()->routeIs('profile.*')"
                                />
                            </nav>
                        </dialog>
                    </div>
                @elseif ($authUser?->role !== 'admin')
                    <x-admin.mobile-link
                        :href="route('profile.edit')"
                        label="Profile"
                        icon="profile"
                        :active="request()->routeIs('profile.*')"
                    />
                @endif
            </nav>
        @endif

        {{-- MAIN CONTENT AREA --}}
        <div
            @if ($isFocusMode)
                data-assessment-content
                inert
                tabindex="-1"
            @endif
            class="flex min-w-0 flex-1 flex-col {{ !$isFocusMode ? 'app-content-shell md:pl-64' : '' }}"
        >
            @isset($header)
                <header class="admin-topbar sticky top-0 z-20 border-b bg-surface">
                    <div class="mx-auto w-full max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main class="flex-1">
                {{ $slot }}
            </main>
        </div>

    </div>
    @if ($isFocusMode)
        <x-ui.assessment-guard />
    @endif
    <x-ui.confirm-dialog />
</body>

</html>
