@php
    $isAdmin = $routePrefix === 'admin.practice-questions';
    $previewRows = is_array($import->preview_rows) ? $import->preview_rows : [];
    $eligibleCount = collect($previewRows)->filter(fn (array $row): bool => empty($row['errors']))->count();
    $invalidCount = max(0, count($previewRows) - $eligibleCount);
    $oldSelection = old('selected_rows', []);
    $oldSelection = is_array($oldSelection) ? $oldSelection : [];
@endphp

<x-app-layout :surface="$isAdmin ? 'admin' : 'default'">
    <x-slot name="header">
        @if ($isAdmin)
            <x-admin.page-header title="Import preview">
                <x-slot:actions>
                    <a
                        href="{{ route($routePrefix.'.imports.create') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                    >
                        Upload another file
                    </a>

                    <a
                        href="{{ route($routePrefix.'.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                    >
                        Back to practice questions
                    </a>
                </x-slot:actions>
            </x-admin.page-header>
        @else
            <x-ui.page-header title="Import preview">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route($routePrefix.'.imports.create')">
                        Upload another file
                    </x-ui.button>
                    <x-ui.button variant="ghost" :href="route($routePrefix.'.index')">
                        Back to practice questions
                    </x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>
        @endif
    </x-slot>

    <div class="admin-surface pt-6 pb-8">
        <div class="mx-auto max-w-6xl space-y-5 px-4 sm:px-6 lg:px-8">
            @error('csv')
                <x-ui.alert variant="danger" role="alert">{{ $message }}</x-ui.alert>
            @enderror

            @if ($import->canCommit())
                {{-- Summary banner + 3 KPI cards --}}
                <section class="rounded-3xl border border-line bg-surface p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                                Uploaded file
                            </p>
                            <h2 class="mt-1 break-all font-display text-lg font-extrabold text-ink">
                                {{ $import->original_filename }}
                            </h2>
                        </div>

                        <x-ui.badge variant="info">
                            Expires {{ $import->expires_at->diffForHumans() }}
                        </x-ui.badge>
                    </div>

                    <dl class="mt-4 grid grid-cols-3 gap-3">
                        <div class="rounded-2xl border border-line bg-surface-2/50 px-4 py-3">
                            <dt class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">Total rows</dt>
                            <dd class="mt-0.5 text-xl font-black tabular-nums text-ink">{{ number_format($import->row_count) }}</dd>
                        </div>

                        <div class="rounded-2xl border border-success-strong/30 bg-success-tint/35 px-4 py-3">
                            <dt class="text-[11px] font-extrabold uppercase tracking-wider text-success-ink">Ready to import</dt>
                            <dd class="mt-0.5 text-xl font-black tabular-nums text-success-ink">{{ number_format($eligibleCount) }}</dd>
                        </div>

                        <div class="rounded-2xl border {{ $invalidCount > 0 ? 'border-danger-strong/35 bg-danger-tint/40' : 'border-line bg-surface-2/50' }} px-4 py-3">
                            <dt class="text-[11px] font-extrabold uppercase tracking-wider {{ $invalidCount > 0 ? 'text-danger-ink' : 'text-ink-muted' }}">Needs fixing</dt>
                            <dd class="mt-0.5 text-xl font-black tabular-nums {{ $invalidCount > 0 ? 'text-danger-ink' : 'text-ink-muted' }}">{{ number_format($invalidCount) }}</dd>
                        </div>
                    </dl>

                    <p class="mt-4 text-sm leading-relaxed text-ink-muted">
                        <strong class="text-ink">{{ $eligibleCount }} of {{ $import->row_count }} rows are eligible.</strong>
                        Selected questions become available for adaptive practice immediately and lock after they are served.
                    </p>
                </section>

                <form
                    method="POST"
                    action="{{ route($routePrefix.'.imports.commit', $import) }}"
                    data-bulk
                    data-confirm="Import the selected questions into the active practice pool? Unselected rows will not be imported."
                    x-data="{ filter: 'all', q: '' }"
                    class="space-y-4"
                >
                    @csrf

                    {{-- Sticky selection + filter + import toolbar --}}
                    <div class="space-y-3 rounded-3xl border border-primary/25 bg-surface p-4 shadow-sm sm:p-5 md:sticky md:top-20 md:z-10">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter preview rows">
                                <button
                                    type="button"
                                    @click="filter = 'all'"
                                    class="inline-flex min-h-9 items-center rounded-xl border px-3 text-xs font-extrabold transition-[transform,background-color,border-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                    :class="filter === 'all' ? 'border-primary/40 bg-primary-tint text-primary-ink' : 'border-line bg-surface-2/50 text-ink-muted hover:text-ink'"
                                >
                                    All ({{ count($previewRows) }})
                                </button>

                                <button
                                    type="button"
                                    @click="filter = 'ready'"
                                    class="inline-flex min-h-9 items-center rounded-xl border px-3 text-xs font-extrabold transition-[transform,background-color,border-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                    :class="filter === 'ready' ? 'border-success-strong/40 bg-success-tint text-success-ink' : 'border-line bg-surface-2/50 text-ink-muted hover:text-ink'"
                                >
                                    Ready ({{ $eligibleCount }})
                                </button>

                                @if ($invalidCount > 0)
                                    <button
                                        type="button"
                                        @click="filter = 'errors'"
                                        class="inline-flex min-h-9 items-center rounded-xl border px-3 text-xs font-extrabold transition-[transform,background-color,border-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                        :class="filter === 'errors' ? 'border-danger-strong/40 bg-danger-tint text-danger-ink' : 'border-line bg-surface-2/50 text-ink-muted hover:text-ink'"
                                    >
                                        Needs fixing ({{ $invalidCount }})
                                    </button>
                                @endif
                            </div>

                            <input
                                type="search"
                                x-model="q"
                                aria-label="Search preview rows"
                                placeholder="Search question or code…"
                                class="ui-field-control sm:w-64"
                            >
                        </div>

                        <div class="flex flex-col gap-3 border-t border-line pt-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0 flex-1">
                                <x-ui.selection-controls />
                            </div>

                            @if ($eligibleCount > 0)
                                <x-ui.button type="submit" data-bulk-submit class="w-full shrink-0 sm:w-auto">
                                    Import selected questions
                                </x-ui.button>
                            @endif
                        </div>

                        @if ($errors->has('selected_rows') || $errors->has('selected_rows.*'))
                            <p class="rounded-xl border border-danger-strong/30 bg-danger-tint px-3.5 py-2.5 text-sm font-bold text-danger-ink" role="alert">
                                {{ $errors->first('selected_rows') ?: $errors->first('selected_rows.*') }}
                            </p>
                        @endif
                    </div>

                    {{-- Preview rows --}}
                    <div class="overflow-hidden rounded-3xl border border-line bg-surface">
                        <ul class="divide-y divide-line">
                            @foreach ($previewRows as $row)
                                @php
                                    $hasErrors = ! empty($row['errors']);
                                    $rowHaystack = strtolower('row '.$row['row_number'].' '.($row['competency_code'] ?? '').' '.($row['title'] ?? ''));
                                @endphp

                                <li
                                    x-show="(filter === 'all' || (filter === 'ready' && @js(! $hasErrors)) || (filter === 'errors' && @js($hasErrors))) && (q.trim() === '' || @js($rowHaystack).includes(q.trim().toLowerCase()))"
                                    class="space-y-3 p-4 transition-colors duration-150 sm:px-6 sm:py-5 {{ $hasErrors ? 'bg-danger-tint/20' : 'has-[:checked]:bg-primary-tint/20' }}"
                                >
                                    <label class="flex min-h-11 items-start gap-3 {{ $hasErrors ? 'cursor-not-allowed' : 'cursor-pointer' }}">
                                        <input
                                            type="checkbox"
                                            data-row-select
                                            name="selected_rows[]"
                                            value="{{ $row['row_number'] }}"
                                            class="mt-1 h-4 w-4 shrink-0 rounded border-line-strong text-primary focus:ring-primary"
                                            @disabled($hasErrors)
                                            @checked(in_array($row['row_number'], $oldSelection) && ! $hasErrors)
                                        >

                                        <span class="min-w-0 flex-1 space-y-1.5">
                                            <span class="flex flex-wrap items-center gap-2 text-xs">
                                                <span class="font-extrabold tabular-nums text-ink-muted">Row {{ $row['row_number'] }}</span>
                                                <span class="rounded-md bg-surface-2 px-2 py-0.5 font-mono font-bold text-ink">
                                                    {{ $row['competency_code'] ?: 'No competency' }}
                                                </span>
                                                <x-ui.badge :variant="$hasErrors ? 'danger' : 'success'">
                                                    {{ $hasErrors ? 'Needs fixing' : 'Ready' }}
                                                </x-ui.badge>
                                            </span>

                                            <span class="block break-words text-sm font-bold leading-relaxed text-ink">
                                                {{ $row['title'] }}
                                            </span>
                                        </span>
                                    </label>

                                    @if ($hasErrors)
                                        <div class="ml-7 rounded-2xl border border-danger-strong/30 bg-danger-tint/50 p-3.5 text-xs text-danger-ink">
                                            <p class="font-extrabold">Fix these before importing this row:</p>
                                            <ul class="mt-1.5 list-disc space-y-1 pl-4">
                                                @foreach ($row['errors'] as $issue)
                                                    <li class="break-words">{{ $issue }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    @if ($row['payload'])
                                        <details class="group ml-7 min-w-0 overflow-hidden rounded-2xl border border-line bg-surface-2/40">
                                            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 px-3.5 py-2.5 text-xs font-bold text-primary-ink hover:bg-surface-2/70">
                                                <span>Review choices, answer, rationale, and source</span>
                                                <svg class="h-4 w-4 shrink-0 transition-transform duration-150 ease-out group-open:rotate-180 motion-reduce:transition-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                                </svg>
                                            </summary>

                                            <div class="space-y-3 border-t border-line bg-surface p-4 text-xs leading-relaxed">
                                                <div class="grid gap-2 sm:grid-cols-2">
                                                    @foreach ($row['payload']['choices'] as $letter => $choice)
                                                        @php
                                                            $isCorrect = $letter === $row['payload']['correct_choice'];
                                                        @endphp
                                                        <div class="rounded-xl border px-3 py-2 break-words {{ $isCorrect ? 'border-success-strong/40 bg-success-tint/40 text-success-ink' : 'border-line bg-surface-2/40 text-ink' }}">
                                                            <span class="font-extrabold">
                                                                {{ $letter }}{{ $isCorrect ? ' (correct)' : '' }}.
                                                            </span>
                                                            <span>{{ $choice['text'] }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>

                                                <dl class="space-y-2 border-t border-line pt-3">
                                                    <div>
                                                        <dt class="font-extrabold text-ink">Rationale</dt>
                                                        <dd class="mt-0.5 break-words text-ink-muted">{{ $row['payload']['hypercorrection_rationale'] }}</dd>
                                                    </div>
                                                    <div class="grid gap-2 sm:grid-cols-3">
                                                        <div>
                                                            <dt class="font-extrabold text-ink">Cognitive level</dt>
                                                            <dd class="mt-0.5 text-ink-muted">{{ $row['payload']['cognitive_level'] ?: 'Not assigned' }}</dd>
                                                        </div>
                                                        <div>
                                                            <dt class="font-extrabold text-ink">Rights</dt>
                                                            <dd class="mt-0.5 text-ink-muted">{{ $row['payload']['copyright_permission'] }}</dd>
                                                        </div>
                                                        <div>
                                                            <dt class="font-extrabold text-ink">Source</dt>
                                                            <dd class="mt-0.5 break-words text-ink-muted">{{ $row['payload']['source_reference'] }}</dd>
                                                        </div>
                                                    </div>
                                                </dl>
                                            </div>
                                        </details>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    @if ($eligibleCount === 0)
                        <div class="rounded-3xl border border-line bg-surface p-6 text-center text-sm text-ink-muted">
                            <p class="font-bold text-ink">No eligible rows found.</p>
                            <p class="mt-1">Fix the flagged errors in your Excel workbook or CSV and upload it again.</p>
                            <a
                                href="{{ route($routePrefix.'.imports.create') }}"
                                class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink hover:bg-surface-2"
                            >
                                Upload corrected file
                            </a>
                        </div>
                    @endif
                </form>
            @else
                <x-ui.alert :variant="$import->committed_at ? 'success' : 'warning'">
                    {{ $import->committed_at
                        ? 'This preview has already been imported. It cannot be imported again.'
                        : 'This preview has expired. Upload your file again to continue.' }}
                </x-ui.alert>

                <div>
                    <a
                        href="{{ route($routePrefix.'.imports.create') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink hover:bg-surface-2"
                    >
                        Start a new import
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
