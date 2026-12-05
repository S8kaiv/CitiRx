<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="Research Reviews">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('research-editor.index')">
                    Open Form Editor
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    @php
        $formMeta = [
            \App\Models\Question::FORM_PRE_TEST_A => [
                'title' => 'Diagnostic Pre-Test (Form A)',
                'subtitle' => 'Baseline assessment taken before adaptive review begins.',
            ],
            \App\Models\Question::FORM_POST_TEST_B => [
                'title' => 'Mock Board Post-Test (Form B)',
                'subtitle' => 'Final timed board simulation used to measure readiness gains.',
            ],
        ];

        $inReviewCount = $versions->where('status', \App\Models\ResearchFormVersion::STATUS_IN_REVIEW)->count();
    @endphp

    <div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- 1. Awaiting Your Approval (Priority Queue) --}}
        <x-ui.card class="space-y-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-display text-lg font-extrabold text-ink">Awaiting Approval or Publication</h2>
                    @if ($inReviewCount > 0)
                        <x-ui.badge variant="warning">{{ $inReviewCount }} needs your sign-off</x-ui.badge>
                    @else
                        <x-ui.badge variant="success">All caught up</x-ui.badge>
                    @endif
                </div>
                <p class="mt-1 text-xs text-ink-muted sm:text-sm">
                    Review the complete question set, answer key, rationale, sources, and rights before approving a version.
                </p>
            </div>

            @if ($versions->isNotEmpty())
                <div class="space-y-3">
                    @foreach ($versions as $version)
                        @php
                            $requiredTotal = \App\Services\ResearchFormBlueprint::total($version->research_form);
                            $needsSignOff = $version->status === \App\Models\ResearchFormVersion::STATUS_IN_REVIEW;
                            $formTitle = $formMeta[$version->research_form]['title'] ?? str($version->research_form)->replace('_', ' ')->title();
                        @endphp
                        <div class="flex flex-col gap-4 rounded-2xl border p-4 sm:flex-row sm:items-center sm:justify-between {{ $needsSignOff
                            ? 'border-warning-strong/40 bg-warning-tint/30'
                            : 'border-success-strong/35 bg-success-tint/25' }}">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-display text-base font-extrabold text-ink">{{ $version->version_code }}</p>
                                    <x-ui.badge :variant="$needsSignOff ? 'warning' : 'success'">
                                        {{ $needsSignOff ? 'Needs Dean approval' : 'Approved · Ready for Admin publish' }}
                                    </x-ui.badge>
                                </div>
                                <p class="text-xs text-ink-muted sm:text-sm">
                                    {{ $formTitle }} ·
                                    <strong class="tabular-nums text-ink">{{ $version->questions_count }}/{{ $requiredTotal }}</strong> questions
                                </p>
                            </div>

                            <x-ui.button
                                :variant="$needsSignOff ? 'primary' : 'secondary'"
                                :href="route('dean.research-forms.show', $version)"
                                class="shrink-0"
                            >
                                {{ $needsSignOff ? 'Review & Approve' : 'Inspect Version' }}
                            </x-ui.button>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-2xl border border-line bg-surface-2/50 p-4">
                    <p class="text-sm font-bold text-ink">No forms waiting for your signature right now.</p>
                    <p class="mt-0.5 text-xs text-ink-muted">Submitted drafts from the Form Editor will appear here for whole-form approval.</p>
                </div>
            @endif
        </x-ui.card>

        {{-- 2. Currently Live Exam Forms --}}
        <section aria-label="Currently live exam forms" class="grid gap-5 md:grid-cols-2">
            @foreach ($formMeta as $formKey => $meta)
                @php
                    $live = $liveForms[$formKey] ?? null;
                    $draft = $draftForms[$formKey] ?? null;
                    $requiredTotal = \App\Services\ResearchFormBlueprint::total($formKey);
                @endphp
                <x-ui.card class="flex flex-col justify-between space-y-5">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="font-display text-base font-extrabold text-ink">{{ $meta['title'] }}</h2>
                            <x-ui.badge :variant="$live ? 'success' : 'neutral'">
                                {{ $live ? 'Live for students' : 'Not published' }}
                            </x-ui.badge>
                        </div>

                        <p class="text-xs leading-relaxed text-ink-muted">{{ $meta['subtitle'] }}</p>

                        @if ($live)
                            <dl class="grid grid-cols-2 gap-2.5 rounded-xl bg-surface-2/60 p-3.5 text-xs">
                                <div>
                                    <dt class="font-semibold text-ink-muted">Active version</dt>
                                    <dd class="mt-0.5 font-extrabold text-ink">{{ $live->version_code }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-ink-muted">Questions</dt>
                                    <dd class="mt-0.5 font-extrabold tabular-nums text-ink">{{ $live->questions_count }}/{{ $requiredTotal }}</dd>
                                </div>
                                @if ($live->dean_approved_at)
                                    <div class="col-span-2 border-t border-line pt-2 text-[11px] text-ink-muted">
                                        Approved {{ $live->dean_approved_at->copy()->timezone('Asia/Manila')->format('M j, Y') }}
                                    </div>
                                @endif
                            </dl>
                        @else
                            <p class="rounded-xl bg-surface-2/60 p-3.5 text-xs text-ink-muted">
                                No published version is active yet.
                            </p>
                        @endif

                        @if ($draft)
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-info-strong/30 bg-info-tint/30 px-3.5 py-2.5 text-xs">
                                <span class="font-semibold text-info-ink">
                                    Draft in progress: <strong>{{ $draft->version_code }}</strong> ({{ $draft->questions_count }}/{{ $requiredTotal }})
                                </span>
                                <a href="{{ route('research-editor.index') }}" class="shrink-0 font-bold text-info-ink underline">Edit →</a>
                            </div>
                        @endif
                    </div>

                    @if ($live)
                        <div class="border-t border-line pt-4">
                            <x-ui.button variant="secondary" :href="route('dean.research-forms.show', $live)">
                                Inspect Live Form
                            </x-ui.button>
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </section>

        {{-- 3. Plain-English 4-Step Workflow Strip --}}
        <x-ui.card class="bg-surface-2/40">
            <h2 class="font-display text-sm font-extrabold text-ink">How Research Form Approval Works</h2>
            <ol class="mt-3 grid gap-3 text-xs sm:grid-cols-2 lg:grid-cols-4">
                <li class="rounded-xl border border-line bg-surface p-3">
                    <span class="font-extrabold text-primary-ink">1. Prepare Draft</span>
                    <p class="mt-1 text-ink-muted">Edit questions and sources in the Form Editor.</p>
                </li>
                <li class="rounded-xl border border-line bg-surface p-3">
                    <span class="font-extrabold text-primary-ink">2. Submit for Review</span>
                    <p class="mt-1 text-ink-muted">Complete forms (60 or 100 items) enter this queue.</p>
                </li>
                <li class="rounded-xl border border-line bg-surface p-3">
                    <span class="font-extrabold text-primary-ink">3. Dean Approves</span>
                    <p class="mt-1 text-ink-muted">You verify and lock the whole form—or return it for edits.</p>
                </li>
                <li class="rounded-xl border border-line bg-surface p-3">
                    <span class="font-extrabold text-primary-ink">4. Admin Publishes</span>
                    <p class="mt-1 text-ink-muted">An administrator activates the approved form for students.</p>
                </li>
            </ol>
        </x-ui.card>
    </div>
</x-app-layout>
