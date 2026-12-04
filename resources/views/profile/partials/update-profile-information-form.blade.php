<section>
    <header>
        <h2 class="font-display text-lg font-black text-ink">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm leading-relaxed text-ink-muted">
            {{ __("Update your account's display name and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    @if($user->role === 'student')
        <p class="mt-4 text-sm text-ink-muted">Name changes are sent to the Dean. Your official name remains {{ $user->fullName() }} until approval. Email and password updates do not need name approval.</p>
        @if($nameRequest)
            <div class="mt-3 rounded-xl border border-line bg-surface-2 p-4 text-sm text-ink" role="status">
                Name request: {{ ucfirst($nameRequest->status) }}. {{ $nameRequest->requestedFullName() }}
                @if($nameRequest->decision_note)<p class="mt-2">{{ $nameRequest->decision_note }}</p>@endif
            </div>
        @endif
        <p class="mt-3 text-sm text-ink-muted">Day streak: {{ $user->currentStreak() }}. Finish a practice session with at least 10 non-speed-flagged answers and 70% accuracy. Credit is limited to once per Asia/Manila day; a missed day resets the current streak.</p>
    @endif

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="first_name" class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                    {{ __('First Name') }} <span class="text-danger-ink" aria-hidden="true">*</span>
                </x-input-label>
                <x-text-input
                    id="first_name"
                    name="first_name"
                    :aria-invalid="$errors->has('first_name') ? 'true' : 'false'"
                    :aria-describedby="$errors->has('first_name') ? 'first_name-error' : null"
                    type="text"
                    class="ui-field-control mt-1.5"
                    :value="old('first_name', $user->first_name)"
                    required
                    autocomplete="given-name"
                />
                <x-input-error class="mt-2" id="first_name-error" :messages="$errors->get('first_name')" />
            </div>

            <div>
                <x-input-label for="last_name" class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                    {{ __('Last Name') }} <span class="text-danger-ink" aria-hidden="true">*</span>
                </x-input-label>
                <x-text-input
                    id="last_name"
                    name="last_name"
                    :aria-invalid="$errors->has('last_name') ? 'true' : 'false'"
                    :aria-describedby="$errors->has('last_name') ? 'last_name-error' : null"
                    type="text"
                    class="ui-field-control mt-1.5"
                    :value="old('last_name', $user->last_name)"
                    required
                    autocomplete="family-name"
                />
                <x-input-error class="mt-2" id="last_name-error" :messages="$errors->get('last_name')" />
            </div>
        </div>

        <div>
            <x-input-label for="middle_name" :value="__('Middle Name (optional)')" class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted" />
            <x-text-input
                id="middle_name"
                name="middle_name"
                :aria-invalid="$errors->has('middle_name') ? 'true' : 'false'"
                :aria-describedby="$errors->has('middle_name') ? 'middle_name-error' : null"
                type="text"
                class="ui-field-control mt-1.5"
                :value="old('middle_name', $user->middle_name)"
                autocomplete="additional-name"
            />
            <x-input-error class="mt-2" id="middle_name-error" :messages="$errors->get('middle_name')" />
        </div>

        <div>
            <x-input-label for="email" class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                {{ __('Email ') }} <span class="text-danger-ink" aria-hidden="true">*</span>
            </x-input-label>
            <x-text-input
                id="email"
                name="email"
                :aria-invalid="$errors->has('email') ? 'true' : 'false'"
                :aria-describedby="$errors->has('email') ? 'email-error' : null"
                type="email"
                class="ui-field-control mt-1.5"
                :value="old('email', $user->email)"
                required
                autocomplete="username"
            />
            <x-input-error class="mt-2" id="email-error" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                @if ($user->role === 'student')
                    <p class="mt-2 text-sm text-ink-muted">
                        An administrator needs to verify this email address.
                    </p>
                @else
                    <div class="mt-2.5 rounded-xl border border-warning-strong/35 bg-warning-tint/40 p-3 text-xs text-warning-ink">
                        <p>
                            {{ __('Your email address is unverified.') }}

                            <button
                                type="submit"
                                form="send-verification"
                                class="font-extrabold underline underline-offset-4 hover:opacity-80"
                            >
                                {{ __('Click here to re-send the verification email.') }}
                            </button>
                        </p>

                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-1.5 font-bold text-success-ink">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </p>
                        @endif
                    </div>
                @endif
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <button
                type="submit"
                style="--lip: rgb(var(--color-primary-lip));"
                class="btn-press inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-5 text-sm font-black text-white transition-[transform,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
            >
                {{ __('Save Changes') }}
            </button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2400)"
                    role="status"
                    class="rounded-xl border border-success-strong/35 bg-success-tint px-3 py-2 text-xs font-extrabold text-success-ink"
                >
                    {{ __('Saved.') }}
                </p>
            @endif
        </div>
    </form>
</section>
