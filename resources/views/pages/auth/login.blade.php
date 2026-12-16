<x-layouts::auth :title="__('Sign in')">
    <div class="flex flex-col gap-1 text-center">
        <flux:heading size="lg">{{ __('Sign in to Arkus') }}</flux:heading>
        <flux:text>{{ __('Use your company Microsoft or Google account.') }}</flux:text>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('status')" />
    @endif

    @if (session('error'))
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="session('error')" data-test="sign-in-error" />
    @endif

    @php($microsoftEnabled = \App\Enums\AuthProvider::Microsoft->isConfigured())
    @php($googleEnabled = \App\Enums\AuthProvider::Google->isConfigured())

    <div class="flex flex-col gap-3">
        <flux:button
            :href="$microsoftEnabled ? route('auth.redirect', 'microsoft') : null"
            :disabled="! $microsoftEnabled"
            class="w-full"
            data-test="microsoft-sign-in"
        >
            <x-slot name="icon">
                <svg class="size-4" viewBox="0 0 21 21" aria-hidden="true">
                    <rect x="1" y="1" width="9" height="9" fill="#f25022" />
                    <rect x="11" y="1" width="9" height="9" fill="#7fba00" />
                    <rect x="1" y="11" width="9" height="9" fill="#00a4ef" />
                    <rect x="11" y="11" width="9" height="9" fill="#ffb900" />
                </svg>
            </x-slot>
            {{ __('Continue with Microsoft') }}
        </flux:button>

        <flux:button
            :href="$googleEnabled ? route('auth.redirect', 'google') : null"
            :disabled="! $googleEnabled"
            class="w-full"
            data-test="google-sign-in"
        >
            <x-slot name="icon">
                <svg class="size-4" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z" />
                    <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z" />
                    <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z" />
                    <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z" />
                </svg>
            </x-slot>
            {{ __('Continue with Google') }}
        </flux:button>

        @unless ($microsoftEnabled && $googleEnabled)
            <flux:text size="sm" class="text-center">{{ __('Some sign-in options are not configured yet.') }}</flux:text>
        @endunless
    </div>

    @if (app()->isLocal())
        <div class="flex flex-col gap-3 rounded-lg border border-dashed border-amber-400 bg-amber-50 p-4" data-test="dev-login">
            <div>
                <flux:heading size="sm">{{ __('Development sign-in') }}</flux:heading>
                <flux:text size="sm">{{ __('Only shown locally. Signs in as a test user with the chosen status.') }}</flux:text>
            </div>

            <form method="POST" action="{{ route('dev.login') }}" class="grid grid-cols-3 gap-2">
                @csrf
                @foreach (\App\Enums\UserStatus::cases() as $status)
                    <flux:button type="submit" name="status" value="{{ $status->value }}" size="sm">
                        {{ ucfirst(strtolower($status->value)) }}
                    </flux:button>
                @endforeach
            </form>
        </div>
    @endif
</x-layouts::auth>
