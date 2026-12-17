<x-rx-auth-layout
    title="Welcome back."
    subtitle="Your next step is waiting."
    headline="A little practice today. More confidence tomorrow."
    description="Pick up your review with targeted practice and a clearer view of your progress."
    bubble="Ready when you are."
>
    @if (session('status'))
        <div
            role="status" aria-live="polite"
            class="mb-5 rounded-xl border border-success-strong/30 bg-success-tint p-4 text-sm font-semibold text-success-ink"
        >
            {{ session('status') }}
        </div>
    @endif

    @php
        $lockoutSeconds = max(0, (int) session('login_lockout_seconds', 0));
    @endphp

    <form
        method="POST"
        action="{{ route('login') }}"
        class="rx-auth-form space-y-5"
        data-lockout-seconds="{{ $lockoutSeconds }}"
        data-locked-email="{{ mb_strtolower(trim((string) old('email', ''))) }}"
        data-throttle-template="{{ __('auth.throttle', ['seconds' => '__SECONDS__', 'minutes' => 1]) }}"
        x-data="{
            busy: false,
            remaining: {{ $lockoutSeconds }},
            unlockAt: 0,
            lockedEmail: '',
            currentEmail: '',
            template: '',
            timer: null,
            visibilityHandler: null,
            get isLocked() {
                return this.remaining > 0 && this.currentEmail === this.lockedEmail;
            },
            init() {
                this.lockedEmail = this.$el.dataset.lockedEmail || '';
                this.currentEmail = this.lockedEmail;
                this.template = this.$el.dataset.throttleTemplate || '';
                if (this.remaining <= 0) return;
                this.unlockAt = Date.now() + this.remaining * 1000;
                this.syncError();
                this.timer = window.setInterval(() => this.tick(), 250);
                this.visibilityHandler = () => this.tick();
                document.addEventListener('visibilitychange', this.visibilityHandler);
            },
            destroy() {
                if (this.timer !== null) {
                    window.clearInterval(this.timer);
                    this.timer = null;
                }
                if (this.visibilityHandler) {
                    document.removeEventListener('visibilitychange', this.visibilityHandler);
                    this.visibilityHandler = null;
                }
            },
            tick() {
                if (this.unlockAt <= 0) return;
                this.remaining = Math.max(0, Math.ceil((this.unlockAt - Date.now()) / 1000));
                this.syncError();
                if (this.remaining === 0) {
                    this.unlockAt = 0;
                    this.destroy();
                }
            },
            syncError() {
                const errorEl = document.getElementById('email-error');
                const inputEl = document.getElementById('email');
                if (! errorEl) return;
                if (this.isLocked) {
                    errorEl.hidden = false;
                    errorEl.textContent = this.template
                        .replace('__SECONDS__ seconds', this.remaining === 1 ? '1 second' : `${this.remaining} seconds`)
                        .replace('__SECONDS__', String(this.remaining));
                    inputEl?.setAttribute('aria-invalid', 'true');
                } else {
                    errorEl.hidden = true;
                    inputEl?.removeAttribute('aria-invalid');
                }
            },
        }"
        x-on:submit="if (isLocked) { $event.preventDefault(); return; } busy = true"
        x-on:pageshow.window="busy = false; tick()"
    >
        @csrf

        <x-auth-field
            id="email"
            :label="__('Student number or email')"
            type="text"
            icon="mail"
            :value="old('email')"
            required
            :autofocus="true"
            autocomplete="username"
            placeholder="22-QC00123 or you@gmail.com"
            x-on:input="currentEmail = $event.target.value.trim().toLowerCase(); if (unlockAt > 0) syncError()"
        />

        <x-auth-field
            id="password"
            :label="__('Password')"
            type="password"
            icon="lock"
            :toggle="true"
            required
            autocomplete="current-password"
            :action-href="Route::has('password.request')
                ? route('password.request')
                : null"
            :action-label="__('Forgot password?')"
            :placeholder="__('Your password')"
        />

        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl px-1">
            <input
                type="checkbox"
                name="remember"
                class="h-5 w-5 rounded border-slate-300 text-primary focus:ring-primary"
            >

            <span class="text-sm text-slate-700">
                {{ __('Keep me signed in on this device') }}
            </span>
        </label>

        <x-auth-button
            :label="__('Sign in')"
            :busy-label="__('Signing in…')"
            disabled-when="isLocked"
            x-bind:style="isLocked && ! busy ? { cursor: 'not-allowed' } : {}"
        >
            <span x-text="isLocked ? `Try again in ${remaining}s` : @js(__('Sign in'))">{{ __('Sign in') }}</span>
        </x-auth-button>
    </form>

    @if (Route::has('register'))
        <p class="rx-auth-switch mt-8 text-center text-sm text-slate-600">
            {{ __('New to CitiRx?') }}

            <a
                href="{{ route('register') }}"
                class="font-bold text-primary-ink underline-offset-4 hover:text-primary-ink hover:underline"
            >
                {{ __('Create an account') }}
            </a>
        </p>
    @endif
</x-rx-auth-layout>
