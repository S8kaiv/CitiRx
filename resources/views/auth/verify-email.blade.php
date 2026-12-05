<x-rx-auth-layout
    :title="__('Check your inbox.')"
    :subtitle="__('One quick click and you are ready to start reviewing.')"
    :headline="__('Almost there. Let’s confirm it’s really you.')"
    :description="__('Verifying your email keeps your study progress, diagnostic results, and password recovery safe.')"
    :bubble="__('Check your inbox!')"
>
    @if (session('status') === 'verification-link-sent')
        <div
            role="status"
            aria-live="polite"
            class="mb-5 rounded-xl border px-4 py-3.5 text-sm font-semibold leading-relaxed"
        >
            {{ __('A fresh verification link is on its way. Check your inbox or spam folder.') }}
        </div>
    @endif

    {{-- Recipient Address Card (auto-redirects once verified on any device) --}}
    <div
        x-data
        x-init="
            const timer = setInterval(async () => {
                if (document.hidden) return;
                try {
                    const res = await fetch('{{ route('verification.notice') }}', { credentials: 'same-origin' });
                    if (res.redirected && !res.url.includes('/verify-email')) {
                        clearInterval(timer);
                        window.location.href = res.url;
                    }
                } catch {}
            }, 5000);
        "
        class="mb-5 flex items-center gap-3.5 rounded-2xl border-2 px-4 py-3.5"
        style="border-color: var(--auth-line); background: var(--auth-surface);"
    >
        <span
            aria-hidden="true"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
            style="background: var(--auth-tint); color: var(--auth-primary);"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="4" width="20" height="16" rx="2" />
                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
            </svg>
        </span>

        <div class="min-w-0 flex-1">
            <span
                class="block text-[11px] font-bold uppercase tracking-wider"
                style="color: var(--auth-muted);"
            >
                {{ __('Verification link sent to') }}
            </span>
            <p
                class="mt-0.5 truncate text-sm font-bold"
                style="color: var(--auth-ink);"
                title="{{ auth()->user()->email }}"
            >
                {{ auth()->user()->email }}
            </p>
        </div>
    </div>

    {{-- 3-Step Micro Guide --}}
    <ol
        class="mb-6 space-y-2.5 text-sm"
        style="color: var(--auth-muted);"
    >
        <li class="flex items-start gap-2.5">
            <span
                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-extrabold"
                style="background: var(--auth-tint); color: var(--auth-primary);"
            >
                1
            </span>
            <span>
                {{ __('Open the email from') }}
                <strong style="color: var(--auth-ink);">CitiRx</strong>
                {{ __('in your inbox.') }}
            </span>
        </li>
        <li class="flex items-start gap-2.5">
            <span
                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-extrabold"
                style="background: var(--auth-tint); color: var(--auth-primary);"
            >
                2
            </span>
            <span>
                {{ __('Click') }}
                <strong style="color: var(--auth-ink);">{{ __('Verify Email Address') }}</strong>
                {{ __('inside the message.') }}
            </span>
        </li>
        <li class="flex items-start gap-2.5">
            <span
                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-extrabold"
                style="background: var(--auth-tint); color: var(--auth-primary);"
            >
                3
            </span>
            <span>{{ __('You’ll be taken straight into your CitiRx dashboard.') }}</span>
        </li>
    </ol>

    {{-- Primary Action: Resend Link --}}
    <form
        method="POST"
        action="{{ route('verification.send') }}"
        class="rx-auth-form"
        x-data="{ busy: false }"
        x-on:submit="busy = true"
        x-on:pageshow.window="busy = false"
    >
        @csrf
        <x-auth-button
            :label="__('Resend verification email')"
            :busy-label="__('Sending verification email…')"
        />
    </form>

    {{-- Quiet Help Note --}}
    <p
        class="mt-4 text-center text-xs leading-relaxed"
        style="color: var(--auth-muted);"
    >
        {{ __('Still don’t see it after a minute? Check your Spam or Promotions folder, or ask a CitiRx admin to verify your account.') }}
    </p>

    {{-- Secondary Action: Sign Out --}}
    <div
        class="mt-6 flex items-center justify-center gap-1.5 border-t pt-5 text-sm"
        style="border-color: var(--auth-line); color: var(--auth-muted);"
    >
        <span>{{ __('Wrong email or switching accounts?') }}</span>
        <form method="POST" action="{{ route('logout') }}" class="inline">
            @csrf
            <button
                type="submit"
                class="inline-flex min-h-[44px] items-center px-1.5 font-bold underline-offset-4 transition-opacity duration-150 ease-out hover:underline active:scale-[0.97] motion-reduce:transition-none"
                style="color: var(--auth-primary);"
            >
                {{ __('Log out') }}
            </button>
        </form>
    </div>
</x-rx-auth-layout>
