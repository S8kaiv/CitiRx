<x-app-layout>
    <x-slot name="header"><x-ui.page-header :title="$student->fullName()" description="Official student identity and current competency readiness." /></x-slot>
    <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 sm:px-6">
        <x-ui.button variant="secondary" :href="route('dean.dashboard')">Back to workspace</x-ui.button>
        @if(session('status'))<x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>@endif
        <x-ui.card class="space-y-4">
            @if (! $breakdown || empty($breakdown['domains']))
                <p class="text-sm font-semibold text-ink">Diagnostic not completed</p>
            @else
                <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-line pb-4">
                    <div>
                        <h2 class="font-display text-xl font-extrabold text-ink">
                            Estimated readiness: {{ number_format($breakdown['total'], 2) }}%
                        </h2>
                        <p class="mt-1 text-xs text-ink-muted">
                            An estimated learning indicator, not a probability of passing the PhLE. Expand any subject to inspect sub-topic mastery.
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach ($breakdown['domains'] as $domain)
                        @php
                            $dpct = round(((float) ($domain['mastery'] ?? 0)) * 100, 1);
                            $barClass = $dpct >= 75 ? 'bg-success-strong' : ($dpct >= 50 ? 'bg-info-strong' : 'bg-danger-strong');
                        @endphp
                        <div x-data="{ open: {{ $dpct < 50 ? 'true' : 'false' }} }" class="rounded-2xl border border-line bg-surface-2/40 p-4">
                            <button
                                type="button"
                                @click="open = !open"
                                :aria-expanded="open"
                                class="flex w-full items-center justify-between gap-3 text-left"
                            >
                                <span class="font-display text-sm font-extrabold text-ink">
                                    {{ $domain['domain_name'] }}
                                </span>
                                <span class="flex shrink-0 items-center gap-2 font-display text-sm font-extrabold tabular-nums text-ink">
                                    <span>{{ number_format($dpct, 1) }}%</span>
                                    <span aria-hidden="true" class="text-xs text-ink-muted transition-transform duration-150" :class="open ? 'rotate-180' : ''">▾</span>
                                </span>
                            </button>

                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-2">
                                <div class="h-full rounded-full {{ $barClass }}" style="width: {{ min(100, max(0, $dpct)) }}%"></div>
                            </div>

                            @if (! empty($domain['competencies']))
                                <div x-show="open" x-cloak class="mt-3 space-y-2 border-t border-line pt-3">
                                    @foreach ($domain['competencies'] as $comp)
                                        @php
                                            $cpct = round(((float) ($comp['mastery'] ?? 0)) * 100, 1);
                                            $cbar = $cpct >= 75 ? 'bg-success-strong' : ($cpct >= 50 ? 'bg-info-strong' : 'bg-danger-strong');
                                        @endphp
                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between gap-3 text-xs">
                                                <span class="min-w-0 truncate text-ink" title="{{ $comp['title'] }}">
                                                    {{ $comp['title'] }}
                                                </span>
                                                <span class="shrink-0 font-mono text-[11px] font-bold tabular-nums {{ $cpct < 50 ? 'text-danger-ink' : 'text-ink' }}">
                                                    {{ number_format($cpct, 1) }}%
                                                </span>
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
        <x-ui.diagnostic-makeup :student="$student" :action="route('dean.students.diagnostic-makeup.store', $student)" />

        <x-ui.card id="assign-intervention" class="space-y-4">
            <h2 class="text-lg font-bold text-ink">Assign intervention</h2>

            @if ($faculty->isEmpty())
                <p class="text-sm text-ink-muted">
                    @if ($student->cohort_id)
                        This student's cohort has no faculty available for assignment.
                    @else
                        This student needs a cohort before an intervention can be assigned.
                    @endif
                </p>
            @elseif ($formOptions->isEmpty())
                <p class="text-sm text-ink-muted">No domains are available for intervention assignment.</p>
            @else
                <p class="text-sm text-ink-muted">Choose who will follow up with this student.</p>

                @error('target_user_id')
                    <x-ui.alert variant="warning">{{ $message }}</x-ui.alert>
                @enderror

                <form method="POST" action="{{ route('dean.students.interventions.store', $student) }}"
                    x-data="{ selectedDomain: @js((string) old('domain_id', '')) }"
                    class="space-y-4">
                    @csrf

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field name="faculty_id" label="Assigned faculty" type="select" required>
                            <option value="">Select faculty</option>
                            @foreach ($faculty as $member)
                                <option value="{{ $member->user_id }}"
                                    @selected(old('faculty_id', $faculty->count() === 1 ? $faculty->first()->user_id : null) === $member->user_id)>
                                    {{ $member->fullName() }}
                                </option>
                            @endforeach
                        </x-ui.field>

                        <x-ui.field name="intervention_type" label="Type" type="select" required>
                            @foreach (\App\Models\FacultyIntervention::TYPE_LABELS as $value => $label)
                                <option value="{{ $value }}" @selected(old('intervention_type', 'advisory') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </x-ui.field>

                        <x-ui.field name="domain_id" label="Domain" type="select" required
                            x-model="selectedDomain" x-on:change="$refs.competency.value = ''">
                            <option value="">Select a domain</option>
                            @foreach ($formOptions as $domain)
                                <option value="{{ $domain->domain_id }}" @selected((string) old('domain_id') === (string) $domain->domain_id)>
                                    {{ $domain->domain_name }}
                                </option>
                            @endforeach
                        </x-ui.field>

                        <x-ui.field name="competency_id" label="Competency (optional)" type="select" x-ref="competency">
                            <option value="">Domain-wide intervention</option>
                            @foreach ($formOptions as $domain)
                                <optgroup label="{{ $domain->domain_name }}"
                                    x-bind:disabled="selectedDomain !== @js((string) $domain->domain_id)">
                                    @foreach ($domain->competencies as $competency)
                                        <option value="{{ $competency->competency_id }}"
                                            @selected(old('competency_id') === $competency->competency_id)>
                                            {{ $competency->competency_code }} {{ $competency->title }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </x-ui.field>
                    </div>

                    <x-ui.field name="custom_message" label="Message (optional)" type="textarea" :rows="3" maxlength="1000" />
                    <x-ui.button type="submit">Assign intervention</x-ui.button>
                </form>
            @endif
        </x-ui.card>
        <x-ui.card><h2 class="mb-4 text-lg font-bold text-ink">Edit official name</h2>
            <form method="POST" action="{{ route('dean.students.name', $student) }}" data-confirm="Update this student's official name? Any pending name request will be superseded." class="space-y-4">
                @csrf @method('PATCH')
                <x-ui.field name="first_name" label="First name" :value="$student->first_name" required />
                <x-ui.field name="middle_name" label="Middle name" :value="$student->middle_name" />
                <x-ui.field name="last_name" label="Last name" :value="$student->last_name" required />
                <x-ui.button type="submit">Update official name</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
