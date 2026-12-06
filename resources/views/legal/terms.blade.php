<x-guest-layout fullscreen>
    <div class="rx-auth">
        <a class="rx-auth-skip" href="#legal-content">{{ __('Skip to content') }}</a>

        <header class="rx-auth-header">
            <a class="rx-auth-brand" href="{{ url('/') }}" aria-label="CitiRx home">
                <x-application-logo class="h-11 w-11" />
                <span>CitiRx</span>
            </a>

            <div class="rx-auth-tools">
                <a class="rx-auth-home" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
                    {{ auth()->check() ? __('Back to dashboard') : __('Back to sign in') }}
                </a>
                <x-ui.theme-toggle />
            </div>
        </header>

        <main id="legal-content" tabindex="-1" class="mx-auto w-full max-w-3xl flex-1 px-5 py-10 sm:px-8 sm:py-14">
            {{-- Switcher --}}
            <nav aria-label="Legal documents" class="mb-6 inline-flex rounded-xl border p-1" style="border-color: var(--auth-line); background: var(--auth-surface);">
                <span class="rounded-lg px-4 py-2 text-xs font-extrabold" style="background: var(--auth-tint); color: var(--auth-primary);">
                    Terms of Service
                </span>
                <a href="{{ route('legal.privacy') }}" class="rounded-lg px-4 py-2 text-xs font-bold transition-opacity duration-150 ease-out hover:opacity-80" style="color: var(--auth-muted); text-decoration: none;">
                    Privacy Policy
                </a>
            </nav>

            <article class="rounded-2xl border-2 p-6 sm:p-10" style="border-color: var(--auth-line); background: var(--auth-surface);">
                <header class="border-b pb-6" style="border-color: var(--auth-line);">
                    <h1 class="font-display text-2xl font-extrabold tracking-tight sm:text-3xl" style="color: var(--auth-ink);">
                        Terms of Service
                    </h1>
                    <p class="mt-2 text-xs font-semibold" style="color: var(--auth-muted);">
                        Last updated: {{ date('F Y') }} &middot; CitiRx Academic Review Platform
                    </p>
                </header>

                <div class="mt-6 space-y-6 text-sm leading-relaxed" style="color: var(--auth-muted);">
                    <section>
                        <h2 class="font-display text-base font-extrabold" style="color: var(--auth-ink);">1. Purpose of CitiRx</h2>
                        <p class="mt-1.5">
                            CitiRx is an academic web platform created to support Pharmacy Licensure Examination (PhLE) preparation and capstone research. By creating an account or using CitiRx, you agree to these Terms of Service and our <a href="{{ route('legal.privacy') }}" style="color: var(--auth-primary); font-weight: 700;">Privacy Policy</a>.
                        </p>
                    </section>

                    <section>
                        <h2 class="font-display text-base font-extrabold" style="color: var(--auth-ink);">2. Academic &amp; PRC Licensure Disclaimer</h2>
                        <p class="mt-1.5">
                            Estimated board-readiness scores, competency mastery percentages, and study recommendations are internal learning indicators designed to guide your review. They are <strong>not</strong> official Professional Regulation Commission (PRC) determinations and do not guarantee passing the PhLE.
                        </p>
                    </section>

                    <section>
                        <h2 class="font-display text-base font-extrabold" style="color: var(--auth-ink);">3. Your Account &amp; Official Identity</h2>
                        <p class="mt-1.5">
                            You must register using your real name and a valid email address you control. Keep your password confidential and do not share your account with others. Official student name changes require review and approval by the Dean.
                        </p>
                    </section>

                    <section>
                        <h2 class="font-display text-base font-extrabold" style="color: var(--auth-ink);">4. Assessment Integrity &amp; Acceptable Use</h2>
                        <p class="mt-1.5">To preserve fair review and valid academic research, you agree <strong>not</strong> to:</p>
                        <ul class="mt-2 list-disc space-y-1.5 pl-5">
                            <li>Copy, screenshot, record, or redistribute Diagnostic (Form A), Mock Board (Form B), or review question content outside CitiRx.</li>
                            <li>Attempt to bypass assessment timers, session locks, or access controls, or automate answers with scripts or bots.</li>
                            <li>Impersonate another student, faculty member, dean, or administrator.</li>
                        </ul>
                    </section>

                    <section>
                        <h2 class="font-display text-base font-extrabold" style="color: var(--auth-ink);">5. Platform Availability &amp; Changes</h2>
                        <p class="mt-1.5">
                            As an academic capstone platform, CitiRx is provided on an “as-is” basis. Administrators may update features, schedule maintenance, or suspend accounts that violate assessment integrity or institutional policies.
                        </p>
                    </section>

                    <section>
                        <h2 class="font-display text-base font-extrabold" style="color: var(--auth-ink);">6. Questions</h2>
                        <p class="mt-1.5">
                            For questions about these terms or your account, please contact your cohort faculty advisor or the CitiRx system administrator.
                        </p>
                    </section>
                </div>
            </article>
        </main>

        <footer class="rx-auth-footer">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p>&copy; {{ date('Y') }} CitiRx. Built for pharmacy learners.</p>
                <div class="flex items-center gap-4">
                    <a href="{{ route('legal.terms') }}" style="color: var(--auth-muted);">Terms of Service</a>
                    <a href="{{ route('legal.privacy') }}" style="color: var(--auth-muted);">Privacy Policy</a>
                </div>
            </div>
        </footer>
    </div>
</x-guest-layout>
