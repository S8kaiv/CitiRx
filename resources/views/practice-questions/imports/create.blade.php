@php
    $isAdmin = $routePrefix === 'admin.practice-questions';
@endphp

<x-app-layout :surface="$isAdmin ? 'admin' : 'default'">
    <x-slot name="header">
        @if ($isAdmin)
            <x-admin.page-header title="Import Practice Questions">
                <x-slot:actions>
                    <a
                        href="{{ route($routePrefix.'.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                    >
                        Back to practice questions
                    </a>
                </x-slot:actions>
            </x-admin.page-header>
        @else
            <x-ui.page-header title="Import Practice Questions">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route($routePrefix.'.index')">
                        Back to practice questions
                    </x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>
        @endif
    </x-slot>

    <div class="admin-surface pt-6 pb-8">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <x-ui.alert variant="success" aria-live="polite">
                    {{ session('status') }}
                </x-ui.alert>
            @endif

            @if ($errors->any())
                <x-ui.alert variant="danger" role="alert">
                    <p class="font-bold">The file could not be previewed.</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            {{-- 3-Step Visual Workflow Strip --}}
            <ol
                aria-label="How bulk import works"
                class="grid gap-3 rounded-3xl border border-line bg-surface p-4 sm:grid-cols-3 sm:p-5"
            >
                <li class="flex items-start gap-3 rounded-2xl bg-surface-2/60 p-3.5">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-tint text-xs font-black tabular-nums text-primary-ink">
                        1
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-ink">Download workbook</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-ink-muted">
                            Pre-formatted Excel file with dropdown lists for codes, answers, and rights.
                        </p>
                    </div>
                </li>

                <li class="flex items-start gap-3 rounded-2xl bg-surface-2/60 p-3.5">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-tint text-xs font-black tabular-nums text-primary-ink">
                        2
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-ink">Fill &amp; save as Excel</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-ink-muted">
                            Add up to 200 questions on the <strong>Questions</strong> tab. No need to convert to CSV.
                        </p>
                    </div>
                </li>

                <li class="flex items-start gap-3 rounded-2xl bg-surface-2/60 p-3.5">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-tint text-xs font-black tabular-nums text-primary-ink">
                        3
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-ink">Preview &amp; confirm</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-ink-muted">
                            Check flagged rows first. Nothing goes live to students until you confirm.
                        </p>
                    </div>
                </li>
            </ol>

            {{-- Main 2-column workspace: Step 1 (Template) + Step 2 (Upload) --}}
            <div class="grid items-start gap-6 lg:grid-cols-12">
                {{-- Step 1: Download Workbook --}}
                <section class="rounded-3xl border border-line bg-surface p-5 sm:p-6 lg:col-span-5">
                    <div class="flex items-center gap-2">
                        <x-ui.badge variant="info">Step 1</x-ui.badge>
                        <h2 class="font-display text-base font-extrabold text-ink">Get the Excel workbook</h2>
                    </div>

                    <p class="mt-2.5 text-sm leading-relaxed text-ink-muted">
                        Use the Excel workbook for the smoothest experience—it includes built-in dropdown menus so you don&rsquo;t have to type codes or rights values by hand.
                    </p>

                    <div class="mt-5 space-y-2.5">
                        <a
                            href="{{ route($routePrefix.'.imports.workbook') }}"
                            class="btn-press inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-black text-white transition-[transform,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                        >
                            <span>Download Excel Workbook (.xlsx)</span>
                        </a>

                        <a
                            href="{{ route($routePrefix.'.imports.template') }}"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                        >
                            Download plain CSV template
                        </a>
                    </div>

                    <ul class="mt-5 space-y-2 border-t border-line pt-4 text-xs leading-relaxed text-ink-muted">
                        <li class="flex gap-2">
                            <span class="font-black text-primary-ink" aria-hidden="true">&bull;</span>
                            <span>Keep row 1 headers untouched on the <strong class="text-ink">Questions</strong> tab.</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="font-black text-primary-ink" aria-hidden="true">&bull;</span>
                            <span>Provide 4 distinct answer choices (A&ndash;D), a rationale, and a source reference.</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="font-black text-primary-ink" aria-hidden="true">&bull;</span>
                            <span>Practice questions stay separate from official Research Forms A &amp; B.</span>
                        </li>
                    </ul>
                </section>

                {{-- Step 2: Drag-and-Drop Upload --}}
                <section
                    x-data="{
                        dragging: false,
                        fileName: '',
                        fileSize: '',
                        updateFile(file) {
                            if (!file) {
                                this.fileName = '';
                                this.fileSize = '';
                                return;
                            }
                            this.fileName = file.name;
                            const kb = file.size / 1024;
                            this.fileSize = kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : Math.max(1, Math.round(kb)) + ' KB';
                        },
                        handleDrop(event) {
                            this.dragging = false;
                            const files = event.dataTransfer?.files;
                            if (!files || files.length === 0) return;
                            this.$refs.fileInput.files = files;
                            this.updateFile(files[0]);
                        }
                    }"
                    class="rounded-3xl border border-line bg-surface p-5 sm:p-6 lg:col-span-7"
                >
                    <div class="flex items-center gap-2">
                        <x-ui.badge variant="success">Step 2</x-ui.badge>
                        <h2 class="font-display text-base font-extrabold text-ink">Upload &amp; preview questions</h2>
                    </div>

                    <p class="mt-2.5 text-sm leading-relaxed text-ink-muted">
                        Upload your saved Excel workbook (<code class="font-mono text-xs">.xlsx</code>) or UTF-8 <code class="font-mono text-xs">.csv</code>. We&rsquo;ll check every row and let you choose which questions to import.
                    </p>

                    <form
                        method="POST"
                        enctype="multipart/form-data"
                        action="{{ route($routePrefix.'.imports.preview') }}"
                        class="mt-5 space-y-4"
                    >
                        @csrf

                        <div>
                            <label
                                for="csv"
                                @dragover.prevent="dragging = true"
                                @dragleave.prevent="dragging = false"
                                @drop.prevent="handleDrop($event)"
                                :class="dragging ? 'border-primary bg-primary-tint/40' : (fileName ? 'border-success-strong/50 bg-success-tint/25' : 'border-line-strong bg-surface-2/40 hover:border-primary/50 hover:bg-surface-2/70')"
                                class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed px-5 py-8 text-center transition-[background-color,border-color] duration-150 ease-out"
                            >
                                <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-tint text-primary-ink">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                                    </svg>
                                </span>

                                <span class="mt-3 text-sm font-extrabold text-ink" x-show="!fileName">
                                    Click to choose a file, or drag and drop it here
                                </span>

                                <span class="mt-3 text-sm font-extrabold text-success-ink break-all" x-show="fileName" x-cloak x-text="fileName"></span>

                                <span class="mt-1 text-xs text-ink-muted" x-show="!fileName">
                                    Excel (.xlsx) or CSV UTF-8 &middot; Up to 200 questions &middot; Max 2 MB
                                </span>

                                <span class="mt-1 text-xs font-bold tabular-nums text-ink-muted" x-show="fileName" x-cloak x-text="fileSize + ' · Click to choose a different file'"></span>

                                <input
                                    x-ref="fileInput"
                                    id="csv"
                                    name="csv"
                                    type="file"
                                    accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                                    aria-invalid="{{ $errors->has('csv') ? 'true' : 'false' }}"
                                    @change="updateFile($event.target.files[0])"
                                    required
                                    class="sr-only"
                                >
                            </label>

                            @error('csv')
                                <p class="mt-2 text-sm font-bold text-danger-ink" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <button
                                type="submit"
                                class="btn-press inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary px-6 text-sm font-black text-white transition-[transform,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none sm:w-auto"
                            >
                                Validate and preview
                            </button>

                            <p class="text-xs text-ink-muted">
                                Safe check &middot; Nothing is saved until you confirm on the next page.
                            </p>
                        </div>
                    </form>
                </section>
            </div>

            {{-- Helpful Reference Disclosures (kept out of the way until needed) --}}
            <div class="space-y-3">
                <details
                    x-data="{
                        q: '',
                        copied: '',
                        copy(code) {
                            if (!navigator.clipboard) return;
                            navigator.clipboard.writeText(code).then(() => {
                                this.copied = code;
                                setTimeout(() => { if (this.copied === code) this.copied = ''; }, 1600);
                            });
                        }
                    }"
                    class="group overflow-hidden rounded-3xl border border-line bg-surface"
                >
                    <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 font-display text-sm font-extrabold text-ink sm:px-6">
                        <span>Competency reference</span>
                        <svg class="h-4 w-4 text-ink-muted transition-transform duration-150 ease-out group-open:rotate-180 motion-reduce:transition-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    </summary>

                    <div class="space-y-4 border-t border-line px-5 py-5 text-sm sm:px-6">
                        <div class="sm:max-w-md">
                            <label for="competency-ref-search" class="sr-only">Filter competencies</label>
                            <input
                                id="competency-ref-search"
                                type="search"
                                x-model="q"
                                placeholder="Search code or competency (e.g. PC-01)…"
                                class="ui-field-control"
                            >
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            @foreach ($domains as $domain)
                                <section class="rounded-2xl border border-line bg-surface-2/40 p-4">
                                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-ink">
                                        {{ $domain->domain_number }}. {{ $domain->domain_name }}
                                    </h3>

                                    <ul class="mt-3 space-y-2">
                                        @foreach ($domain->competencies as $competency)
                                            @php
                                                $haystack = strtolower($competency->competency_code.' '.$competency->title.' '.$domain->domain_name);
                                            @endphp
                                            <li
                                                x-show="q.trim() === '' || @js($haystack).includes(q.trim().toLowerCase())"
                                                class="flex items-start justify-between gap-2 text-xs leading-relaxed text-ink-muted"
                                            >
                                                <span class="min-w-0 break-words">
                                                    <strong class="font-mono font-bold text-ink">{{ $competency->competency_code }}</strong>
                                                    &mdash; {{ $competency->title }}
                                                </span>

                                                <button
                                                    type="button"
                                                    @click="copy(@js($competency->competency_code))"
                                                    class="shrink-0 rounded-lg border border-line bg-surface px-2 py-0.5 text-[11px] font-bold text-ink hover:bg-surface-2 active:scale-[0.97]"
                                                    x-text="copied === @js($competency->competency_code) ? 'Copied' : 'Copy'"
                                                >
                                                    Copy
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                </section>
                            @endforeach
                        </div>
                    </div>
                </details>

                <details class="group overflow-hidden rounded-3xl border border-line bg-surface">
                    <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 font-display text-sm font-extrabold text-ink sm:px-6">
                        <span>Column rules &amp; character limits</span>
                        <svg class="h-4 w-4 text-ink-muted transition-transform duration-150 ease-out group-open:rotate-180 motion-reduce:transition-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    </summary>

                    <dl class="grid gap-3 border-t border-line px-5 py-5 text-xs sm:grid-cols-2 sm:px-6">
                        <div class="rounded-2xl border border-line bg-surface-2/40 p-3.5">
                            <dt class="font-mono font-bold text-ink">competency_code</dt>
                            <dd class="mt-1 leading-relaxed text-ink-muted">Pick from the workbook dropdown or use an exact code like <strong>PC-01</strong>.</dd>
                        </div>
                        <div class="rounded-2xl border border-line bg-surface-2/40 p-3.5">
                            <dt class="font-mono font-bold text-ink">question_text &amp; choice_a–choice_d</dt>
                            <dd class="mt-1 leading-relaxed text-ink-muted">Question up to 2,000 chars. Four unique choices, up to 1,000 chars each.</dd>
                        </div>
                        <div class="rounded-2xl border border-line bg-surface-2/40 p-3.5">
                            <dt class="font-mono font-bold text-ink">correct_choice &amp; rationale</dt>
                            <dd class="mt-1 leading-relaxed text-ink-muted">Use <strong>A</strong>, <strong>B</strong>, <strong>C</strong>, or <strong>D</strong>. Rationale explains the correct answer (up to 2,000 chars).</dd>
                        </div>
                        <div class="rounded-2xl border border-line bg-surface-2/40 p-3.5">
                            <dt class="font-mono font-bold text-ink">cognitive_level (optional)</dt>
                            <dd class="mt-1 leading-relaxed text-ink-muted">Leave blank or pick: {{ implode(', ', \App\Models\Question::COGNITIVE_LEVELS) }}.</dd>
                        </div>
                        <div class="rounded-2xl border border-line bg-surface-2/40 p-3.5 sm:col-span-2">
                            <dt class="font-mono font-bold text-ink">source_reference &amp; copyright_permission</dt>
                            <dd class="mt-1 leading-relaxed text-ink-muted">Identify author/references (up to 2,000 chars). Allowed rights values: <strong>{{ implode(', ', \App\Models\Question::SOURCE_RIGHTS_STATUSES) }}</strong>.</dd>
                        </div>
                    </dl>
                </details>
            </div>
        </div>
    </div>
</x-app-layout>
