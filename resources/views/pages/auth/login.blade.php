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
                <x-provider-logo :provider="\App\Enums\AuthProvider::Microsoft" />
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
                <x-provider-logo :provider="\App\Enums\AuthProvider::Google" />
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
                <flux:text size="sm">{{ __('Only shown locally. Signs in as a test user with the chosen status (and role, for active users).') }}</flux:text>
            </div>

            <div class="grid grid-cols-3 gap-2">
                @foreach (\App\Enums\UserStatus::cases() as $status)
                    <form method="POST" action="{{ route('dev.login') }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $status->value }}" />

                        @if ($status === \App\Enums\UserStatus::Active)
                            <flux:dropdown position="bottom" align="center">
                                <flux:button size="sm" icon:trailing="chevron-down" class="w-full" data-test="dev-login-active">
                                    {{ $status->label() }}
                                </flux:button>

                                <flux:menu>
                                    <flux:menu.heading>{{ __('Sign in as') }}</flux:menu.heading>
                                    {{-- flux:menu.item swallows the "value" attribute, so the role travels in the form action URL. --}}
                                    @foreach (\App\Enums\UserRole::cases() as $role)
                                        <flux:menu.item as="button" type="submit" formaction="{{ route('dev.login', ['role' => $role->value]) }}" class="w-full cursor-pointer" data-test="dev-login-role">
                                            {{ $role->label() }}
                                        </flux:menu.item>
                                    @endforeach
                                </flux:menu>
                            </flux:dropdown>
                        @else
                            <flux:button type="submit" size="sm" class="w-full">{{ $status->label() }}</flux:button>
                        @endif
                    </form>
                @endforeach
            </div>

            @if ($errors->any())
                <flux:text size="sm" class="text-red-600" data-test="dev-login-error">{{ $errors->first() }}</flux:text>
            @endif
        </div>
    @endif
</x-layouts::auth>
