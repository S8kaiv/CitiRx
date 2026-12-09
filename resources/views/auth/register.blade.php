<x-rx-auth-layout
    title="Make room for your next chapter."
    subtitle="Create your CitiRx account. We'll send a verification link to your email so you can start reviewing."
    headline="Big goals. Small steps. Your pace."
    description="Start with a diagnostic, focus on the topics that need you, and build a review habit that lasts."
    bubble="Let’s take the first step."
>
    @php
        $visibleFields = [
            'student_id',
            'first_name',
            'middle_name',
            'last_name',
            'email',
            'password',
            'password_confirmation',
            'class_code',
            'terms',
        ];

        $otherErrors = collect($errors->keys())
            ->diff($visibleFields);
    @endphp

    @if ($otherErrors->isNotEmpty())
        <div
            role="alert" data-auth-alert
            class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800"
        >
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($otherErrors as $key)
                    <li>{{ $errors->first($key) }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('register') }}"
        class="rx-auth-form space-y-5"
        x-data="{ busy: false }"
        x-on:submit="busy = true"
        x-on:pageshow.window="busy = false"
    >
        @csrf

        <x-auth-field
            id="student_id"
            :label="__('Student number')"
            :value="old('student_id')"
            maxlength="10"
            required
            :autofocus="true"
            autocomplete="off"
            pattern="[0-9]{2}-[Qq][Cc][0-9]{5}"
            :hint="__('Format: YY-QCNNNNN (for example, 22-QC00123). Each student number can only have one account.')"
            placeholder="22-QC00123"
            x-on:input="$el.value = $el.value.toUpperCase()"
        />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-auth-field
                id="first_name"
                :label="__('First name')"
                :value="old('first_name')"
                maxlength="100"
                required
                autocomplete="given-name"
                placeholder="Juan"
                x-on:input="$el.value = $el.value.replace(/[0-9]/g, '')"
            />

            <x-auth-field
                id="middle_name"
                :label="__('Middle name')"
                :hint="__('Optional')"
                :value="old('middle_name')"
                maxlength="100"
                autocomplete="additional-name"
                placeholder="Santos"
                x-on:input="$el.value = $el.value.replace(/[0-9]/g, '')"
            />
        </div>

        <x-auth-field
            id="last_name"
            :label="__('Last name')"
            :value="old('last_name')"
            maxlength="100"
            required
            autocomplete="family-name"
            placeholder="Dela Cruz"
            x-on:input="$el.value = $el.value.replace(/[0-9]/g, '')"
        />

        <x-auth-field
            id="email"
            :label="__('Email address')"
            type="email"
            icon="mail"
            :value="old('email')"
            :hint="__('Use an address you can access. Temporary and disposable email services are not accepted.')"
            required
            autocomplete="email"
            placeholder="you@gmail.com"
        />

        <x-auth-field
            id="password"
            :label="__('Password')"
            type="password"
            icon="lock"
            :toggle="true"
            required
            autocomplete="new-password"
            :hint="__('Use at least 8 characters.')"
            minlength="8"
            :placeholder="__('Create a password')"
        />

        <x-auth-field
            id="password_confirmation"
            :label="__('Confirm password')"
            type="password"
            icon="shield"
            :toggle="true"
            required
            autocomplete="new-password"
            :placeholder="__('Confirm your password')"
        />

        <x-auth-field
            id="class_code"
            :label="__('Cohort class code')"
            :hint="__('Optional. Enter the code shared by your faculty or dean (for example, RX-7K4M-9P). You can also join later from your dashboard.')"
            :value="old('class_code')"
            maxlength="16"
            autocomplete="off"
            placeholder="RX-7K4M-9P"
            x-on:input="$el.value = $el.value.toUpperCase()"
        />
        <div class="space-y-1.5">
            <label for="terms" class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl px-1 pt-1">
                <input
                    id="terms"
                    type="checkbox"
                    name="terms"
                    value="1"
                    @checked(old('terms'))
                    required
                    aria-invalid="{{ $errors->has('terms') ? 'true' : 'false' }}"
                    class="mt-0.5 h-5 w-5 shrink-0 rounded"
                >
                <span class="text-xs leading-relaxed text-slate-600">
                    {{ __('I agree to the') }}
                    <a
                        href="{{ route('legal.terms') }}"
                        target="_blank"
                        rel="noopener"
                        class="font-bold underline-offset-4 hover:underline"
                    >
                        {{ __('Terms of Service') }}
                    </a>
                    {{ __('and') }}
                    <a
                        href="{{ route('legal.privacy') }}"
                        target="_blank"
                        rel="noopener"
                        class="font-bold underline-offset-4 hover:underline"
                    >
                        {{ __('Privacy Policy') }}
                    </a>.
                </span>
            </label>

            @error('terms')
                <p class="px-1 text-xs font-semibold text-danger-ink" role="alert">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <x-auth-button
            :label="__('Create account')"
            :busy-label="__('Creating account…')"
        />
    </form>

    <p class="rx-auth-switch mt-8 text-center text-sm text-slate-600">
        {{ __('Already have an account?') }}

        <a
            href="{{ route('login') }}"
            class="font-bold text-primary underline-offset-4 hover:text-primary-lip hover:underline"
        >
            {{ __('Sign in') }}
        </a>
    </p>
</x-rx-auth-layout>
