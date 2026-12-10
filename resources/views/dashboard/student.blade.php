<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header class="rx-student-dashboard-header">
            <x-slot:title>
                <span class="block lg:hidden">Dashboard</span>
                <span class="hidden lg:block">Student Dashboard</span>
            </x-slot:title>
            <x-slot:actions>
                @php
                    $streak = $user->currentStreak();
                    $xp = (int) ($user->total_xp ?? 0);
                @endphp

                {{-- Streak Pill --}}
                <div class="flex items-center gap-1 rounded-xl border-2 border-b-2 sm:border-b-4 border-[#F5A623]/30 bg-gold-tint px-2.5 py-1 sm:px-3.5 sm:py-1.5 font-display font-bold text-gold-ink shadow-2xs"
                    title="{{ $streak }}-day streak. Complete a practice session with 10 eligible answers and at least 70% accuracy. Speed-flagged answers do not count. One credit per Manila day.">
                    <span class="text-xs sm:text-sm">🔥</span>
                    <span class="text-xs sm:text-sm font-black">{{ $streak }}</span>
                    <span class="text-[9px] tracking-wider opacity-80 hidden xs:inline">DAYS</span>
                </div>

                {{-- XP Pill --}}
                <div class="flex items-center gap-1 rounded-xl border-2 border-b-2 sm:border-b-4 border-[#F5A623]/30 bg-gold-tint px-2.5 py-1 sm:px-3.5 sm:py-1.5 font-display font-bold text-gold-ink shadow-2xs"
                    title="Total experience points">
                    <span class="text-xs sm:text-sm">⚡</span>
                    <span class="text-xs sm:text-sm font-black">{{ number_format($xp) }}</span>
                    <span class="text-[9px] tracking-wider opacity-80 hidden xs:inline">XP</span>
                </div>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    @php
        // Readiness badge styles with CitiRx design tokens
        $readinessStyles = match ($readinessBand ?? null) {
            'board_ready' => [
                'label' => 'Board Ready',
                'bg' => 'bg-strong-tint',
                'text' => 'text-strong-ink',
                'border' => 'border-[#22C55E]/40',
                'hex' => '#22C55E',
            ],
            'approaching' => [
                'label' => 'Approaching Readiness',
                'bg' => 'bg-clinical-tint',
                'text' => 'text-clinical-ink',
                'border' => 'border-[#0EA5A4]/40',
                'hex' => '#0EA5A4',
            ],
            'developing' => [
                'label' => 'Developing',
                'bg' => 'bg-gold-tint',
                'text' => 'text-gold-ink',
                'border' => 'border-[#F5A623]/40',
                'hex' => '#F5A623',
            ],
            'at_risk' => [
                'label' => 'At Risk',
                'bg' => 'bg-weak-tint',
                'text' => 'text-weak-ink',
                'border' => 'border-[#F0524F]/40',
                'hex' => '#F0524F',
            ],
            default => [
                'label' => 'Pending Diagnostic',
                'bg' => 'bg-slate-100',
                'text' => 'text-muted-ink',
                'border' => 'border-slate-200',
                'hex' => '#94A3B8',
            ],
        };

        $diagnosticUrl = $inProgressDiagnostic ? route('diagnostic.take', ['session' => $inProgressDiagnostic->session_id]) : route('diagnostic.intro');
    @endphp

    <div class="py-6 font-sans text-slate-900 antialiased">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section x-cloak x-show="previewThemeId" aria-labelledby="theme-preview-title"
                class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
                <div class="flex items-center gap-3">
                    @foreach (config('student-themes') as $theme)
                        <template x-if="previewThemeId === @js($theme['id'])">
                            <x-theme-reward-art :theme="$theme" />
                        </template>
                    @endforeach
                    <div>
                        <h2 id="theme-preview-title" class="font-display text-base font-extrabold text-ink">
                            Previewing <span x-text="previewThemeName"></span>
                        </h2>
                        <p class="text-sm text-ink-muted">Equip this theme to use it across your workspace.</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button variant="secondary" x-on:click="finishThemePreview(false, $event.detail > 0)">Cancel</x-ui.button>
                    <x-ui.button x-on:click="finishThemePreview(true)">Equip theme</x-ui.button>
                </div>
            </section>


            {{-- Welcome Bar --}}
            <p class="font-display text-base font-bold text-ink">
                Welcome back, {{ $user->fullName() }}!
            </p>

            @if (session('status'))
                <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
            @endif

            @if ($user->cohort_id === null)
                <section
                    aria-labelledby="join-cohort-heading"
                    class="rounded-3xl border-2 border-b-4 border-primary/25 bg-white p-5 shadow-sm sm:p-6"
                >
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div class="max-w-lg">
                            <span class="font-display text-[10px] font-bold uppercase tracking-wider text-primary">
                                Join Your Batch
                            </span>
                            <h2 id="join-cohort-heading" class="mt-0.5 font-display text-lg font-extrabold text-slate-900">
                                Have a cohort class code?
                            </h2>
                            <p class="mt-1 text-xs leading-relaxed text-muted-ink">
                                Enter the code from your faculty advisor or dean to join your review cohort.
                            </p>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('student.cohort.join') }}"
                            class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-start"
                        >
                            @csrf
                            <div class="min-w-0 sm:w-52">
                                <label for="dashboard_class_code" class="sr-only">Cohort class code</label>
                                <input
                                    id="dashboard_class_code"
                                    type="text"
                                    name="class_code"
                                    value="{{ old('class_code') }}"
                                    maxlength="16"
                                    required
                                    placeholder="RX-7K4M-9P"
                                    x-on:input="$el.value = $el.value.toUpperCase()"
                                    class="ui-field-control font-mono uppercase tracking-wider"
                                >
                                @error('class_code')
                                    <p class="mt-1 text-xs font-semibold text-danger-ink" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <x-ui.button type="submit" class="shrink-0">
                                Join Cohort
                            </x-ui.button>
                        </form>
                    </div>
                </section>
            @endif

            <div class="grid gap-6 lg:grid-cols-5">
                <section
                    class="relative overflow-hidden rounded-[1.5rem] border-2 border-b-4 border-primary/30 bg-primary-tint/40 p-6 shadow-sm sm:p-8 lg:col-span-3"
                >
                    @if ($inProgressPractice || (! $user->is_diagnostic_completed && $inProgressDiagnostic))
                        <span class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-gold-tint px-2.5 py-0.5 text-xs font-bold text-gold-ink">
                            <span class="h-2 w-2 animate-pulse rounded-full bg-gold"></span>
                            In progress
                        </span>
                    @endif

                    <h2 class="font-display text-2xl font-extrabold text-slate-900 sm:text-3xl">
                        @if ($user->is_diagnostic_completed)
                            Adaptive Practice
                        @elseif ($inProgressDiagnostic)
                            Diagnostic Assessment
                        @else
                            Start Your Diagnostic
                        @endif
                    </h2>

                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-700">
                        @if ($user->is_diagnostic_completed)
                            Continue targeted practice sessions to expand your mastery scores across pharmacy domains.
                        @elseif ($inProgressDiagnostic)
                            Pick up where you left off to measure your baseline and unlock adaptive practice.
                        @else
                            Take a quick baseline diagnostic across all 6 PhLE subjects to unlock adaptive practice.
                        @endif
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-4">
                        @if (! $user->is_diagnostic_completed)
                            <x-ui.button class="practice-cta" :href="$diagnosticUrl">
                                <span class="practice-cta-icon">
                                    <x-admin.icon name="practice" class="h-5 w-5" />
                                </span>
                                {{ $inProgressDiagnostic ? 'Resume Diagnostic' : 'Start Diagnostic' }}
                            </x-ui.button>
                        @elseif ($inProgressPractice)
                            <x-ui.button class="practice-cta" :href="route('practice.show', ['session' => $inProgressPractice->session_id])">
                                <span class="practice-cta-icon">
                                    <x-admin.icon name="practice" class="h-5 w-5" />
                                </span>
                                Resume Session
                            </x-ui.button>
                        @else
                            <x-ui.button class="practice-cta" aria-haspopup="dialog" aria-controls="practice-setup-dialog" x-on:click="$dispatch('open-modal', 'practice-setup')">
                                <span class="practice-cta-icon">
                                    <x-admin.icon name="practice" class="h-5 w-5" />
                                </span>
                                Practice
                            </x-ui.button>
                        @endif
                    </div>
                </section>

                <aside class="rounded-3xl border-2 border-b-4 border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2">
                    <h2 class="font-display text-lg font-black text-slate-900">Progress</h2>

                    <div @class([
                        'mt-4 grid items-center gap-5',
                        'sm:grid-cols-2' => $user->is_diagnostic_completed,
                    ])>
                        @if ($user->is_diagnostic_completed)
                            <div class="min-w-0 text-center">
                                <h3 class="font-display text-xs font-extrabold uppercase tracking-wider text-muted-ink">
                                    Predicted PhLE Readiness
                                </h3>

                                <div class="mt-4 flex flex-col items-center">
                                    @php
                                        $pct = (float) ($user->predicted_readiness_pct ?? 0);

                                        $dashPct = max(0, min(100, $pct));

                                        $dashCircumference = 251.33;

                                        /*
                                         * Server-rendered fallback for cases where JavaScript
                                         * is unavailable or has not loaded yet.
                                         */
                                        $dashOffset = $dashCircumference * (1 - $dashPct / 100);
                                    @endphp

                                    <div class="relative mb-2 flex h-24 w-24 items-center justify-center"
                                        x-data="readinessRing(
                                            @js($dashPct),
                                            @js($dashCircumference)
                                        )">

                                        <svg class="absolute inset-0 h-full w-full -rotate-90 transform"
                                            viewBox="0 0 100 100">
                                            <circle cx="50" cy="50" r="40" fill="none" stroke="#E2E8F0"
                                                stroke-width="10" />
                                            <circle x-ref="ring" cx="50" cy="50" r="40" fill="none"
                                                stroke="{{ $readinessStyles['hex'] }}" stroke-width="10"
                                                stroke-linecap="round" stroke-dasharray="{{ $dashCircumference }}"
                                                stroke-dashoffset="{{ round($dashOffset, 2) }}" />
                                        </svg>

                                        <div class="absolute flex flex-col items-center justify-center">
                                            <span class="font-display text-2xl font-extrabold text-slate-900 leading-none">
                                                <span x-text="displayScore">
                                                    {{ number_format($dashPct, 1) }}
                                                </span>
                                            </span>
                                        </div>
                                    </div>

                                    <span
                                        class="inline-flex items-center rounded-full border px-3 py-1 font-display text-xs font-bold {{ $readinessStyles['bg'] }} {{ $readinessStyles['text'] }} {{ $readinessStyles['border'] }}">
                                        {{ $readinessStyles['label'] }}
                                    </span>
                                </div>
                            </div>
                        @endif

                        <div class="min-w-0">
                            <x-xp-journey
                                :current-xp="$user->total_xp"
                                :current-level="max(1, (int) $user->current_level)"
                                :theme-xp-thresholds="$themeXpThresholds"
                            />
                        </div>
                    </div>
                </aside>
            </div>

            @if ($user->is_diagnostic_completed)
                <x-study-plan :recommendation="$studyRecommendation" :dashboard="true" />
            @endif
        </div>
    </div>
    <x-modal name="practice-setup" max-width="xl" blur-backdrop :show="request()->boolean('practice') || $errors->hasAny(['length', 'domain_filter_id'])">
        @include('practice.setup')
    </x-modal>
    <x-study-coach />
</x-app-layout>
