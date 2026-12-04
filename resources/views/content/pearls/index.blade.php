<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="Micro Pearl Administration">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('content.pearls.imports.create')">
                    Import Pearls
                </x-ui.button>

                <x-ui.button :href="route('content.pearls.create')">
                    Create Draft
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    @php
        $hasFilters = $search !== '' || $status !== '' || $domain !== null;

        $showSubjects = ! request()->query->has('page')
            && request()->query('view') !== 'all'
            && ! $hasFilters;

        $listContext = array_filter([
            'q' => $search,
            'status' => $status,
            'domain_id' => $domain?->domain_id,
            'view' => 'all',
            'page' => $pearls->currentPage(),
        ], fn ($value) => filled($value));

        $statusLabels = [
            'draft' => 'Draft',
            'in_review' => 'In review',
            'published' => 'Published',
            'scheduled' => 'Scheduled',
            'retired' => 'Retired',
        ];

        $scopeLinks = [
            [
                'label' => 'By subject',
                'selected' => $showSubjects,
                'url' => route('content.pearls.index'),
            ],
            [
                'label' => 'All lessons',
                'selected' => ! $showSubjects && $status === '' && $domain === null && $search === '',
                'url' => route('content.pearls.index', ['view' => 'all']).'#pearl-results',
            ],
            [
                'label' => 'Review queue',
                'selected' => $status === 'in_review',
                'url' => route('content.pearls.index', ['view' => 'all', 'status' => 'in_review']).'#pearl-results',
            ],
            [
                'label' => 'Drafts',
                'selected' => $status === 'draft',
                'url' => route('content.pearls.index', ['view' => 'all', 'status' => 'draft']).'#pearl-results',
            ],
            [
                'label' => 'Published',
                'selected' => $status === 'published',
                'url' => route('content.pearls.index', ['view' => 'all', 'status' => 'published']).'#pearl-results',
            ],
            [
                'label' => 'Scheduled',
                'selected' => $status === 'scheduled',
                'url' => route('content.pearls.index', ['view' => 'all', 'status' => 'scheduled']).'#pearl-results',
            ],
        ];

        $activeChips = array_values(array_filter([
            $search !== '' ? [
                'label' => 'Search: “'.$search.'”',
                'url' => route('content.pearls.index', array_filter([
                    'status' => $status,
                    'domain_id' => $domain?->domain_id,
                    'view' => 'all',
                ])).'#pearl-results',
            ] : null,
            $domain !== null ? [
                'label' => 'Subject: '.$domain->domain_name,
                'url' => route('content.pearls.index', array_filter([
                    'q' => $search,
                    'status' => $status,
                    'view' => 'all',
                ])).'#pearl-results',
            ] : null,
            $status !== '' ? [
                'label' => 'Status: '.($statusLabels[$status] ?? str($status)->replace('_', ' ')->title()),
                'url' => route('content.pearls.index', array_filter([
                    'q' => $search,
                    'domain_id' => $domain?->domain_id,
                    'view' => 'all',
                ])).'#pearl-results',
            ] : null,
        ]));
    @endphp

    <div class="admin-surface py-6 sm:pb-8">
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
            @endif

            @if (session('error'))
                <x-ui.alert variant="danger">{{ session('error') }}</x-ui.alert>
            @endif

            {{-- Search & filter panel --}}
            <form method="GET" action="{{ route('content.pearls.index') }}#pearl-results"
                class="space-y-4 rounded-2xl border border-line bg-surface p-4 sm:p-5">
                <input type="hidden" name="view" value="all">

                <nav aria-label="Quick Micro Pearl views" class="flex flex-wrap gap-1.5 border-b border-line pb-3">
                    @foreach ($scopeLinks as $scope)
                        <a href="{{ $scope['url'] }}"
                            @if ($scope['selected']) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center justify-center rounded-xl px-3.5 py-2 text-sm font-bold transition-[background-color,color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none
                                {{ $scope['selected']
                                    ? 'border border-primary/30 bg-primary-tint text-primary-ink'
                                    : 'border border-transparent text-ink-muted hover:bg-surface-2 hover:text-ink' }}">
                            {{ $scope['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_minmax(0,1.1fr)_minmax(0,1fr)_auto]">
                    <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                        <x-ui.field name="q" label="Find a lesson" type="search"
                            :value="$search" placeholder="Type a title or mnemonic…" />
                    </div>

                    <div class="min-w-0">
                        <x-ui.field name="domain_id" label="Subject" type="select">
                            <option value="">All subjects</option>
                            @foreach ($domains as $subject)
                                <option value="{{ $subject->domain_id }}" @selected($domain?->domain_id === $subject->domain_id)>
                                    {{ $subject->domain_name }}
                                </option>
                            @endforeach
                        </x-ui.field>
                    </div>

                    <div class="min-w-0">
                        <x-ui.field name="status" label="Status" type="select">
                            <option value="">All statuses</option>
                            @foreach (['draft', 'in_review', 'published', 'scheduled', 'retired'] as $option)
                                <option value="{{ $option }}" @selected($status === $option)>
                                    {{ $statusLabels[$option] ?? str($option)->replace('_', ' ')->title() }}
                                </option>
                            @endforeach
                        </x-ui.field>
                    </div>

                    <x-ui.button type="submit" class="min-h-11 w-full sm:col-span-2 lg:col-span-1 lg:w-auto">
                        Search
                    </x-ui.button>
                </div>

                @if ($activeChips !== [])
                    <div class="flex flex-wrap items-center gap-2 border-t border-line pt-3" aria-label="Active filters">
                        <span class="text-xs font-bold text-ink-muted">Showing:</span>

                        @foreach ($activeChips as $chip)
                            <a href="{{ $chip['url'] }}"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-line bg-surface-2 px-3 py-1 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary/40 hover:bg-primary-tint hover:text-primary-ink">
                                <span>{{ $chip['label'] }}</span>
                                <span aria-hidden="true" class="text-ink-muted">&times;</span>
                                <span class="sr-only">Remove filter</span>
                            </a>
                        @endforeach

                        <a href="{{ route('content.pearls.index', ['view' => 'all']).'#pearl-results' }}"
                            class="ml-auto inline-flex min-h-9 items-center text-xs font-bold text-primary-ink underline underline-offset-4 hover:text-primary">
                            Clear all
                        </a>
                    </div>
                @endif
            </form>

            @if ($showSubjects)
                <section aria-labelledby="pearl-subjects-heading" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="pearl-subjects-heading" class="font-display text-lg font-extrabold text-ink">
                            Browse by PhLE subject
                        </h2>

                        <x-ui.button variant="secondary"
                            :href="route('content.pearls.index', ['view' => 'all']).'#pearl-results'">
                            View all {{ number_format($pearls->total()) }} lessons
                        </x-ui.button>
                    </div>

                    <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @forelse ($domains as $subject)
                            <li class="min-w-0">
                                <a href="{{ route('content.pearls.index', ['domain_id' => $subject->domain_id]) }}#pearl-results"
                                    class="group flex h-full items-center gap-3 rounded-2xl border border-line bg-surface p-4 transition-[background-color,border-color,transform] duration-150 ease-out hover:border-primary/40 hover:bg-surface-2/50 active:scale-[0.985] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transform-none">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-tint font-display text-sm font-extrabold tabular-nums text-primary-ink">
                                        {{ $subject->domain_number }}
                                    </span>
                                    <span class="min-w-0 flex-1 break-words font-display text-base font-bold leading-snug text-ink">
                                        {{ $subject->domain_name }}
                                    </span>
                                    <x-admin.icon name="arrow" class="size-4 shrink-0 text-ink-muted transition-colors duration-150 group-hover:text-primary-ink" aria-hidden="true" />
                                </a>
                            </li>
                        @empty
                            <li class="col-span-full rounded-2xl border border-line bg-surface p-6 text-sm text-ink-muted">
                                No subjects are configured yet.
                            </li>
                        @endforelse
                    </ul>
                </section>
            @else
                <section id="pearl-results" aria-labelledby="pearl-results-title" class="scroll-mt-24 space-y-3">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="pearl-results-title"
                            class="min-w-0 break-words font-display text-lg font-extrabold text-ink">
                            {{ $domain?->domain_name ?? ($status === 'in_review' ? 'Review queue' : ($status !== '' ? ($statusLabels[$status] ?? 'Micro Pearls') : 'All Micro Pearls')) }}
                        </h2>

                        <p class="text-sm font-medium tabular-nums text-ink-muted">
                            @if ($pearls->total() > 0)
                                Showing {{ number_format($pearls->firstItem()) }}–{{ number_format($pearls->lastItem()) }}
                                of {{ number_format($pearls->total()) }}
                                {{ str('lesson')->plural($pearls->total()) }}
                            @else
                                0 lessons
                            @endif
                        </p>
                    </div>

                    @if ($pearls->isEmpty())
                        <div class="rounded-2xl border border-line bg-surface p-8 text-center">
                            <p class="font-display text-base font-extrabold text-ink">
                                {{ $hasFilters ? 'No Micro Pearls match your filters' : 'No Micro Pearls yet' }}
                            </p>
                            <p class="mt-1 text-sm text-ink-muted">
                                {{ $hasFilters
                                    ? 'Try a different keyword or clear one of the active filters above.'
                                    : 'Create your first draft lesson or import a CSV to start building the library.' }}
                            </p>

                            <div class="mt-4 flex flex-wrap justify-center gap-2">
                                @if ($hasFilters)
                                    <x-ui.button variant="secondary"
                                        :href="route('content.pearls.index', ['view' => 'all']).'#pearl-results'">
                                        Clear all filters
                                    </x-ui.button>
                                @else
                                    <x-ui.button :href="route('content.pearls.create')">
                                        Create Draft
                                    </x-ui.button>
                                @endif
                            </div>
                        </div>
                    @else
                        <form method="POST" action="{{ route('content.pearls.bulk-publish') }}" data-bulk
                            x-data="{ selectedCount: 0 }"
                            x-init="selectedCount = $el.querySelectorAll('[data-row-select]:checked').length"
                            class="space-y-4">
                            @csrf

                            @if ($errors->bulkPublish->hasAny(['pearls', 'pearls.*']))
                                <x-ui.alert variant="danger">
                                    {{ $errors->bulkPublish->first('pearls') ?: $errors->bulkPublish->first('pearls.*') }}
                                </x-ui.alert>
                            @endif

                            @if ($publishableIds !== [])
                                <div class="space-y-3 rounded-2xl border border-primary/30 bg-surface p-4 shadow-sm md:sticky md:top-20 md:z-10">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-bold text-ink">
                                            Publish reviewed lessons
                                        </p>
                                        <p class="text-xs text-ink-muted">
                                            Open Manage to review a lesson before making it live for students.
                                        </p>
                                    </div>

                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0 flex-1">
                                            <x-ui.selection-controls />
                                        </div>

                                        <x-ui.button type="button" data-bulk-submit aria-haspopup="dialog" disabled
                                            class="min-h-11 w-full shrink-0 sm:w-auto"
                                            x-on:click="selectedCount = $el.form.querySelectorAll('[data-row-select]:checked').length; $dispatch('open-modal', 'pearl-bulk-publish')">
                                            Publish selected
                                        </x-ui.button>
                                    </div>
                                </div>

                                <x-modal name="pearl-bulk-publish" max-width="md" describedby="pearl-bulk-publish-description"
                                    :show="$errors->bulkPublish->has('current_password')" focusable>
                                    <div class="space-y-4 p-6">
                                        <h2 id="pearl-bulk-publish-title" class="text-lg font-bold">
                                            Publish selected Micro Pearls
                                        </h2>

                                        <p id="pearl-bulk-publish-description" class="text-sm text-ink-muted">
                                            <span x-text="selectedCount"></span> selected. Publish these lessons to the student library now?
                                        </p>

                                        <x-ui.field name="current_password" id="bulk-publish-password" type="password"
                                            label="Current password" autocomplete="current-password"
                                            :error="$errors->bulkPublish->first('current_password')" required />

                                        <div class="flex flex-wrap justify-end gap-3">
                                            <x-ui.button type="button" variant="secondary"
                                                x-on:click="$dispatch('close-modal', 'pearl-bulk-publish')">
                                                Cancel
                                            </x-ui.button>

                                            <x-ui.button type="submit" data-bulk-submit>Publish now</x-ui.button>
                                        </div>
                                    </div>
                                </x-modal>
                            @endif

                            <div class="overflow-hidden rounded-2xl border border-line bg-surface">
                                @if ($pearls->hasPages())
                                    <div class="border-b border-line">
                                        <x-admin.pager :paginator="$pearls" label="Micro Pearl results at top" />
                                    </div>
                                @endif

                                <ul class="divide-y divide-line">
                                    @foreach ($pearls as $pearl)
                                        @php
                                            $isScheduled = $pearl->content_status === 'published' && $pearl->published_at?->isFuture();
                                            $statusVariant = match (true) {
                                                $isScheduled => 'info',
                                                $pearl->content_status === 'published' => 'success',
                                                $pearl->content_status === 'in_review' => 'warning',
                                                $pearl->content_status === 'retired' => 'danger',
                                                default => 'neutral',
                                            };
                                        @endphp

                                        <li class="grid gap-3 px-4 py-4 transition-colors duration-150 ease-out hover:bg-surface-2/40 has-[:checked]:bg-primary-tint/25 sm:px-5 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
                                            <div class="min-w-0 space-y-2 [overflow-wrap:anywhere]">
                                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-muted">
                                                    <span class="font-bold text-ink">
                                                        {{ $pearl->competency?->domain?->domain_name ?? 'Unassigned subject' }}
                                                    </span>
                                                    @if ($pearl->competency?->competency_code)
                                                        <span class="tabular-nums">&middot; {{ $pearl->competency->competency_code }}</span>
                                                    @endif
                                                    <span>&middot; {{ $pearl->creator?->fullName() ?? 'Legacy record' }}</span>
                                                    <span class="tabular-nums">&middot; v{{ $pearl->edit_version }}</span>
                                                </div>

                                                <h3 class="text-sm font-bold leading-snug text-ink sm:text-base">
                                                    {{ $pearl->title }}
                                                </h3>

                                                <div class="flex flex-wrap items-center gap-2">
                                                    <x-ui.badge :variant="$statusVariant">
                                                        {{ $isScheduled ? 'Scheduled' : ($statusLabels[$pearl->content_status] ?? str($pearl->content_status)->replace('_', ' ')->title()) }}
                                                    </x-ui.badge>

                                                    @if ($isScheduled && $pearl->published_at)
                                                        <span class="text-xs font-medium tabular-nums text-ink-muted">
                                                            Goes live {{ $pearl->published_at->format('M j, Y g:i A') }}
                                                        </span>
                                                    @endif

                                                    @if ($pearl->is_ai_generated)
                                                        <x-ui.badge variant="info">AI-assisted</x-ui.badge>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-2">
                                                @if (in_array($pearl->pearl_id, $publishableIds, true))
                                                    <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-line bg-surface px-3 text-sm font-bold text-ink transition-[background-color,border-color,transform] duration-150 ease-out hover:border-primary/40 hover:bg-surface-2 active:scale-[0.98] has-[:checked]:border-primary has-[:checked]:bg-primary-tint has-[:checked]:text-primary-ink motion-reduce:transform-none">
                                                        <input type="checkbox" class="rounded border-line" data-row-select
                                                            name="pearls[{{ $pearl->pearl_id }}]" value="{{ $pearl->edit_version }}"
                                                            aria-label="Select {{ $pearl->title }} for publishing"
                                                            @checked(old('pearls.'.$pearl->pearl_id) === (string) $pearl->edit_version)>
                                                        <span>Select</span>
                                                    </label>
                                                @endif

                                                <x-ui.button variant="secondary"
                                                    class="min-h-11 px-3.5 transition-[background-color,border-color,color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none"
                                                    :href="route('content.pearls.edit', ['pearl' => $pearl->pearl_id, 'list' => $listContext])"
                                                    :aria-label="'Manage '.$pearl->title">
                                                    Manage
                                                </x-ui.button>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="border-t border-line">
                                    <x-admin.pager :paginator="$pearls" label="Micro Pearl results" />
                                </div>
                            </div>
                        </form>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
