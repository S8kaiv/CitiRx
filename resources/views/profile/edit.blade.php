<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header
            title="{{ __('Account Profile') }}"
        />
    </x-slot>

    @php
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
            default => 'ring-2 ring-slate-300 border-slate-200 bg-surface-2 text-ink',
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
    @endphp

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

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

                <div class="rounded-3xl border-2 border-b-4 border-weak/40 bg-surface p-6 shadow-sm sm:p-8">
                    <div class="max-w-xl">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
