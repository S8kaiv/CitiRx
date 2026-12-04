@php
    $isAdminProfile = in_array($user->role, ['admin', 'dean', 'faculty'], true);

    $displayName = method_exists($user, 'fullName')
        ? trim($user->fullName())
        : trim($user->name ?? '');

    $displayName = $displayName !== '' ? $displayName : 'User';

    $nameParts = preg_split('/\s+/', $displayName, -1, PREG_SPLIT_NO_EMPTY);
    $firstInitial = mb_substr($nameParts[0], 0, 1);
    $lastInitial = count($nameParts) > 1
        ? mb_substr($nameParts[array_key_last($nameParts)], 0, 1)
        : '';
    $initials = mb_strtoupper($firstInitial.$lastInitial);

    $userLevel = $isStudent ? $user->level : null;
    $levelNumber = (int) ($userLevel?->level_number ?? $user->current_level ?? 1);
    $tierDisplayName = $userLevel?->tier?->tier_name ?? 'Beginner';
    $tierName = strtolower($tierDisplayName);

    $tierRingClasses = match (true) {
        str_contains($tierName, 'expert')
            => 'ring-2 ring-primary border-primary/40 bg-primary-tint text-primary shadow-[0_0_10px_rgba(109,74,255,0.35)]',
        str_contains($tierName, 'advanced')
            => 'ring-2 ring-[#0EA5A4] border-[#0EA5A4]/40 bg-[#0EA5A4]/10 text-[#0E7A79] shadow-[0_0_10px_rgba(14,165,164,0.35)]',
        str_contains($tierName, 'intermediate')
            => 'ring-2 ring-[#F5A623] border-[#F5A623]/40 bg-[#F5A623]/10 text-[#B45309] shadow-[0_0_10px_rgba(245,166,35,0.3)]',
        default => 'ring-2 ring-line-strong border-line bg-surface-2 text-ink',
    };

    $levelBadgeBg = match (true) {
        str_contains($tierName, 'expert') => 'bg-primary text-white',
        str_contains($tierName, 'advanced') => 'bg-[#0EA5A4] text-white',
        str_contains($tierName, 'intermediate') => 'bg-[#F5A623] text-white',
        default => 'bg-slate-700 text-white',
    };

    $streak = $user->currentStreak();
    $xp = (int) ($user->total_xp ?? 0);

    $readinessLabels = [
        'board_ready' => 'Board Ready',
        'approaching' => 'Approaching Readiness',
        'developing' => 'Developing',
        'at_risk' => 'At Risk',
    ];

    $settingsOpen = ! request()->boolean('progress') && (
        collect($errors->getBags())->contains(fn ($bag) => $bag->any())
        || session('status')
        || request()->query('tab') === 'settings'
    );

    $adminInitialTab = match (true) {
        $errors->updatePassword->any()
            || $errors->userDeletion->any()
            || session('status') === 'password-updated'
            || request()->query('tab') === 'security' => 'security',
        $errors->any()
            || in_array(session('status'), ['profile-updated', 'verification-link-sent'], true)
            || request()->query('tab') === 'account' => 'account',
        default => 'appearance',
    };

    $roleLabel = match ($user->role) {
        'admin' => 'Administrator',
        'dean' => 'Dean',
        default => ucfirst($user->role),
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        @if ($user->role === 'faculty')
            <x-faculty.page-header title="{{ __('Account Profile') }}" />
        @elseif ($isAdminProfile)
            <x-admin.page-header title="{{ __('Account Profile') }}" />
        @else
            <x-ui.page-header title="{{ __('Account Profile') }}" />
        @endif
    </x-slot>

    @if ($isAdminProfile)
        <div
            x-data="{ activeTab: @js($adminInitialTab) }"
            class="admin-surface pt-6 pb-20 font-sans text-ink antialiased"
        >
            <div class="mx-auto grid max-w-6xl gap-6 px-4 sm:px-6 lg:grid-cols-12 lg:items-start lg:px-8">
                {{-- Left Rail: Account Summary + Section Navigation --}}
                <aside class="space-y-4 lg:sticky lg:top-24 lg:col-span-4">
                    <section class="rounded-3xl border border-line bg-surface p-5 sm:p-6">
                        <div class="flex items-center gap-4">
                            <div
                                aria-hidden="true"
                                class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl border border-primary/25 bg-primary-tint font-display text-xl font-black text-primary-ink"
                            >
                                {{ $initials }}
                            </div>

                            <div class="min-w-0">
                                <h2 class="break-words font-display text-lg font-black text-ink">
                                    {{ $displayName }}
                                </h2>
                                <p class="mt-0.5 break-all text-xs font-medium text-ink-muted">
                                    {{ $user->email }}
                                </p>

                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <x-ui.badge variant="info">{{ $roleLabel }}</x-ui.badge>

                                    @if ($user->hasVerifiedEmail())
                                        <x-ui.badge variant="success">Verified</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="warning">Unverified</x-ui.badge>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <dl class="mt-5 grid grid-cols-2 gap-2.5 border-t border-line pt-4 text-xs">
                            <div class="rounded-xl bg-surface-2/60 px-3 py-2">
                                <dt class="font-bold text-ink-muted">Account role</dt>
                                <dd class="mt-0.5 font-extrabold text-ink">{{ $roleLabel }}</dd>
                            </div>

                            <div class="rounded-xl bg-surface-2/60 px-3 py-2">
                                <dt class="font-bold text-ink-muted">Member since</dt>
                                <dd class="mt-0.5 font-extrabold tabular-nums text-ink">
                                    {{ $user->created_at?->format('M Y') ?? '—' }}
                                </dd>
                            </div>
                        </dl>

                        <form method="POST" action="{{ route('logout') }}" class="mt-4 border-t border-line pt-4">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                            >
                                Log out
                            </button>
                        </form>
                    </section>

                    {{-- Plain-English Section Switcher --}}
                    <nav aria-label="Account sections" class="rounded-3xl border border-line bg-surface p-2.5">
                        <div class="grid gap-1.5 sm:grid-cols-3 lg:grid-cols-1" role="tablist">
                            <button
                                type="button"
                                role="tab"
                                @click="activeTab = 'appearance'"
                                :aria-selected="(activeTab === 'appearance').toString()"
                                :class="activeTab === 'appearance'
                                    ? 'border-primary/35 bg-primary-tint text-primary-ink'
                                    : 'border-transparent bg-transparent text-ink hover:bg-surface-2'"
                                class="flex min-h-12 w-full flex-col items-start justify-center rounded-2xl border px-3.5 py-2.5 text-left transition-[transform,background-color,border-color,color] duration-150 ease-out active:scale-[0.98] motion-reduce:transition-none"
                            >
                                <span class="text-sm font-extrabold">Appearance &amp; Themes</span>
                                <span class="text-xs opacity-80">Light/dark mode &amp; theme locker</span>
                            </button>

                            <button
                                type="button"
                                role="tab"
                                @click="activeTab = 'account'"
                                :aria-selected="(activeTab === 'account').toString()"
                                :class="activeTab === 'account'
                                    ? 'border-primary/35 bg-primary-tint text-primary-ink'
                                    : 'border-transparent bg-transparent text-ink hover:bg-surface-2'"
                                class="flex min-h-12 w-full flex-col items-start justify-center rounded-2xl border px-3.5 py-2.5 text-left transition-[transform,background-color,border-color,color] duration-150 ease-out active:scale-[0.98] motion-reduce:transition-none"
                            >
                                <span class="text-sm font-extrabold">Account details</span>
                                <span class="text-xs opacity-80">Update your name &amp; email</span>
                            </button>

                            <button
                                type="button"
                                role="tab"
                                @click="activeTab = 'security'"
                                :aria-selected="(activeTab === 'security').toString()"
                                :class="activeTab === 'security'
                                    ? 'border-primary/35 bg-primary-tint text-primary-ink'
                                    : 'border-transparent bg-transparent text-ink hover:bg-surface-2'"
                                class="flex min-h-12 w-full flex-col items-start justify-center rounded-2xl border px-3.5 py-2.5 text-left transition-[transform,background-color,border-color,color] duration-150 ease-out active:scale-[0.98] motion-reduce:transition-none"
                            >
                                <span class="text-sm font-extrabold">Password &amp; security</span>
                                <span class="text-xs opacity-80">Change password or deactivate</span>
                            </button>
                        </div>
                    </nav>
                </aside>

                {{-- Right Content Panels --}}
                <div class="min-w-0 space-y-5 lg:col-span-8">
                    {{-- Tab 1: Appearance & Themes --}}
                    <section x-show="activeTab === 'appearance'" class="space-y-5">
                        <div class="rounded-3xl border border-line bg-surface p-5 sm:p-6">
                            <div class="mb-4">
                                <h3 class="font-display text-lg font-extrabold text-ink">
                                    Reading comfort
                                </h3>
                                <p class="mt-1 text-sm leading-relaxed text-ink-muted">
                                    Switch between Light and Dark mode, or choose Auto to follow your computer&rsquo;s display setting.
                                </p>
                            </div>

                            <x-ui.comfort-toggle />
                        </div>

                        <div id="theme-locker" class="scroll-mt-24 rounded-3xl border border-line bg-surface p-5 sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-display text-lg font-extrabold text-ink">
                                        Theme Locker
                                    </h3>
                                    <p class="mt-1 text-sm leading-relaxed text-ink-muted">
                                        Choose a color theme for your workspace. Applies immediately across Light and Dark mode.
                                    </p>
                                </div>

                                <x-ui.badge variant="success">All themes unlocked</x-ui.badge>
                            </div>

                            <div class="mt-5 grid grid-cols-2 gap-3.5 sm:grid-cols-3">
                                <template x-for="theme in themes" :key="theme.id">
                                    <button
                                        type="button"
                                        x-on:click="applyTheme(theme.id)"
                                        :aria-pressed="globalTheme === theme.id"
                                        :aria-label="'Use ' + theme.name + ' theme'"
                                        :class="globalTheme === theme.id
                                            ? 'border-primary bg-primary-tint/70 ring-2 ring-primary/20'
                                            : 'border-line bg-surface hover:border-line-strong hover:bg-surface-2/50'"
                                        class="theme-locker-card flex min-w-0 flex-col items-center rounded-2xl border-2 p-3 text-center transition-[transform,border-color,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                    >
                                        <span class="theme-locker-preview" aria-hidden="true">
                                            <span
                                                class="theme-locker-art"
                                                :data-theme-preview="theme.id"
                                            ></span>
                                        </span>

                                        <span
                                            class="font-display text-sm font-black text-ink"
                                            x-text="theme.name"
                                        ></span>

                                        <span
                                            class="mt-1.5 inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                                            :class="globalTheme === theme.id
                                                ? 'border-primary/35 bg-primary-tint text-primary-ink'
                                                : 'border-line bg-surface-2 text-ink-muted'"
                                            x-text="globalTheme === theme.id ? 'Equipped' : 'Apply theme'"
                                        ></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </section>

                    {{-- Tab 2: Account Details --}}
                    <section x-show="activeTab === 'account'" x-cloak class="rounded-3xl border border-line bg-surface p-5 sm:p-6">
                        <div class="max-w-xl">
                            @include('profile.partials.update-profile-information-form')
                        </div>
                    </section>

                    {{-- Tab 3: Password & Security --}}
                    <section x-show="activeTab === 'security'" x-cloak class="space-y-5">
                        <div class="rounded-3xl border border-line bg-surface p-5 sm:p-6">
                            <div class="max-w-xl">
                                @include('profile.partials.update-password-form')
                            </div>
                        </div>

                        <div class="rounded-3xl border border-danger-strong/35 bg-surface p-5 sm:p-6">
                            <div class="max-w-xl">
                                @include('profile.partials.delete-user-form')
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    @else
        {{-- Student & Faculty Profile Layout (preserved) --}}
        <div
            class="pt-6 pb-20 font-sans text-ink antialiased"
            x-data="{ settingsOpen: @js($settingsOpen) }"
        >
            <div class="mx-auto grid gap-6 px-4 sm:px-6 lg:px-8 {{ $isStudent ? 'max-w-6xl lg:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)] lg:items-start' : 'max-w-4xl' }}">
                <x-ui.card class="min-w-0 space-y-5 {{ $isStudent ? 'lg:col-start-2 lg:row-start-1' : '' }}">
                    <h2 class="font-display text-lg font-black text-ink">Profile</h2>

                    <div class="flex min-w-0 items-center gap-4">
                        <div class="relative shrink-0">
                            <div
                                aria-hidden="true"
                                class="flex h-16 w-16 items-center justify-center rounded-2xl border-2 border-b-4 font-display text-xl font-black {{ $tierRingClasses }}"
                            >
                                {{ $initials }}
                            </div>

                            @if ($isStudent)
                                <span
                                    aria-label="Level {{ $levelNumber }}"
                                    class="absolute -bottom-1 -right-1 flex h-6 min-w-6 items-center justify-center rounded-full px-1.5 font-mono text-xs font-black ring-2 ring-surface shadow-xs {{ $levelBadgeBg }}"
                                >
                                    {{ $levelNumber }}
                                </span>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <h3 class="break-words font-display text-xl font-black text-ink">
                                {{ $displayName }}
                            </h3>

                            <p class="mt-0.5 break-words text-xs font-medium text-ink-muted">
                                {{ $user->email }}

                                @if ($isStudent && $user->cohort)
                                    · <span class="font-semibold text-ink">{{ $user->cohort->cohort_name }}</span>
                                @endif
                            </p>

                            <span class="mt-2 inline-block rounded-lg border-2 border-primary/20 bg-primary-tint px-2.5 py-0.5 font-display text-[10px] font-black uppercase tracking-wider text-primary-ink">
                                {{ $isStudent ? $tierDisplayName.' Tier' : ucfirst($user->role) }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-line pt-4">
                        <form method="POST" action="{{ route('logout') }}" class="mr-auto">
                            @csrf
                            <x-ui.button variant="ghost" type="submit">Log out</x-ui.button>
                        </form>

                        <x-ui.button
                            aria-controls="profile-settings"
                            aria-expanded="{{ $settingsOpen ? 'true' : 'false' }}"
                            x-bind:aria-expanded="settingsOpen ? 'true' : 'false'"
                            x-on:click="settingsOpen = !settingsOpen"
                        >
                            <span x-text="settingsOpen ? 'Close settings' : 'Settings'">
                                {{ $settingsOpen ? 'Close settings' : 'Settings' }}
                            </span>
                        </x-ui.button>
                    </div>
                </x-ui.card>

                @if ($isStudent)
                    <div
                        x-cloak
                        x-show="!settingsOpen"
                        class="min-w-0 space-y-6 lg:col-start-1 lg:row-start-1"
                    >
                        @include('profile.partials.student-progress')
                    </div>
                @endif

                <section id="profile-settings" aria-labelledby="profile-settings-heading" x-cloak x-show="settingsOpen" class="min-w-0 space-y-4 {{ $isStudent ? 'lg:col-start-1 lg:row-start-1' : '' }}">
                    <x-ui.card class="space-y-4">
                        <div>
                            <h3 class="font-display text-lg font-extrabold text-ink">
                                Reading comfort
                            </h3>

                            <p class="mt-1 text-sm leading-relaxed text-ink-muted">
                                Choose how CitiRx appears while you study or manage the system.
                                Auto follows your device setting.
                            </p>
                        </div>

                        <x-ui.comfort-toggle />
                    </x-ui.card>

                    @if ($isStudent)
                        <x-ui.card id="theme-locker" class="scroll-mt-24">
                            <h3 class="font-display text-lg font-black text-ink">
                                Theme Locker
                            </h3>

                            <p class="mt-1 text-xs font-medium text-ink-muted">
                                Use an unlocked theme across your student workspace.
                            </p>

                            <div class="mt-5 grid grid-cols-2 gap-4 md:grid-cols-3">
                                <template x-for="theme in themes" :key="theme.id">
                                    <div class="flex min-w-0 flex-col gap-1">
                                        <button
                                            type="button"
                                            x-on:click="applyTheme(theme.id)"
                                            :disabled="!isUnlocked(theme)"
                                            :aria-pressed="globalTheme === theme.id"
                                            :aria-label="isUnlocked(theme)
                                                ? 'Use ' + theme.name + ' theme'
                                                : theme.name + ' unlocks at level ' + theme.requiredLevel"
                                            :class="globalTheme === theme.id
                                                ? 'border-primary bg-primary-tint ring-2 ring-primary/20'
                                                : 'border-line bg-surface'"
                                            class="theme-locker-card flex flex-1 flex-col items-center rounded-2xl border-2 border-b-4 p-3 text-center disabled:cursor-not-allowed"
                                        >
                                            <span class="theme-locker-preview" aria-hidden="true">
                                                <span
                                                    class="theme-locker-art"
                                                    :data-theme-preview="theme.id"
                                                ></span>
                                            </span>

                                            <span
                                                class="font-display text-sm font-black text-ink"
                                                x-text="theme.name"
                                            ></span>

                                            <span
                                                class="mt-1 text-xs font-semibold text-ink-muted"
                                                x-text="globalTheme === theme.id
                                                    ? 'Equipped'
                                                    : (isUnlocked(theme) ? 'Ready to equip' : 'Unlocks at level ' + theme.requiredLevel)"
                                            ></span>
                                        </button>

                                        <template x-if="isUnlocked(theme)">
                                            <a
                                                :href="@js(route('dashboard', ['preview-theme' => '__theme__'])).replace('__theme__', encodeURIComponent(theme.id))"
                                                x-on:click="$el.hash = $event.detail > 0 ? 'theme-preview-motion' : ''"
                                                :aria-label="'Preview ' + theme.name + ' on your dashboard'"
                                                class="inline-flex min-h-11 items-center justify-center text-center text-xs font-bold text-primary-ink underline underline-offset-4"
                                            >
                                                Preview on dashboard
                                            </a>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </x-ui.card>
                    @endif

                    <x-ui.card>
                        <div class="max-w-xl">
                            @include('profile.partials.update-profile-information-form')
                        </div>
                    </x-ui.card>

                    <x-ui.card>
                        <div class="max-w-xl">
                            @include('profile.partials.update-password-form')
                        </div>
                    </x-ui.card>

                    <div class="rounded-3xl border border-danger-strong/35 bg-surface p-6 sm:p-8">
                        <div class="max-w-xl">
                            @include('profile.partials.delete-user-form')
                        </div>
                    </div>
                </section>
            </div>
        </div>
    @endif
</x-app-layout>
