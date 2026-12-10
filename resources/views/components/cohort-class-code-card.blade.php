@props([
    'cohort',
    'routePrefix', // 'faculty.cohorts', 'dean.cohorts', or 'admin.cohorts'
])

<div
    x-data="{
        copied: false,
        copyCode() {
            const code = @js($cohort->class_code ?? '');
            if (!code) return;
            navigator.clipboard?.writeText(code).then(() => {
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            });
        }
    }"
    class="rounded-2xl border border-line bg-surface-2/60 p-4"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">
                Student Class Code
            </p>
            <p class="mt-0.5 text-xs text-ink-muted">
                Share this code so students can join <strong>{{ $cohort->cohort_name }}</strong> on their own.
            </p>
        </div>

        <x-ui.badge :variant="$cohort->class_code_enabled && ! $cohort->archived_at ? 'success' : 'neutral'">
            {{ $cohort->archived_at ? 'Archived' : ($cohort->class_code_enabled ? 'Joining open' : 'Joining locked') }}
        </x-ui.badge>
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-2.5">
        <code class="rounded-xl border border-line-strong bg-surface px-4 py-2 font-mono text-base font-extrabold tracking-widest text-ink select-all">
            {{ $cohort->class_code ?? '—' }}
        </code>

        @if ($cohort->class_code && ! $cohort->archived_at)
            <button
                type="button"
                @click="copyCode()"
                class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-line bg-surface px-3.5 py-2 font-display text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary/40 hover:text-primary active:scale-[0.97] motion-reduce:transition-none"
            >
                <span x-text="copied ? 'Copied!' : 'Copy code'">Copy code</span>
            </button>

            <form method="POST" action="{{ route($routePrefix.'.class-code.toggle', $cohort) }}">
                @csrf
                @method('PATCH')
                <button
                    type="submit"
                    class="inline-flex min-h-[40px] items-center rounded-xl border border-line bg-surface px-3.5 py-2 font-display text-xs font-bold text-ink-muted transition-colors duration-150 ease-out hover:border-line-strong hover:text-ink active:scale-[0.97] motion-reduce:transition-none"
                >
                    {{ $cohort->class_code_enabled ? 'Lock joining' : 'Unlock joining' }}
                </button>
            </form>

            <form
                method="POST"
                action="{{ route($routePrefix.'.class-code.regenerate', $cohort) }}"
                onsubmit="return confirm('Generate a new class code? The old code will stop working immediately.');"
            >
                @csrf
                @method('PATCH')
                <button
                    type="submit"
                    class="inline-flex min-h-[40px] items-center rounded-xl border border-line bg-surface px-3.5 py-2 font-display text-xs font-bold text-ink-muted transition-colors duration-150 ease-out hover:border-warning-strong/40 hover:text-warning-ink active:scale-[0.97] motion-reduce:transition-none"
                >
                    Regenerate
                </button>
            </form>
        @endif
    </div>
</div>
