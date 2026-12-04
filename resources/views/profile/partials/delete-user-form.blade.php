<section
    class="space-y-4"
    aria-labelledby="account-deactivation-heading"
>
    <header>
        <h2
            id="account-deactivation-heading"
            class="font-display text-lg font-black text-danger-ink"
        >
            {{ __('Deactivate Account') }}
        </h2>

        <p
            id="account-deactivation-warning"
            class="mt-1 text-sm leading-relaxed text-ink-muted"
        >
            {{ __('Deactivating your account signs you out and prevents further access. CitiRx may retain assessment, research, and audit records when they are required for data integrity or institutional requirements.') }}
        </p>
    </header>

    <button
        type="button"
        x-on:click.prevent="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'confirm-user-deletion' }))"
        aria-describedby="account-deactivation-warning"
        class="btn-press inline-flex min-h-11 items-center justify-center rounded-xl bg-rose-600 px-5 text-sm font-black text-white transition-[transform,background-color] duration-150 ease-out hover:bg-rose-700 active:scale-[0.97] motion-reduce:transition-none"
        style="--lip: #9f1239;"
    >
        {{ __('Deactivate Account') }}
    </button>

    <x-modal
        name="confirm-user-deletion"
        :show="$errors->userDeletion->isNotEmpty()"
        labelledby="confirm-user-deletion-title"
        describedby="confirm-user-deletion-description"
        focusable
    >
        <form
            method="POST"
            action="{{ route('profile.destroy') }}"
            class="space-y-5 bg-surface p-6 text-ink"
        >
            @csrf
            @method('DELETE')

            <h2 id="confirm-user-deletion-title" class="font-display text-lg font-black text-ink">
                {{ __('Are you sure you want to deactivate your account?') }}
            </h2>

            <p id="confirm-user-deletion-description" class="text-sm leading-relaxed text-ink-muted">
                {{ __('You will be signed out and will no longer be able to access this account. Enter your password to confirm the deactivation request.') }}
            </p>

            <div>
                <x-input-label
                    for="password"
                    :value="__('Current Password')"
                    class="block text-xs font-extrabold uppercase tracking-wider text-ink-muted"
                />

                <x-text-input
                    id="password"
                    name="password"
                    :aria-invalid="$errors->userDeletion->has('password') ? 'true' : 'false'"
                    :aria-describedby="$errors->userDeletion->has('password') ? 'deactivation-password-error' : null"
                    type="password"
                    class="ui-field-control mt-1.5 sm:w-3/4"
                    placeholder="{{ __('Current Password') }}"
                    autocomplete="current-password"
                    required
                />

                <x-input-error
                    id="deactivation-password-error"
                    :messages="$errors->userDeletion->get('password')"
                    class="mt-2"
                />
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'confirm-user-deletion' }))"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-5 text-sm font-bold text-ink transition-[transform,background-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                >
                    {{ __('Cancel') }}
                </button>

                <button
                    type="submit"
                    class="btn-press inline-flex min-h-11 items-center justify-center rounded-xl bg-rose-600 px-5 text-sm font-black text-white transition-[transform,background-color] duration-150 ease-out hover:bg-rose-700 active:scale-[0.97] motion-reduce:transition-none"
                    style="--lip: #9f1239;"
                >
                    {{ __('Deactivate Account') }}
                </button>
            </div>
        </form>
    </x-modal>
</section>
