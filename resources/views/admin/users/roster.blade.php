<x-app-layout surface="admin">
    <x-slot name="header">
        @if ($isDean)
            <x-ui.page-header title="Official Student Roster">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route('dean.cohorts.index')">
                        Back to cohorts
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route($routePrefix.'.template')">
                        Download Excel Template (.xlsx)
                    </x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>
        @else
            <x-admin.page-header title="Official Student Roster">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route('admin.users.index')">
                        Back to users
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route($routePrefix.'.template')">
                        Download Excel Template (.xlsx)
                    </x-ui.button>
                </x-slot:actions>
            </x-admin.page-header>
        @endif
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if (session('error'))
            <x-ui.alert variant="danger">{{ session('error') }}</x-ui.alert>
        @endif

        {{-- Upload & Instructions Grid --}}
        <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
            <x-ui.card class="space-y-5 lg:col-span-7">
                <div>
                    <h2 class="font-display text-lg font-extrabold text-ink">
                        Bulk Upload Enrolled Students (.xlsx / .csv)
                    </h2>
                    <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                        Upload the official Pharmacy class list so only verified students can register with their real Student Number and name.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route($routePrefix.'.preview') }}"
                    enctype="multipart/form-data"
                    class="flex flex-col gap-4"
                >
                    @csrf

                    <div class="space-y-1.5">
                        <label for="roster-file" class="block text-sm font-bold text-ink">
                            1. Select Excel or CSV file <span class="text-danger-ink" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="roster-file"
                            type="file"
                            name="file"
                            accept=".xlsx,.csv"
                            required
                            class="ui-field-control file:mr-3 file:rounded-lg file:border-0 file:bg-primary-tint file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-primary-ink"
                        >
                        @error('file')
                            <p class="text-xs font-semibold text-danger-ink" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="default-cohort" class="block text-sm font-bold text-ink">
                            2. Default cohort (optional)
                        </label>
                        <select id="default-cohort" name="default_cohort_id" class="ui-field-control">
                            <option value="">Use cohort column in Excel (or leave unassigned)</option>
                            @foreach ($cohorts as $cohort)
                                <option value="{{ $cohort->cohort_id }}" @selected(old('default_cohort_id') === $cohort->cohort_id)>
                                    {{ $cohort->cohort_name }} (AY {{ $cohort->academic_year }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-ink-muted">Applied only to rows where the Excel cohort column is left blank.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <x-ui.button type="submit">Preview Upload</x-ui.button>
                        <a
                            href="{{ route($routePrefix.'.template') }}"
                            class="text-xs font-bold text-primary-ink underline-offset-4 hover:underline"
                        >
                            Need the template? Download .xlsx →
                        </a>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card class="space-y-4 lg:col-span-5">
                <h2 class="font-display text-base font-extrabold text-ink">How Roster Verification Works</h2>
                <ol class="space-y-2.5 text-xs leading-relaxed text-ink-muted">
                    <li><strong class="text-ink">1. Upload masterlist:</strong> Add enrolled students with format <code class="font-mono font-bold text-ink">YY-QCNNNNN</code>.</li>
                    <li><strong class="text-ink">2. Student registers:</strong> On Sign Up, students enter their Student Number, First Name, Last Name, personal email, and password.</li>
                    <li><strong class="text-ink">3. Identity matched:</strong> CitiRx verifies their Student Number + Name against this list and locks the ID so no duplicate accounts can be created.</li>
                </ol>

                <dl class="grid grid-cols-3 gap-2 border-t border-line pt-4 text-center">
                    <div class="rounded-xl bg-surface-2 p-2.5">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Total</dt>
                        <dd class="mt-0.5 font-display text-lg font-extrabold tabular-nums text-ink">{{ number_format($totalRoster) }}</dd>
                    </div>
                    <div class="rounded-xl bg-success-tint/60 p-2.5">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-success-ink">Claimed</dt>
                        <dd class="mt-0.5 font-display text-lg font-extrabold tabular-nums text-success-ink">{{ number_format($claimedCount) }}</dd>
                    </div>
                    <div class="rounded-xl bg-warning-tint/60 p-2.5">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-warning-ink">Pending</dt>
                        <dd class="mt-0.5 font-display text-lg font-extrabold tabular-nums text-warning-ink">{{ number_format($unclaimedCount) }}</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>

        {{-- Preview Panel --}}
        @if ($preview)
            <x-ui.card class="space-y-4 border-2 border-primary-strong/30">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-extrabold text-ink">
                            Import Preview: {{ $preview['filename'] }}
                        </h2>
                        <p class="text-xs text-ink-muted">
                            <strong class="text-success-ink">{{ count($preview['valid_rows']) }} ready to import</strong>
                            &middot;
                            <strong class="text-danger-ink">{{ count($preview['error_rows']) }} skipped with issues</strong>
                        </p>
                    </div>

                    @if (count($preview['valid_rows']) > 0)
                        <form method="POST" action="{{ route($routePrefix.'.commit') }}">
                            @csrf
                            <input type="hidden" name="preview_token" value="{{ $previewToken }}">
                            <x-ui.button type="submit">
                                Confirm &amp; Import {{ count($preview['valid_rows']) }} {{ \Illuminate\Support\Str::plural('Student', count($preview['valid_rows'])) }}
                            </x-ui.button>
                        </form>
                    @endif
                </div>

                @if (count($preview['error_rows']) > 0)
                    <div class="rounded-2xl border border-danger-strong/30 bg-danger-tint/40 p-4">
                        <h3 class="font-display text-xs font-extrabold uppercase tracking-wider text-danger-ink">
                            Rows with Errors (will be skipped)
                        </h3>
                        <ul class="mt-2 space-y-1.5 text-xs text-danger-ink">
                            @foreach ($preview['error_rows'] as $err)
                                <li>
                                    <strong>Row {{ $err['row_number'] }}</strong> ({{ $err['student_id'] }} — {{ $err['full_name'] }}):
                                    {{ implode(' ', $err['errors']) }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (count($preview['valid_rows']) > 0)
                    <div class="overflow-x-auto rounded-2xl border border-line">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-line bg-surface-2 text-[11px] font-bold uppercase tracking-wider text-ink-muted">
                                <tr>
                                    <th class="px-4 py-2.5">Row</th>
                                    <th class="px-4 py-2.5">Student Number</th>
                                    <th class="px-4 py-2.5">Full Name</th>
                                    <th class="px-4 py-2.5">Cohort</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($preview['valid_rows'] as $row)
                                    <tr>
                                        <td class="px-4 py-2.5 tabular-nums text-ink-muted">{{ $row['row_number'] }}</td>
                                        <td class="px-4 py-2.5 font-mono font-bold text-ink">{{ $row['student_id'] }}</td>
                                        <td class="px-4 py-2.5 font-semibold text-ink">{{ trim($row['first_name'].' '.($row['middle_name'] ?? '').' '.$row['last_name']) }}</td>
                                        <td class="px-4 py-2.5 text-ink-muted">{{ $row['cohort_name'] ?? 'Unassigned (can join via class code)' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        @endif

        {{-- Existing Official Roster Table --}}
        <x-ui.card class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-display text-lg font-extrabold text-ink">Uploaded Roster</h2>

                <form method="GET" action="{{ route($routePrefix.'.index') }}" class="flex flex-wrap items-center gap-2">
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Search ID or name…"
                        class="ui-field-control w-48"
                    >
                    <select name="status" onchange="this.form.submit()" class="ui-field-control w-36">
                        <option value="all" @selected($status === 'all')>All status</option>
                        <option value="unclaimed" @selected($status === 'unclaimed')>Pending signup</option>
                        <option value="claimed" @selected($status === 'claimed')>Claimed</option>
                    </select>
                    <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
                </form>
            </div>

            @if ($roster->isEmpty())
                <p class="py-8 text-center text-sm text-ink-muted">
                    No enrolled students uploaded yet. Download the Excel template above to get started.
                </p>
            @else
                <div class="overflow-x-auto rounded-2xl border border-line">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-line bg-surface-2 text-[11px] font-bold uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th class="px-4 py-2.5">Student Number</th>
                                <th class="px-4 py-2.5">Official Name</th>
                                <th class="px-4 py-2.5">Cohort</th>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($roster as $entry)
                                <tr>
                                    <td class="px-4 py-3 font-mono font-bold text-ink">{{ $entry->student_id }}</td>
                                    <td class="px-4 py-3 font-semibold text-ink">{{ $entry->fullName() }}</td>
                                    <td class="px-4 py-3 text-ink-muted">{{ $entry->cohort?->cohort_name ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($entry->isClaimed())
                                            <x-ui.badge variant="success">Claimed</x-ui.badge>
                                        @else
                                            <x-ui.badge variant="warning">Pending signup</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if (! $entry->isClaimed())
                                            <form
                                                method="POST"
                                                action="{{ route($routePrefix.'.destroy', $entry) }}"
                                                onsubmit="return confirm('Remove {{ $entry->student_id }} from the official roster?');"
                                                class="inline"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-bold text-danger-ink hover:underline">
                                                    Remove
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-ink-muted">{{ $entry->claimedBy?->email }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div>{{ $roster->links() }}</div>
            @endif
        </x-ui.card>
    </div>
</x-app-layout>
