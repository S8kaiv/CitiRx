@props([
    'title',
    'subtitle' => null,
])

<x-guest-layout fullscreen>
    <div class="rx-auth">
        <a class="rx-auth-skip" href="#auth-content">{{ __('Skip to form') }}</a>

        <header class="rx-auth-header">
            <a class="rx-auth-brand" href="{{ url('/') }}" aria-label="CitiRx home">
                <x-application-logo class="h-11 w-11" />
                <span>CitiRx</span>
            </a>

            <div class="rx-auth-tools">
                <a class="rx-auth-home" href="{{ route('login') }}">{{ __('Back to sign in') }}</a>
                <x-ui.theme-toggle />
            </div>
        </header>

        <main
            id="auth-content"
            tabindex="-1"
            class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6"
        >
            <div class="w-full max-w-md">
                <section
                    aria-labelledby="auth-card-heading"
                    class="rounded-2xl border-2 p-6 shadow-lg shadow-black/5 sm:p-8"
                    style="border-color: var(--auth-line); background: var(--auth-surface);"
                >
                    <header class="mb-6">
                        <h1
                            id="auth-card-heading"
                            class="font-display text-2xl font-extrabold tracking-tight sm:text-3xl"
                            style="color: var(--auth-ink);"
                        >
                            {{ $title }}
                        </h1>

                        @if ($subtitle)
                            <p
                                class="mt-2 text-sm leading-relaxed"
                                style="color: var(--auth-muted);"
                            >
                                {{ $subtitle }}
                            </p>
                        @endif
                    </header>

                    <div class="rx-auth-form">
                        {{ $slot }}
                    </div>
                </section>
            </div>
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
