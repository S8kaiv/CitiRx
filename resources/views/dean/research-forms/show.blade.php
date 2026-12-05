<x-app-layout>
    @php
        $inReview = $version->status === \App\Models\ResearchFormVersion::STATUS_IN_REVIEW;
        $statusLabel = match ($version->status) {
            \App\Models\ResearchFormVersion::STATUS_IN_REVIEW => 'Awaiting Dean approval',
            \App\Models\ResearchFormVersion::STATUS_VALIDATED => 'Approved · Ready to publish',
            \App\Models\ResearchFormVersion::STATUS_PUBLISHED => 'Published & live',
            default => str($version->status)->replace('_', ' ')->title(),
        };

        $questionCards = $questions->map(function ($q) {
            $domainNum = (int) ($q->competency?->domain?->domain_number ?? 0);
            $domainName = (string) ($q->competency?->domain?->domain_name ?? 'Unknown domain');
            $compCode = (string) ($q->competency?->competency_code ?? '—');

            return [
                'id' => (string) $q->question_id,
                'pos' => (int) $q->form_position,
                'domainNum' => $domainNum,
                'domainName' => $domainName,
                'compCode' => $compCode,
                'cognitive' => $q->cognitive_level ? ucfirst($q->cognitive_level) : 'Unassigned',
                'text' => (string) $q->question_text,
                'rationale' => (string) ($q->hypercorrection_rationale ?? ''),
                'source' => (string) ($q->source_reference ?? ''),
                'rights' => (string) ($q->copyright_permission ?? ''),
                'missingMeta' => blank($q->source_reference) || blank($q->copyright_permission),
                'choices' => $q->choices->map(fn ($c) => [
                    'letter' => (string) $c->choice_letter,
                    'text' => (string) $c->choice_text,
                    'isCorrect' => (bool) $c->is_correct,
                    'note' => (string) ($c->distractor_fallacy_note ?? ''),
                ])->values()->all(),
                'search' => strtolower('#'.$q->form_position.' '.$compCode.' '.$domainName.' '.$q->question_text),
            ];
        })->values();
    @endphp

    <x-slot name="header">
        <x-ui.page-header :title="'Review '.$version->version_code">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('dean.research-forms.index')">
                    Back to Research Reviews
                </x-ui.button>
                @if ($inReview)
                    <x-ui.button href="#dean-decision-card">
                        Decision
                    </x-ui.button>
                @endif
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    <div
        x-data="{
            items: @js($questionCards),
            domainFilter: 0,
            search: '',
            page: 1,
            perPage: 10,
            openIds: {},
            showReturnForm: @js($errors->has('reason')),

            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.items.filter((item) => {
                    if (this.domainFilter > 0 && item.domainNum !== this.domainFilter) return false;
                    if (q && !item.search.includes(q)) return false;
                    return true;
                });
            },

            get totalPages() {
                return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
            },

            get safePage() {
                return Math.min(this.page, this.totalPages);
            },

            get pagedItems() {
                const start = (this.safePage - 1) * this.perPage;
                return this.filtered.slice(start, start + this.perPage);
            },

            get pageNumbers() {
                const total = this.totalPages;
                const current = this.safePage;
                const pages = [];
                for (let i = 1; i <= total; i++) {
                    if (i === 1 || i === total || Math.abs(i - current) <= 1) {
                        pages.push(i);
                    } else if (pages[pages.length - 1] !== '…') {
                        pages.push('…');
                    }
                }
                return pages;
            },

            get allOnPageOpen() {
                return this.pagedItems.length > 0 && this.pagedItems.every((i) => !!this.openIds[i.id]);
            },

            setDomain(num) {
                this.domainFilter = Number(num);
                this.page = 1;
            },

            goToPage(p) {
                if (typeof p !== 'number') return;
                this.page = Math.min(Math.max(1, p), this.totalPages);
                this.$nextTick(() => document.getElementById('review-questions-top')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            },

            toggleItem(id) {
                this.openIds[id] = !this.openIds[id];
            },

            togglePageOpen() {
                const target = !this.allOnPageOpen;
                this.pagedItems.forEach((item) => { this.openIds[item.id] = target; });
            },
        }"
        class="mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6 lg:px-8"
    >
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif
        @if (session('error'))
            <x-ui.alert variant="danger">{{ session('error') }}</x-ui.alert>
        @endif
        @if ($errors->any())
            <x-ui.alert variant="danger">{{ $errors->first() }}</x-ui.alert>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-12">
            {{-- LEFT COLUMN (8 cols): Paginated, Filterable Question Reviewer --}}
            <div id="review-questions-top" class="scroll-mt-24 space-y-4 lg:col-span-8">
                {{-- Filter & Search Controls --}}
                <x-ui.card class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-display text-lg font-extrabold text-ink">
                                Review Questions
                            </h2>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                Showing
                                <strong class="tabular-nums text-ink" x-text="filtered.length === 0 ? 0 : ((safePage - 1) * perPage + 1)"></strong>–<strong class="tabular-nums text-ink" x-text="Math.min(safePage * perPage, filtered.length)"></strong>
                                of <strong class="tabular-nums text-ink" x-text="filtered.length"></strong>
                                {{ \Illuminate\Support\Str::plural('question', $questions->count()) }}.
                            </p>
                        </div>

                        <button
                            type="button"
                            x-on:click="togglePageOpen()"
                            class="inline-flex min-h-[44px] items-center rounded-xl border border-line-strong bg-surface px-3.5 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/50 hover:bg-primary-tint hover:text-primary-ink active:scale-[0.97] motion-reduce:transition-none"
                            x-text="allOnPageOpen ? 'Collapse page' : 'Expand all on page'"
                        >
                            Expand all on page
                        </button>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter by domain">
                            <button
                                type="button"
                                x-on:click="setDomain(0)"
                                :class="domainFilter === 0
                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                    : 'border-line bg-surface text-ink-muted hover:text-ink'"
                                class="inline-flex min-h-[44px] items-center rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                            >
                                All ({{ $questions->count() }})
                            </button>

                            @foreach ($report['domain_rows'] as $row)
                                <button
                                    type="button"
                                    x-on:click="setDomain({{ (int) $row['domain_number'] }})"
                                    :class="domainFilter === {{ (int) $row['domain_number'] }}
                                        ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                        : 'border-line bg-surface text-ink-muted hover:text-ink'"
                                    class="inline-flex min-h-[44px] items-center rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                    title="{{ $row['domain_name'] }}"
                                >
                                    D{{ $row['domain_number'] }}
                                </button>
                            @endforeach
                        </div>

                        <div class="w-full sm:w-56">
                            <label for="review-question-search" class="sr-only">Search questions</label>
                            <input
                                id="review-question-search"
                                type="search"
                                x-model="search"
                                x-on:input="page = 1"
                                placeholder="Find #number, code, or text..."
                                class="w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted"
                            />
                        </div>
                    </div>
                </x-ui.card>

                {{-- Question Cards --}}
                <div class="space-y-3" aria-label="Research form questions">
                    <template x-for="item in pagedItems" :key="item.id">
                        <article class="overflow-hidden rounded-2xl border border-line bg-surface">
                            <button
                                type="button"
                                x-on:click="toggleItem(item.id)"
                                :aria-expanded="(!!openIds[item.id]).toString()"
                                class="flex min-h-[60px] w-full items-start justify-between gap-4 p-4 text-left transition-colors duration-150 ease-out hover:bg-surface-2/50 sm:p-5"
                            >
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <span class="rounded-lg bg-primary-tint px-2 py-0.5 font-extrabold tabular-nums text-primary-ink" x-text="'#' + item.pos"></span>
                                        <span class="rounded-lg bg-surface-2 px-2 py-0.5 font-bold text-ink-muted" x-text="'D' + item.domainNum + ' · ' + item.compCode"></span>
                                        <span class="rounded-lg bg-surface-2 px-2 py-0.5 font-semibold text-ink-muted" x-text="item.cognitive"></span>
                                        <span x-show="item.missingMeta" class="rounded-lg bg-warning-tint px-2 py-0.5 font-bold text-warning-ink">Missing source/rights</span>
                                    </div>
                                    <p class="whitespace-pre-line break-words text-sm font-bold leading-relaxed text-ink" x-text="item.text"></p>
                                </div>

                                <span
                                    class="mt-1 shrink-0 rounded-lg border border-line bg-surface-2 px-2.5 py-1 text-xs font-bold text-primary-ink"
                                    x-text="openIds[item.id] ? 'Hide' : 'Inspect'"
                                ></span>
                            </button>

                            <div
                                x-cloak
                                x-show="!!openIds[item.id]"
                                x-transition.opacity.duration.150ms
                                class="space-y-4 border-t border-line bg-surface-2/30 p-4 text-sm sm:p-5"
                            >
                                <ol class="grid gap-2.5 sm:grid-cols-2">
                                    <template x-for="choice in item.choices" :key="choice.letter">
                                        <li
                                            :class="choice.isCorrect
                                                ? 'border-success-strong/40 bg-success-tint/45 text-ink'
                                                : 'border-line bg-surface text-ink'"
                                            class="rounded-xl border p-3.5"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-extrabold" :class="choice.isCorrect ? 'text-success-ink' : 'text-ink-muted'" x-text="'Choice ' + choice.letter"></span>
                                                <span x-show="choice.isCorrect" class="rounded-full bg-success-tint px-2 py-0.5 text-[11px] font-extrabold text-success-ink">Correct</span>
                                            </div>
                                            <p class="mt-1 whitespace-pre-line break-words text-sm leading-relaxed" x-text="choice.text"></p>
                                            <p x-show="choice.note !== ''" class="mt-1.5 text-xs text-ink-muted" x-text="'Distractor note: ' + choice.note"></p>
                                        </li>
                                    </template>
                                </ol>

                                <div class="rounded-xl border border-line bg-surface p-3.5">
                                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">Answer Rationale</p>
                                    <p class="mt-1 whitespace-pre-line break-words text-sm leading-relaxed text-ink" x-text="item.rationale || 'No rationale recorded.'"></p>
                                </div>

                                <dl class="grid gap-3 rounded-xl bg-surface-2/70 p-3.5 text-xs sm:grid-cols-2">
                                    <div>
                                        <dt class="font-bold text-ink-muted">Source</dt>
                                        <dd class="mt-0.5 break-words text-ink" x-text="item.source || 'Missing'"></dd>
                                    </div>
                                    <div>
                                        <dt class="font-bold text-ink-muted">Rights</dt>
                                        <dd class="mt-0.5 text-ink" x-text="item.rights || 'Unresolved'"></dd>
                                    </div>
                                </dl>
                            </div>
                        </article>
                    </template>

                    <div x-show="filtered.length === 0" x-cloak class="rounded-2xl border border-line bg-surface p-10 text-center text-sm text-ink-muted">
                        No questions match your current filter.
                    </div>
                </div>

                {{-- Clean Numbered Pagination Bar --}}
                <nav
                    x-show="totalPages > 1"
                    aria-label="Question pages"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-surface px-4 py-3"
                >
                    <button
                        type="button"
                        x-on:click="goToPage(safePage - 1)"
                        :disabled="safePage <= 1"
                        class="inline-flex min-h-[44px] items-center rounded-xl border border-line-strong bg-surface px-3.5 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:bg-surface-2 disabled:opacity-40"
                    >
                        ← Previous
                    </button>

                    <div class="flex flex-wrap items-center gap-1">
                        <template x-for="(p, idx) in pageNumbers" :key="idx">
                            <button
                                type="button"
                                x-on:click="goToPage(p)"
                                :disabled="p === '…'"
                                :class="p === safePage
                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                    : 'border-transparent bg-transparent text-ink-muted hover:bg-surface-2 hover:text-ink'"
                                class="inline-flex min-h-[44px] min-w-[40px] items-center justify-center rounded-xl border px-2 text-xs font-bold tabular-nums transition-colors duration-150 ease-out"
                                x-text="p"
                            ></button>
                        </template>
                    </div>

                    <button
                        type="button"
                        x-on:click="goToPage(safePage + 1)"
                        :disabled="safePage >= totalPages"
                        class="inline-flex min-h-[44px] items-center rounded-xl border border-line-strong bg-surface px-3.5 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:bg-surface-2 disabled:opacity-40"
                    >
                        Next →
                    </button>
                </nav>
            </div>

            {{-- RIGHT COLUMN (4 cols, sticky): Readiness, Decision & Blueprint Rail --}}
            <aside class="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
                {{-- 1. Form Readiness Card --}}
                <x-ui.card class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-display text-base font-extrabold text-ink">Form Readiness</h2>
                            <p class="mt-0.5 text-xs text-ink-muted">{{ $statusLabel }}</p>
                        </div>
                        <x-ui.badge :variant="$report['errors'] === [] ? 'success' : 'warning'">
                            {{ $report['errors'] === [] ? 'Structurally ready' : 'Needs corrections' }}
                        </x-ui.badge>
                    </div>

                    <dl class="grid grid-cols-2 gap-2.5 rounded-xl bg-surface-2/60 p-3 text-xs">
                        <div>
                            <dt class="font-semibold text-ink-muted">Questions</dt>
                            <dd class="mt-0.5 font-display text-base font-extrabold tabular-nums text-ink">
                                {{ $questions->count() }}/{{ $report['required_questions'] }}
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-ink-muted">Validated</dt>
                            <dd class="mt-0.5 font-display text-base font-extrabold tabular-nums text-ink">
                                {{ $report['fully_validated'] }}
                            </dd>
                        </div>
                    </dl>

                    @if ($report['errors'] !== [])
                        <ul class="list-inside list-disc space-y-1 rounded-xl border border-danger-strong/30 bg-danger-tint/20 p-3 text-xs text-danger-ink">
                            @foreach ($report['errors'] as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>

                {{-- 2. Decision Card (Sticky when in_review) --}}
                @if ($inReview)
                    <x-ui.card id="dean-decision-card" class="scroll-mt-24 space-y-4 border-success-strong/35 bg-success-tint/25">
                        <div>
                            <h2 class="font-display text-base font-extrabold text-ink">
                                Approve all {{ $report['required_questions'] }} questions
                            </h2>
                            <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                                Approval locks the entire unchanged form for administrator publication.
                            </p>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('dean.research-forms.approve', $version) }}"
                            data-confirm="Approve this complete, unchanged form, including its answers, sources, rights, and blueprint allocation?"
                            class="space-y-3"
                        >
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="expected_lock_version" value="{{ $version->lock_version }}">
                            <input type="hidden" name="expected_digest" value="{{ $digest }}">
                            <input type="hidden" name="review_confirmed" value="1">
                            @error('review')<p class="text-xs font-semibold text-danger-ink" role="alert">{{ $message }}</p>@enderror

                            <x-ui.button type="submit" class="w-full justify-center">
                                Approve complete form
                            </x-ui.button>
                        </form>

                        <div class="border-t border-line pt-3">
                            <button
                                type="button"
                                x-show="!showReturnForm"
                                x-on:click="showReturnForm = true"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-xs font-bold text-danger-ink transition-colors duration-150 ease-out hover:border-danger-strong/50 hover:bg-danger-tint active:scale-[0.98] motion-reduce:transition-none"
                            >
                                Return for revision...
                            </button>

                            <form
                                x-cloak
                                x-show="showReturnForm"
                                x-transition.opacity.duration.150ms
                                method="POST"
                                action="{{ route('dean.research-forms.return', $version) }}"
                                data-confirm="Return this version to Draft with these revision notes?"
                                class="space-y-3"
                            >
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="expected_lock_version" value="{{ $version->lock_version }}">

                                <div>
                                    <label for="return-reason" class="block text-xs font-bold text-ink">
                                        Required corrections <span class="text-danger-ink">*</span>
                                    </label>
                                    <textarea
                                        id="return-reason"
                                        name="reason"
                                        rows="4"
                                        required
                                        placeholder="Note which question numbers or items need fixes..."
                                        class="ui-field-control mt-1.5 w-full resize-none"
                                    >{{ old('reason') }}</textarea>
                                </div>

                                <div class="flex flex-wrap gap-2">
                                    <x-ui.button type="submit" variant="secondary" class="flex-1 justify-center">
                                        Return to draft
                                    </x-ui.button>
                                    <button
                                        type="button"
                                        x-on:click="showReturnForm = false"
                                        class="inline-flex min-h-[44px] items-center rounded-xl border border-line bg-surface px-3 text-xs font-bold text-ink-muted hover:text-ink"
                                    >
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    </x-ui.card>
                @endif

                {{-- 3. Interactive Blueprint Allocation Card --}}
                <x-ui.card class="space-y-4">
                    <div>
                        <h2 class="font-display text-base font-extrabold text-ink">
                            Blueprint allocation: {{ $report['required_questions'] }} questions
                        </h2>
                        <p class="mt-1 text-xs text-ink-muted">Click a domain to filter the questions on the left.</p>
                    </div>

                    <div class="space-y-2 text-xs">
                        @foreach ($report['domain_rows'] as $row)
                            <button
                                type="button"
                                x-on:click="setDomain({{ (int) $row['domain_number'] }})"
                                :class="domainFilter === {{ (int) $row['domain_number'] }}
                                    ? 'border-primary-strong bg-primary-tint/50'
                                    : 'border-line bg-surface-2/40 hover:border-line-strong hover:bg-surface-2'"
                                class="flex min-h-[44px] w-full items-center justify-between gap-3 rounded-xl border px-3.5 py-2.5 text-left transition-colors duration-150 ease-out active:scale-[0.98] motion-reduce:transition-none"
                            >
                                <span class="truncate font-semibold text-ink">{{ $row['domain_number'] }}. {{ $row['domain_name'] }}</span>
                                <span class="shrink-0 font-extrabold tabular-nums {{ $row['matches'] ? 'text-success-ink' : 'text-danger-ink' }}">
                                    {{ $row['actual'] }}/{{ $row['expected'] }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <details class="border-t border-line pt-3 text-xs">
                        <summary class="min-h-[44px] cursor-pointer py-1.5 font-bold text-ink">View all competency targets</summary>
                        <div class="mt-2.5 grid gap-2">
                            @foreach ($report['competency_rows'] as $row)
                                <div class="flex items-center justify-between rounded-xl border border-line bg-surface-2/50 px-3 py-2 text-ink">
                                    <strong>{{ $row['competency_code'] }}</strong>
                                    <span class="tabular-nums text-ink-muted">{{ $row['actual'] }}/{{ $row['expected'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </details>
                </x-ui.card>
            </aside>
        </div>
    </div>
</x-app-layout>
