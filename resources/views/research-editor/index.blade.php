<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="Form Editor">
            <x-slot:actions>
                @if (auth()->user()->role === 'dean')
                    <x-ui.button variant="secondary" :href="route('dean.research-forms.index')">
                        Research Reviews
                    </x-ui.button>
                @else
                    <x-ui.button variant="secondary" :href="route('admin.research-form-imports.index')">
                        Bulk CSV Entry
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route('admin.research-forms.index')">
                        Publication Controls
                    </x-ui.button>
                @endif
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    @php
        $formGroups = [
            'pre_test_a' => [
                'title' => 'Diagnostic Pre-Test (Form A)',
                'quota' => \App\Services\ResearchFormBlueprint::total('pre_test_a'),
                'desc' => 'Baseline assessment taken before students begin adaptive review.',
            ],
            'post_test_b' => [
                'title' => 'Mock Board Post-Test (Form B)',
                'quota' => \App\Services\ResearchFormBlueprint::total('post_test_b'),
                'desc' => 'Final timed board simulation used to measure readiness gains.',
            ],
        ];
    @endphp

    <div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        @error('research_form')
            <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
        @enderror

        {{-- 1. One-Click Start a New Draft --}}
        <section aria-label="Start a new draft" class="grid gap-5 md:grid-cols-2">
            @foreach ($formGroups as $formKey => $meta)
                <x-ui.card class="flex flex-col justify-between space-y-4">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="font-display text-base font-extrabold text-ink">{{ $meta['title'] }}</h2>
                            <span class="rounded-full bg-surface-2 px-2.5 py-0.5 text-xs font-bold tabular-nums text-ink-muted">
                                {{ $meta['quota'] }} questions
                            </span>
                        </div>
                        <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">{{ $meta['desc'] }}</p>
                    </div>

                    <form method="POST" action="{{ route('research-editor.store') }}" class="border-t border-line pt-4">
                        @csrf
                        <input type="hidden" name="research_form" value="{{ $formKey }}">
                        <x-ui.button type="submit">
                            + New {{ $formKey === 'pre_test_a' ? 'Form A' : 'Form B' }} Draft
                        </x-ui.button>
                    </form>
                </x-ui.card>
            @endforeach
        </section>

        {{-- 2. Existing Versions Grouped by Form --}}
        @foreach ($formGroups as $formKey => $meta)
            @php
                $groupVersions = $versions->where('research_form', $formKey)->values();
            @endphp
            <x-ui.card :padded="false" class="overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-4 sm:px-6">
                    <div>
                        <h2 class="font-display text-base font-extrabold text-ink">{{ $meta['title'] }} Versions</h2>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            {{ $groupVersions->count() }} {{ \Illuminate\Support\Str::plural('version', $groupVersions->count()) }} recorded
                        </p>
                    </div>
                </div>

                <ul class="divide-y divide-line">
                    @forelse ($groupVersions as $version)
                        @php
                            $required = $meta['quota'];
                            $count = (int) ($version->questions_count ?? 0);
                            $pct = $required > 0 ? min(100, round(($count / $required) * 100)) : 0;
                            $badgeVariant = match ($version->status) {
                                'published' => 'success',
                                'validated' => 'info',
                                'in_review' => 'warning',
                                'retired' => 'neutral',
                                default => 'primary',
                            };
                            $statusText = match ($version->status) {
                                'published' => $version->is_active ? 'Published & Live' : 'Published',
                                'in_review' => 'In Review',
                                'validated' => 'Approved · Ready to Publish',
                                'retired' => 'Retired',
                                default => 'Draft',
                            };
                            $isDraft = $version->status === 'draft';
                        @endphp
                        <li class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <strong class="font-display text-base font-extrabold text-ink">{{ $version->version_code }}</strong>
                                    <x-ui.badge :variant="$badgeVariant">{{ $statusText }}</x-ui.badge>
                                </div>

                                <div class="flex max-w-sm items-center gap-3">
                                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-2">
                                        <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-success-strong' : 'bg-primary-strong' }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <span class="shrink-0 text-xs font-semibold tabular-nums text-ink-muted">
                                        {{ $count }}/{{ $required }} ({{ $pct }}%)
                                    </span>
                                </div>
                            </div>

                            <x-ui.button
                                :variant="$isDraft ? 'primary' : 'secondary'"
                                :href="route('research-editor.edit', $version)"
                                class="shrink-0"
                            >
                                {{ $isDraft ? 'Continue Editing' : 'Open Version' }}
                            </x-ui.button>
                        </li>
                    @empty
                        <li class="p-6 text-sm text-ink-muted">
                            No {{ $formKey === 'pre_test_a' ? 'Form A' : 'Form B' }} drafts yet. Click <strong>New Draft</strong> above to start entering questions.
                        </li>
                    @endforelse
                </ul>
            </x-ui.card>
        @endforeach
    </div>
</x-app-layout>
