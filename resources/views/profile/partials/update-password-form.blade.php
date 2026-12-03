<section>
    <header>
        <h2 class="font-display text-lg font-black text-ink">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-1 text-sm leading-relaxed text-ink-muted">
            {{ __('Use a strong, unique password you do not use on any other site.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" :value="__('Current Password')" class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted" />
            <x-text-input
                id="update_password_current_password"
                name="current_password"
                :aria-invalid="$errors->updatePassword->has('current_password') ? 'true' : 'false'"
                :aria-describedby="$errors->updatePassword->has('current_password') ? 'update_password_current_password-error' : null"
                type="password"
                class="ui-field-control mt-1.5"
                autocomplete="current-password"
            />
            <x-input-error id="update_password_current_password-error" :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="update_password_password" :value="__('New Password')" class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted" />
                <x-text-input
                    id="update_password_password"
                    name="password"
                    :aria-invalid="$errors->updatePassword->has('password') ? 'true' : 'false'"
                    :aria-describedby="$errors->updatePassword->has('password') ? 'update_password_password-error' : null"
                    type="password"
                    class="ui-field-control mt-1.5"
                    autocomplete="new-password"
                />
                <x-input-error id="update_password_password-error" :messages="$errors->updatePassword->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="update_password_password_confirmation" :value="__('Confirm Password')" class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted" />
                <x-text-input
                    id="update_password_password_confirmation"
                    name="password_confirmation"
                    :aria-invalid="$errors->updatePassword->has('password_confirmation') ? 'true' : 'false'"
                    :aria-describedby="$errors->updatePassword->has('password_confirmation') ? 'update_password_password_confirmation-error' : null"
                    type="password"
                    class="ui-field-control mt-1.5"
                    autocomplete="new-password"
                />
                <x-input-error id="update_password_password_confirmation-error" :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <button
                type="submit"
                style="--lip: rgb(var(--color-primary-lip));"
                class="btn-press inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-5 text-sm font-black text-white transition-[transform,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
            >
                {{ __('Update Password') }}
            </button>

            @if (session('status') === 'password-updated')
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
