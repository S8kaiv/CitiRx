<x-app-layout>
    @php
        $readinessScore = $breakdown['total'] ?? ($student->predicted_readiness_pct !== null ? (float) $student->predicted_readiness_pct : null);
        $bandKey = $breakdown['band'] ?? match (true) {
            $readinessScore === null => 'no_data',
            $readinessScore >= 75 => 'board_ready',
            $readinessScore >= 50 => 'approaching',
            $readinessScore >= 25 => 'developing',
            default => 'at_risk',
        };

        [$bandLabel, $bandVariant] = match ($bandKey) {
            'board_ready' => ['Board Ready', 'success'],
            'approaching' => ['Approaching', 'info'],
            'developing' => ['Developing', 'warning'],
            'at_risk' => ['At Risk', 'danger'],
            default => ['Diagnostic Pending', 'neutral'],
        };

        $diagPct = $diagnosticSession && $diagnosticSession->total_items > 0
            ? round(($diagnosticSession->correct_items / $diagnosticSession->total_items) * 100, 1)
            : null;
        $mockPct = $mockBoardSession && $mockBoardSession->total_items > 0
            ? round(($mockBoardSession->correct_items / $mockBoardSession->total_items) * 100, 1)
            : null;

        $openInterventionsCount = $interventions->where('is_completed', false)->count();
    @endphp

    <x-slot name="header">
        <x-faculty.page-header :title="$student->fullName()">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('faculty.cohorts.index')">
                    My Cohort
                </x-ui.button>
                <x-ui.button variant="secondary" :href="route('faculty.dashboard')">
                    Faculty Dashboard
                </x-ui.button>
            </x-slot:actions>
        </x-faculty.page-header>
    </x-slot>

    <div
        x-data="{
            selectedDomain: @js((string) old('domain_id', '')),
            selectedCompetency: @js((string) old('competency_id', '')),
            selectedType: @js((string) old('intervention_type', 'study_plan')),
            focusTopic(domainId, competencyId = '') {
                this.selectedDomain = String(domainId);
                this.$nextTick(() => {
                    this.selectedCompetency = competencyId ? String(competencyId) : '';
                    const el = document.getElementById('assign-support');
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            },
        }"
        class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8"
    >
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if (session('error'))
            <x-ui.alert variant="danger">{{ session('error') }}</x-ui.alert>
        @endif

        {{-- 1. Student Identity + Readiness & Assessment Summary Strip --}}
        <x-ui.card class="space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-display text-xl font-extrabold text-ink">{{ $student->fullName() }}</h2>
                        <x-ui.badge :variant="$bandVariant">{{ $bandLabel }}</x-ui.badge>
                    </div>
                    <p class="text-xs text-ink-muted sm:text-sm">
                        Student ID: <strong class="font-mono text-ink">{{ $student->student_id ?? 'Not assigned' }}</strong>
                        @if ($student->cohort)
                            &middot; {{ $student->cohort->cohort_name }} (AY {{ $student->cohort->academic_year }})
                        @endif
                    </p>
                </div>

                <div class="text-left sm:text-right">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Estimated Readiness</p>
                    <p class="mt-0.5 font-display text-3xl font-extrabold tabular-nums text-ink">
                        {{ $readinessScore !== null ? number_format($readinessScore, 1).'%' : '—' }}
                    </p>
                </div>
            </div>

            <dl class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-line bg-surface-2/50 p-4">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Diagnostic (Form A)</dt>
                    @if ($diagnosticSession)
                        <dd class="mt-1 font-display text-xl font-extrabold tabular-nums text-ink">
                            {{ $diagnosticSession->correct_items }}/{{ $diagnosticSession->total_items }}
                            <span class="text-sm font-semibold text-ink-muted">({{ number_format($diagPct, 1) }}%)</span>
                        </dd>
                        <p class="mt-1 text-xs text-ink-muted">
                            Completed {{ $diagnosticSession->completed_at->copy()->timezone('Asia/Manila')->format('M j, Y') }}
                        </p>
                    @else
                        <dd class="mt-1 font-display text-lg font-extrabold text-warning-ink">Not completed</dd>
                        <p class="mt-1 text-xs text-ink-muted">Baseline mastery starts after Form A.</p>
                    @endif
                </div>

                <div class="rounded-xl border border-line bg-surface-2/50 p-4">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Adaptive Practice</dt>
                    <dd class="mt-1 font-display text-xl font-extrabold tabular-nums text-ink">
                        {{ number_format($practiceSummary['sessions_count']) }}
                        <span class="text-sm font-semibold text-ink-muted">{{ \Illuminate\Support\Str::plural('session', $practiceSummary['sessions_count']) }}</span>
                    </dd>
                    <p class="mt-1 text-xs text-ink-muted">
                        @if ($practiceSummary['accuracy_pct'] !== null)
                            Avg accuracy: <strong class="tabular-nums text-ink">{{ number_format($practiceSummary['accuracy_pct'], 1) }}%</strong>
                            ({{ number_format($practiceSummary['total_items']) }} items)
                        @else
                            No completed practice sessions yet
                        @endif
                    </p>
                </div>

                <div class="rounded-xl border border-line bg-surface-2/50 p-4">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Mock Board (Form B)</dt>
                    @if ($mockBoardSession)
                        <dd class="mt-1 font-display text-xl font-extrabold tabular-nums text-ink">
                            {{ $mockBoardSession->correct_items }}/{{ $mockBoardSession->total_items }}
                            <span class="text-sm font-semibold text-ink-muted">({{ number_format($mockPct, 1) }}%)</span>
                        </dd>
                        <p class="mt-1 text-xs text-ink-muted">
                            Completed {{ $mockBoardSession->completed_at->copy()->timezone('Asia/Manila')->format('M j, Y') }}
                        </p>
                    @else
                        <dd class="mt-1 font-display text-lg font-extrabold text-ink-muted">Not taken yet</dd>
                        <p class="mt-1 text-xs text-ink-muted">Unlocks during the cohort post-test window.</p>
                    @endif
                </div>
            </dl>
        </x-ui.card>

        {{-- 2. Main 2-Column Workspace: 6 Subjects & 20 Sub-Topics (Left) | Send Support & History (Right) --}}
        <div class="grid items-start gap-6 lg:grid-cols-12">
            {{-- Left: Subject & Sub-Topic Mastery --}}
            <div class="space-y-6 lg:col-span-7">
                <x-ui.card class="space-y-4">
                    <div>
                        <h2 class="font-display text-lg font-extrabold text-ink">Subject &amp; Sub-Topic Mastery</h2>
                        <p class="mt-1 text-xs text-ink-muted">
                            Subjects below 50% open automatically. Click <strong>Focus</strong> on any subject or sub-topic to pre-fill Send Support.
                        </p>
                    </div>

                    @if (! $breakdown || empty($breakdown['domains']))
                        <div class="rounded-xl border border-line bg-surface-2/50 p-6 text-center">
                            <p class="font-display text-sm font-extrabold text-ink">No mastery breakdown yet</p>
                            <p class="mt-1 text-xs text-ink-muted">
                                Sub-topic mastery will appear once {{ $student->first_name }} finishes the Diagnostic (Form A) assessment.
                            </p>
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach ($breakdown['domains'] as $domain)
                                @php
                                    $dpct = round(((float) ($domain['mastery'] ?? 0)) * 100, 1);
                                    $barClass = $dpct >= 75 ? 'bg-success-strong' : ($dpct >= 50 ? 'bg-info-strong' : 'bg-danger-strong');
                                @endphp

                                <div x-data="{ open: {{ $dpct < 50 ? 'true' : 'false' }} }" class="rounded-2xl border border-line bg-surface-2/40 p-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <button
                                            type="button"
                                            @click="open = !open"
                                            :aria-expanded="open"
                                            class="flex min-w-0 flex-1 items-center justify-between gap-3 text-left"
                                        >
                                            <span class="truncate font-display text-sm font-extrabold text-ink">
                                                {{ $domain['domain_number'] }}. {{ $domain['domain_name'] }}
                                            </span>
                                            <span class="flex shrink-0 items-center gap-1.5 font-display text-sm font-extrabold tabular-nums {{ $dpct < 50 ? 'text-danger-ink' : 'text-ink' }}">
                                                <span>{{ number_format($dpct, 1) }}%</span>
                                                <span aria-hidden="true" class="text-xs text-ink-muted transition-transform duration-150" :class="open ? 'rotate-180' : ''">▾</span>
                                            </span>
                                        </button>

                                        <button
                                            type="button"
                                            @click="focusTopic({{ (int) $domain['domain_id'] }})"
                                            class="inline-flex min-h-[36px] shrink-0 items-center rounded-xl border border-line bg-surface px-3 text-xs font-bold text-primary-ink transition-colors duration-150 ease-out hover:border-primary-ink/50 hover:bg-primary-tint active:scale-[0.97] motion-reduce:transition-none"
                                        >
                                            Focus
                                        </button>
                                    </div>

                                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-2">
                                        <div class="h-full rounded-full {{ $barClass }}" style="width: {{ min(100, max(0, $dpct)) }}%"></div>
                                    </div>

                                    @if (! empty($domain['competencies']))
                                        <div x-show="open" x-cloak class="mt-3 space-y-2.5 border-t border-line pt-3">
                                            @foreach ($domain['competencies'] as $comp)
                                                @php
                                                    $cpct = round(((float) ($comp['mastery'] ?? 0)) * 100, 1);
                                                    $cbar = $cpct >= 75 ? 'bg-success-strong' : ($cpct >= 50 ? 'bg-info-strong' : 'bg-danger-strong');
                                                @endphp
                                                <div class="space-y-1">
                                                    <div class="flex items-center justify-between gap-2 text-xs">
                                                        <span class="min-w-0 truncate text-ink" title="{{ $comp['title'] }}">
                                                            <span class="font-mono text-[10px] font-bold text-primary-ink">{{ $comp['code'] }}</span>
                                                            {{ $comp['title'] }}
                                                        </span>
                                                        <div class="flex shrink-0 items-center gap-2">
                                                            <span class="font-mono text-[11px] font-bold tabular-nums {{ $cpct < 50 ? 'text-danger-ink' : 'text-ink' }}">
                                                                {{ number_format($cpct, 1) }}%
                                                            </span>
                                                            <button
                                                                type="button"
                                                                @click="focusTopic({{ (int) $domain['domain_id'] }}, @js($comp['competency_id']))"
                                                                class="text-[11px] font-bold text-primary-ink hover:underline"
                                                            >
                                                                Focus
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div class="h-1.5 overflow-hidden rounded-full bg-surface-2">
                                                        <div class="h-full rounded-full {{ $cbar }}" style="width: {{ min(100, max(0, $cpct)) }}%"></div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>

                {{-- Support / Intervention History for this Student --}}
                <x-ui.card class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-extrabold text-ink">Support History</h2>
                        <x-ui.badge :variant="$openInterventionsCount > 0 ? 'info' : 'neutral'">
                            {{ $openInterventionsCount }} open &middot; {{ $interventions->count() }} total
                        </x-ui.badge>
                    </div>

                    @if ($interventions->isEmpty())
                        <p class="rounded-xl bg-surface-2/60 px-4 py-5 text-center text-sm text-ink-muted">
                            No support plans have been sent to {{ $student->first_name }} yet.
                        </p>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($interventions as $intervention)
                                <li class="space-y-2 py-3.5 first:pt-0 last:pb-0">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0 space-y-0.5">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-sm font-bold text-ink">
                                                    {{ \App\Models\FacultyIntervention::TYPE_LABELS[$intervention->intervention_type] ?? ucfirst($intervention->intervention_type) }}
                                                </span>
                                                <x-ui.badge :variant="$intervention->is_completed ? 'success' : 'warning'">
                                                    {{ $intervention->is_completed ? 'Completed' : 'Open' }}
                                                </x-ui.badge>
                                            </div>
                                            <p class="text-xs text-ink-muted">
                                                {{ $intervention->domain?->domain_name ?? 'Subject' }}
                                                @if ($intervention->competency)
                                                    &middot; {{ $intervention->competency->competency_code }} {{ $intervention->competency->title }}
                                                @endif
                                            </p>
                                        </div>

                                        @if (! $intervention->is_completed && $intervention->faculty_id === auth()->id())
                                            <form method="POST" action="{{ route('faculty.interventions.complete', $intervention) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button type="submit" variant="secondary">
                                                    Mark completed
                                                </x-ui.button>
                                            </form>
                                        @endif
                                    </div>

                                    @if (filled($intervention->custom_message))
                                        <p class="rounded-xl bg-surface-2/60 px-3 py-2 text-xs leading-relaxed text-ink">
                                            {{ $intervention->custom_message }}
                                        </p>
                                    @endif

                                    <p class="text-[11px] text-ink-muted">
                                        Assigned by {{ $intervention->faculty?->fullName() ?? 'Faculty' }}
                                        on {{ $intervention->assigned_at?->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }}
                                        @if ($intervention->completed_at)
                                            &middot; Completed {{ $intervention->completed_at->copy()->timezone('Asia/Manila')->format('M j, Y') }}
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>

            {{-- Right (Sticky): Quick Send Support Card --}}
            <div class="lg:col-span-5 lg:sticky lg:top-6">
                <x-ui.card id="assign-support" class="space-y-4 scroll-mt-24">
                    <div>
                        <h2 class="font-display text-lg font-extrabold text-ink">Send Support</h2>
                        <p class="mt-1 text-xs text-ink-muted">
                            Assign targeted follow-up to <strong>{{ $student->fullName() }}</strong>.
                        </p>
                    </div>

                    @error('target_user_id')
                        <x-ui.alert variant="warning">{{ $message }}</x-ui.alert>
                    @enderror

                    <form method="POST" action="{{ route('faculty.interventions.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="target_user_id" value="{{ $student->user_id }}">
                        <input type="hidden" name="intervention_type" x-bind:value="selectedType">

                        <div class="space-y-1.5">
                            <span class="block text-sm font-bold text-ink">Kind of Support <span class="text-danger-ink">*</span></span>
                            <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Kind of support">
                                @foreach ($interventionTypes as $value => $label)
                                    <button
                                        type="button"
                                        role="radio"
                                        :aria-checked="(selectedType === @js($value)).toString()"
                                        @click="selectedType = @js($value)"
                                        :class="selectedType === @js($value)
                                            ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                            : 'border-line bg-surface text-ink-muted hover:text-ink'"
                                        class="inline-flex min-h-[40px] items-center rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                    >
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                            @error('intervention_type')
                                <p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="faculty-student-domain" class="mb-1 block text-sm font-bold text-ink">
                                PhLE Subject <span class="text-danger-ink">*</span>
                            </label>
                            <select
                                id="faculty-student-domain"
                                name="domain_id"
                                required
                                x-model="selectedDomain"
                                @change="selectedCompetency = ''"
                                class="ui-field-control"
                            >
                                <option value="">Select a subject</option>
                                @foreach ($formOptions as $domain)
                                    <option value="{{ $domain->domain_id }}">
                                        {{ $domain->domain_number }}. {{ $domain->domain_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('domain_id')
                                <p class="mt-1 text-xs font-semibold text-danger-ink">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="faculty-student-competency" class="mb-1 block text-sm font-bold text-ink">
                                Sub-Topic <span class="font-normal text-ink-muted">(optional)</span>
                            </label>
                            <select
                                id="faculty-student-competency"
                                name="competency_id"
                                x-model="selectedCompetency"
                                class="ui-field-control"
                            >
                                <option value="">Subject-wide support</option>
                                @foreach ($formOptions as $domain)
                                    <optgroup
                                        label="{{ $domain->domain_name }}"
                                        x-bind:disabled="selectedDomain !== @js((string) $domain->domain_id)"
                                    >
                                        @foreach ($domain->competencies as $competency)
                                            <option value="{{ $competency->competency_id }}">
                                                {{ $competency->competency_code }} {{ $competency->title }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('competency_id')
                                <p class="mt-1 text-xs font-semibold text-danger-ink">{{ $message }}</p>
                            @enderror
                        </div>

                        <x-ui.field
                            name="custom_message"
                            label="Message (optional)"
                            type="textarea"
                            :rows="4"
                            maxlength="1000"
                            placeholder="Share focused study advice or invite them to review this sub-topic..."
                        />

                        <x-ui.button type="submit" class="w-full justify-center">
                            Send Support to {{ $student->first_name }}
                        </x-ui.button>
                    </form>
                </x-ui.card>
            </div>
        </div>
    </div>
</x-app-layout>
