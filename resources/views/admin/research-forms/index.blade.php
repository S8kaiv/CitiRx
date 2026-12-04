<x-app-layout surface="admin">
    <x-slot name="header">
        <x-admin.page-header title="Research Form Readiness">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('admin.research-form-imports.index')">
                    Import research CSV
                </x-ui.button>

                <x-ui.button :href="route('research-editor.index')">
                    Edit forms
                </x-ui.button>
            </x-slot:actions>
        </x-admin.page-header>
    </x-slot>

    <div class="admin-surface py-6 sm:pb-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-admin.flash />

            @if ($errors->any())
                <x-ui.alert variant="danger">
                    <p class="font-bold">The version action could not be completed:</p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-5 text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            @if ($developmentOverrideConfigured)
                <x-ui.alert variant="warning">
                    <p class="font-display font-extrabold">Development override is enabled</p>
                    <p class="mt-1 text-sm">
                        <code class="rounded bg-surface px-1.5 py-0.5 text-xs">CITIRX_ALLOW_UNVALIDATED_RESEARCH_FORMS</code>
                        is enabled. Turn this off before staging, deployment, or official pilot collection.
                    </p>
                </x-ui.alert>
            @endif

            {{-- Plain-English 4-step workflow guide --}}
            <section aria-label="How research form approval works"
                class="rounded-2xl border border-line bg-surface p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-display text-sm font-extrabold text-ink">
                        How official forms go live
                    </h2>
                    <span class="text-xs text-ink-muted">
                        Official pilot controls must also be opened before students can take Form A or Form B.
                    </span>
                </div>

                <ol class="mt-3 grid gap-2.5 text-xs sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['step' => '1', 'title' => 'Prepare draft', 'body' => 'Author or import all required items into a draft version.'],
                        ['step' => '2', 'title' => 'Submit for review', 'body' => 'Send the complete draft to the Dean for validation.'],
                        ['step' => '3', 'title' => 'Dean approval', 'body' => 'The Dean reviews and validates the exact version.'],
                        ['step' => '4', 'title' => 'Publish official', 'body' => 'Publish with a reason and password to lock the live form.'],
                    ] as $item)
                        <li class="flex items-start gap-2.5 rounded-xl bg-surface-2 px-3 py-2.5">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-primary-tint font-display text-[11px] font-extrabold text-primary-ink">
                                {{ $item['step'] }}
                            </span>
                            <div class="min-w-0">
                                <p class="font-bold text-ink">{{ $item['title'] }}</p>
                                <p class="mt-0.5 leading-relaxed text-ink-muted">{{ $item['body'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Form A & Form B readiness cards --}}
            <div class="grid gap-5 xl:grid-cols-2">
                @foreach ($reports as $report)
                    @php
                        $statusVariant = match ($report['status']['key']) {
                            'ready_for_pilot' => 'success',
                            'needs_review' => 'danger',
                            'development' => 'warning',
                            'structurally_valid', 'validated' => 'info',
                            default => 'neutral',
                        };

                        $checks = [
                            'Positions 1–'.$report['required_questions'] => $report['positions_complete'],
                            'Six domains × '.($report['required_questions'] === 60 ? '10' : 'blueprint') => $report['domains_matching'] === 6,
                            'Competency blueprint' => $report['competencies_matching'] === count($report['competency_rows']),
                            'Choice structures' => $report['invalid_choice_structures'] === 0,
                            'Stems and choices' => $report['missing_stems_or_choices'] === 0,
                            'Rationales' => $report['missing_rationales'] === 0,
                            'Cognitive levels' => $report['invalid_cognitive_levels'] === 0,
                            'Duplicate stems' => $report['duplicate_stem_groups'] === 0,
                            'Validation metadata' => $report['partial_validation'] === 0,
                        ];
                    @endphp

                    <article class="flex flex-col overflow-hidden rounded-2xl border border-line bg-surface">
                        <div class="space-y-4 border-b border-line p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-mono text-xs text-ink-muted">
                                        {{ $report['form'] }}
                                    </p>

                                    <h2 class="mt-0.5 font-display text-xl font-extrabold text-ink">
                                        {{ $report['label'] }}
                                    </h2>

                                    <p class="mt-1 text-sm text-ink-muted">
                                        Active version:
                                        <strong class="font-mono text-ink">{{ $report['expected_version'] }}</strong>
                                    </p>

                                    @if (filled($report['version_binding']))
                                        <p class="mt-1 text-xs font-semibold text-warning-ink">
                                            {{ $report['version_binding'] }}
                                        </p>
                                    @endif
                                </div>

                                <x-ui.badge :variant="$statusVariant" class="shrink-0">
                                    {{ $report['status']['label'] }}
                                </x-ui.badge>
                            </div>

                            <dl class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                <div class="rounded-xl bg-surface-2 p-3">
                                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Active</dt>
                                    <dd class="mt-1 font-display text-lg font-extrabold tabular-nums text-ink">
                                        {{ $report['active_questions'] }}/{{ $report['required_questions'] }}
                                    </dd>
                                </div>

                                <div class="rounded-xl bg-surface-2 p-3">
                                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Validated</dt>
                                    <dd class="mt-1 font-display text-lg font-extrabold tabular-nums text-ink">
                                        {{ $report['fully_validated'] }}/{{ $report['required_questions'] }}
                                    </dd>
                                </div>

                                <div class="rounded-xl bg-surface-2 p-3">
                                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Placeholders</dt>
                                    <dd class="mt-1 font-display text-lg font-extrabold tabular-nums {{ $report['placeholders'] > 0 ? 'text-warning-ink' : 'text-success-ink' }}">
                                        {{ $report['placeholders'] }}
                                    </dd>
                                </div>

                                <div class="rounded-xl bg-surface-2 p-3">
                                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Served</dt>
                                    <dd class="mt-1 font-display text-lg font-extrabold tabular-nums text-ink">
                                        {{ $report['served_questions'] }}
                                    </dd>
                                </div>
                            </dl>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                @if ($report['errors'] !== [])
                                    <p class="text-xs font-bold text-danger-ink">
                                        {{ count($report['errors']) }} {{ str('issue')->plural(count($report['errors'])) }} blocking pilot readiness
                                    </p>
                                @else
                                    <p class="text-xs font-bold text-success-ink">
                                        All content and validation checks passed
                                    </p>
                                @endif

                                <x-ui.button variant="ghost"
                                    class="min-h-10 px-3 text-xs"
                                    :href="route('admin.questions.index', ['form' => $report['form']]).'#question-results'">
                                    Browse questions
                                </x-ui.button>
                            </div>
                        </div>

                        <div class="p-4">
                            <x-admin.disclosure
                                :title="count($report['errors']) > 0
                                    ? 'Readiness checks & '.count($report['errors']).' '.str('issue')->plural(count($report['errors']))
                                    : 'Readiness checks & blueprint details'"
                                :open="count($report['errors']) > 0"
                            >
                                <div class="space-y-5 p-4">
                                    <section>
                                        <h3 class="font-display text-sm font-extrabold text-ink">
                                            Audit findings
                                        </h3>

                                        @if ($report['errors'] === [])
                                            <div class="mt-2.5 rounded-xl border border-success-strong/30 bg-success-tint px-3.5 py-3 text-sm font-semibold text-success-ink">
                                                No content or validation errors were found.
                                            </div>
                                        @else
                                            <ul class="mt-2.5 space-y-2">
                                                @foreach ($report['errors'] as $error)
                                                    <li class="rounded-xl border border-danger-strong/25 bg-danger-tint px-3.5 py-2.5 text-sm text-danger-ink">
                                                        {{ $error }}
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </section>

                                    <section>
                                        <h3 class="font-display text-sm font-extrabold text-ink">
                                            Integrity checks
                                        </h3>

                                        <dl class="mt-2.5 grid gap-2 text-sm sm:grid-cols-2">
                                            @foreach ($checks as $label => $passes)
                                                <div class="flex items-center justify-between gap-3 rounded-xl bg-surface-2 px-3 py-2">
                                                    <dt class="text-ink-muted">{{ $label }}</dt>
                                                    <dd class="font-bold {{ $passes ? 'text-success-ink' : 'text-danger-ink' }}">
                                                        {{ $passes ? 'Pass' : 'Fail' }}
                                                    </dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    </section>

                                    <section>
                                        <h3 class="font-display text-sm font-extrabold text-ink">
                                            First-served status
                                        </h3>

                                        <p class="mt-1.5 text-sm text-ink-muted">
                                            @if ($report['first_served_at'])
                                                First served:
                                                <strong class="text-ink">
                                                    {{ \Illuminate\Support\Carbon::parse($report['first_served_at'])->timezone(config('app.timezone'))->format('M j, Y g:i A') }}
                                                </strong>
                                            @else
                                                This form has not been served to students yet.
                                            @endif
                                        </p>

                                        <p class="mt-1 text-xs tabular-nums text-ink-muted">
                                            Locked questions: {{ $report['locked_questions'] }}
                                        </p>
                                    </section>

                                    <section>
                                        <h3 class="font-display text-sm font-extrabold text-ink">
                                            Subject allocation
                                        </h3>

                                        <div class="mt-2.5 overflow-x-auto">
                                            <div class="rx-admin-table-scroll" role="region" aria-label="Subject allocation table" tabindex="0">
                                                <table class="min-w-full text-left text-sm">
                                                    <thead>
                                                        <tr>
                                                            <th class="px-3 py-2">Subject</th>
                                                            <th class="px-3 py-2 text-right">Expected</th>
                                                            <th class="px-3 py-2 text-right">Actual</th>
                                                            <th class="px-3 py-2 text-right">Status</th>
                                                        </tr>
                                                    </thead>

                                                    <tbody class="divide-y divide-line">
                                                        @foreach ($report['domain_rows'] as $domain)
                                                            <tr>
                                                                <td class="px-3 py-2 font-semibold text-ink">
                                                                    {{ $domain['domain_number'] }}. {{ $domain['domain_name'] }}
                                                                </td>
                                                                <td class="px-3 py-2 text-right tabular-nums text-ink-muted">
                                                                    {{ $domain['expected'] }}
                                                                </td>
                                                                <td class="px-3 py-2 text-right tabular-nums text-ink">
                                                                    {{ $domain['actual'] }}
                                                                </td>
                                                                <td class="px-3 py-2 text-right font-bold {{ $domain['matches'] ? 'text-success-ink' : 'text-danger-ink' }}">
                                                                    {{ $domain['matches'] ? 'Match' : 'Mismatch' }}
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </section>

                                    <section>
                                        <h3 class="font-display text-sm font-extrabold text-ink">
                                            Competency blueprint
                                        </h3>

                                        <div class="mt-2.5 overflow-x-auto">
                                            <div class="rx-admin-table-scroll" role="region" aria-label="Competency blueprint table" tabindex="0">
                                                <table class="min-w-full text-left text-sm">
                                                    <thead>
                                                        <tr>
                                                            <th class="px-3 py-2">Domain</th>
                                                            <th class="px-3 py-2">Code</th>
                                                            <th class="px-3 py-2 text-right">Expected</th>
                                                            <th class="px-3 py-2 text-right">Actual</th>
                                                            <th class="px-3 py-2 text-right">Status</th>
                                                        </tr>
                                                    </thead>

                                                    <tbody class="divide-y divide-line">
                                                        @foreach ($report['competency_rows'] as $competency)
                                                            <tr>
                                                                <td class="px-3 py-2 tabular-nums text-ink-muted">
                                                                    {{ $competency['domain_number'] }}
                                                                </td>
                                                                <td class="px-3 py-2 font-mono font-bold text-ink">
                                                                    {{ $competency['competency_code'] }}
                                                                </td>
                                                                <td class="px-3 py-2 text-right tabular-nums text-ink-muted">
                                                                    {{ $competency['expected'] }}
                                                                </td>
                                                                <td class="px-3 py-2 text-right tabular-nums text-ink">
                                                                    {{ $competency['actual'] }}
                                                                </td>
                                                                <td class="px-3 py-2 text-right font-bold {{ $competency['matches'] ? 'text-success-ink' : 'text-danger-ink' }}">
                                                                    {{ $competency['matches'] ? 'Match' : 'Mismatch' }}
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </section>
                                </div>
                            </x-admin.disclosure>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Form versions & lifecycle actions --}}
            <x-admin.panel id="research-form-versions-heading" title="Research Form Versions"
                description="Copy an existing version to create a new editable draft. Publishing requires Dean approval, a documented reason, and your current password.">
                <div class="space-y-6">
                    @foreach ($versions as $form => $formVersions)
                        @php
                            $requiredCount = \App\Services\ResearchFormBlueprint::total($form);
                            $formHeading = $reports[$form]['label'] ?? $form;
                        @endphp

                        <section class="overflow-hidden rounded-2xl border border-line bg-surface">
                            <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-line bg-surface-2 px-4 py-3">
                                <h3 class="font-display text-sm font-extrabold text-ink">
                                    {{ $formHeading }}
                                </h3>
                                <span class="font-mono text-xs text-ink-muted">{{ $form }}</span>
                            </div>

                            <ul class="divide-y divide-line">
                                @forelse ($formVersions as $version)
                                    @php
                                        $versionBadge = match ($version->status) {
                                            'published' => 'success',
                                            'validated' => 'info',
                                            'in_review' => 'warning',
                                            default => 'neutral',
                                        };

                                        $nextStepHint = match ($version->status) {
                                            'draft' => 'Editable draft — edit questions or submit for Dean review',
                                            'in_review' => 'Waiting for complete Dean approval in the Dean workspace',
                                            'validated' => 'Dean approved — ready to publish as the official version',
                                            'published' => $version->is_active ? 'Live official version' : 'Historical published version',
                                            default => null,
                                        };
                                    @endphp

                                    <li class="p-4 sm:p-5">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="min-w-0 space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-mono text-sm font-extrabold text-ink">
                                                        {{ $version->version_code }}
                                                    </span>

                                                    <x-ui.badge :variant="$versionBadge">
                                                        {{ str($version->status)->replace('_', ' ')->title() }}
                                                    </x-ui.badge>

                                                    @if ($version->is_active)
                                                        <x-ui.badge variant="success">Active</x-ui.badge>
                                                    @endif
                                                </div>

                                                <p class="text-xs tabular-nums text-ink-muted">
                                                    {{ $version->questions_count }}/{{ $requiredCount }} questions
                                                    &middot; Lock v{{ $version->lock_version }}
                                                    @if ($nextStepHint)
                                                        &middot; {{ $nextStepHint }}
                                                    @endif
                                                </p>
                                            </div>

                                            @if ($version->status === 'draft')
                                                <x-ui.button variant="secondary"
                                                    class="min-h-10 px-3 text-xs"
                                                    :href="route('research-editor.edit', $version)">
                                                    Edit questions
                                                </x-ui.button>
                                            @endif
                                        </div>

                                        <details class="mt-3 rounded-xl border border-line bg-surface-2/40">
                                            <summary class="flex min-h-11 cursor-pointer items-center justify-between px-3.5 py-2 text-sm font-bold text-primary-ink transition-colors duration-150 hover:bg-surface-2">
                                                <span>Manage version actions</span>
                                                <span class="text-xs font-semibold text-ink-muted">
                                                    @if ($version->status === 'validated')
                                                        Publish or copy
                                                    @elseif ($version->status === 'draft')
                                                        Submit for review or copy
                                                    @else
                                                        Copy to new draft
                                                    @endif
                                                </span>
                                            </summary>

                                            <div class="grid gap-4 border-t border-line p-4 lg:grid-cols-2">
                                                {{-- Submit a draft for review --}}
                                                @if ($version->status === 'draft')
                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.research-forms.versions.submit-review', $version) }}"
                                                        class="research-workflow-form space-y-3 rounded-xl border border-info-strong/30 bg-info-tint/50 p-4"
                                                    >
                                                        @csrf
                                                        @method('PATCH')

                                                        <input type="hidden" name="expected_lock_version" value="{{ $version->lock_version }}">

                                                        <div>
                                                            <h4 class="font-display text-sm font-extrabold text-ink">
                                                                Submit for Dean review
                                                            </h4>
                                                            <p class="mt-0.5 text-xs text-ink-muted">
                                                                Locks this draft for formal validation by the Dean.
                                                            </p>
                                                        </div>

                                                        <x-ui.field
                                                            :id="'review-reason-'.$version->getKey()"
                                                            name="reason"
                                                            type="textarea"
                                                            label="Why this version is ready for review"
                                                            :rows="2"
                                                            minlength="10"
                                                            maxlength="500"
                                                            required
                                                        />

                                                        <button
                                                            type="submit"
                                                            class="research-workflow-button inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-4 text-xs font-bold text-white transition-[background-color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none"
                                                        >
                                                            Submit for Review
                                                        </button>
                                                    </form>
                                                @endif

                                                {{-- Waiting for Dean approval --}}
                                                @if ($version->status === 'in_review')
                                                    <div class="flex items-center rounded-xl border border-warning-strong/30 bg-warning-tint p-4 text-sm font-medium text-warning-ink">
                                                        Awaiting complete Dean approval in the Dean workspace.
                                                    </div>
                                                @endif

                                                {{-- Publish a validated version --}}
                                                @if ($version->status === 'validated')
                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.research-forms.versions.publish', $version) }}"
                                                        data-confirm="Publish this exact Dean-approved version? It will become the active official form and its content will be immutable."
                                                        class="research-workflow-form space-y-3 rounded-xl border border-warning-strong/40 bg-warning-tint/60 p-4"
                                                    >
                                                        @csrf
                                                        @method('PATCH')

                                                        <input type="hidden" name="expected_lock_version" value="{{ $version->lock_version }}">

                                                        <div>
                                                            <h4 class="font-display text-sm font-extrabold text-warning-ink">
                                                                Publish official version
                                                            </h4>
                                                            <p class="mt-0.5 text-xs text-warning-ink/90">
                                                                Makes this Dean-approved version active and permanently locks its content.
                                                            </p>
                                                        </div>

                                                        <x-ui.field
                                                            :id="'publish-reason-'.$version->getKey()"
                                                            name="reason"
                                                            type="textarea"
                                                            label="Reason for publishing this official version"
                                                            :rows="2"
                                                            minlength="10"
                                                            maxlength="500"
                                                            required
                                                        />

                                                        <x-ui.field
                                                            :id="'publish-password-'.$version->getKey()"
                                                            name="password"
                                                            type="password"
                                                            label="Current administrator password"
                                                            autocomplete="current-password"
                                                            required
                                                        />

                                                        <button
                                                            type="submit"
                                                            class="research-workflow-button inline-flex min-h-11 items-center justify-center rounded-xl bg-warning-strong px-4 text-xs font-bold text-white transition-[background-color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none"
                                                        >
                                                            Publish Version
                                                        </button>
                                                    </form>
                                                @endif

                                                {{-- Copy an existing version --}}
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.research-forms.versions.copy', $version) }}"
                                                    class="research-workflow-form space-y-3 rounded-xl border border-line bg-surface p-4"
                                                >
                                                    @csrf

                                                    <input type="hidden" name="expected_lock_version" value="{{ $version->lock_version }}">

                                                    <div>
                                                        <h4 class="font-display text-sm font-extrabold text-ink">
                                                            Copy to new draft
                                                        </h4>
                                                        <p class="mt-0.5 text-xs text-ink-muted">
                                                            Creates an editable copy without changing this version.
                                                        </p>
                                                    </div>

                                                    <x-ui.field
                                                        :id="'copy-version-'.$version->getKey()"
                                                        name="version_code"
                                                        label="New version code"
                                                        :placeholder="$form.'_v'.($version->version_number + 1)"
                                                        required
                                                    />

                                                    <x-ui.field
                                                        :id="'copy-reason-'.$version->getKey()"
                                                        name="reason"
                                                        type="textarea"
                                                        label="Reason for creating a new version"
                                                        :rows="2"
                                                        minlength="10"
                                                        maxlength="500"
                                                        required
                                                    />

                                                    <button
                                                        type="submit"
                                                        class="research-workflow-button inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-4 text-xs font-bold text-white transition-[background-color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none"
                                                    >
                                                        Copy to Draft
                                                    </button>
                                                </form>
                                            </div>
                                        </details>
                                    </li>
                                @empty
                                    <li class="p-5 text-sm text-ink-muted">
                                        No versions registered for this form yet.
                                    </li>
                                @endforelse
                            </ul>
                        </section>
                    @endforeach
                </div>
            </x-admin.panel>
        </div>
    </div>
</x-app-layout>
