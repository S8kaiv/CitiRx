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
                <a href="{{ route('legal.terms') }}" class="rounded-lg px-4 py-2 text-xs font-bold transition-opacity duration-150 ease-out hover:opacity-80" style="color: var(--auth-muted); text-decoration: none;">
                    Terms of Service
                </a>
                <span class="rounded-lg px-4 py-2 text-xs font-extrabold" style="background: var(--auth-tint); color: var(--auth-primary);">
                    Privacy Policy
                </span>
            </nav>

            <article class="rounded-2xl border-2 p-6 sm:p-10" style="border-color: var(--auth-line); background: var(--auth-surface);">
                <header class="border-b pb-6" style="border-color: var(--auth-line);">
                    <h1 class="font-display text-2xl font-extrabold tracking-tight sm:text-3xl" style="color: var(--auth-ink);">
                        Privacy Policy
                    </h1>
                    <p class="mt-2 text-xs font-semibold" style="color: var(--auth-muted);">
                        Last updated: {{ date('F Y') }} &middot; Aligned with the Philippine Data Privacy Act of 2012 (RA 10173)
                    </p>
                </header>

                <div class="mt-6 space-y-6 text-sm leading-relaxed" style="color: var(--auth-muted);">
                    <section>
                        <h2 class="font-display text-base font-extrabold" style="color: var(--auth-ink);">1. Information We Collect</h2>
                        <ul class="mt-2 list-disc space-y-1.5 pl-5">
                            <li><strong>Account details:</strong> Full name, email address, student ID (when assigned), cohort membership, and encrypted password.</li>
                            <li><strong>Learning &amp; assessment records:</strong> Diagnostic (Form A), Adaptive Practice, and Mock Board (Form B) answers, scores, response timing, competency mastery, bookmarks, study notes, and streaks.</li>
                            <li><strong>Academic support records:</strong> Faculty/Dean interventions and audited account actions (such as name-change requests or cohort assignments).</li>
                        </ul>
                    </section>

                    <section>
                        <h2 class="font-display text-base font-extrabold" style="color: var(--auth-ink);">2. How We Use Your Information</h2>
                        <ul class="mt-2 list-disc space-y-1.5 pl-5">
                            <li>To deliver adaptive practice, compute estimated board readiness, and generate personalized study recommendations.</li>
                            <li>To send essential transactional emails (account verification and password resets). We do <strong>not</strong> sell your data or send third-party marketing emails.</li>
                            <li>To conduct academic capstone research using aggregated or anonymized statistical analysis (such as pre-test vs. post-test performance).</li>
                        </ul>
                    </section>

                    <section>
                        <h2 class="font-display text-base font-extrabold" style="color: var(--auth-ink);">3. Who Can Access Your Data</h2>
                        <ul class="mt-2 list-disc space-y-1.5 pl-5">
                            <li><strong>You:</strong> Full access to your own scores, readiness report, notes, and profile.</li>
                            <li><strong>Cohort Faculty:</strong> Restricted strictly to students in their assigned cohort to provide academic support.</li>
                            <li><strong>Dean:</strong> Academic oversight of student readiness, interventions, and official name requests.</li>
                            <li><strong>System Administrators:</strong> Technical administration and research analytics, with sensitive actions recorded in an immutable audit log.</li>
                            <li><strong>Cohort Leaderboard:</strong> Uses privacy-conscious display names rather than exposing full personal details publicly.</li>
                        </ul>
                    </section>

                    <section>
                        <h2 class="font-display text-base font-extrabold" style="color: var(--auth-ink);">4. Data Security &amp; Retention</h2>
                        <p class="mt-1.5">
                            Passwords are stored using strong one-way hashing, connections use HTTPS in production, and access is enforced by role-based permissions. Data is retained only as long as needed for active PhLE review and institutional capstone documentation.
                        </p>
                    </section>

                    <section>
                        <h2 class="font-display text-base font-extrabold" style="color: var(--auth-ink);">5. Your Rights (RA 10173)</h2>
                        <p class="mt-1.5">
                            You have the right to access your records, request corrections to your official name or profile, request exclusion/withdrawal from research analytics, or delete your account from your Profile settings (or by contacting a CitiRx administrator).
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
