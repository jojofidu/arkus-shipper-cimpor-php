<x-layouts::auth :title="__('Awaiting approval')" wide>
    <div class="flex flex-col items-center gap-3 text-center">
        <span class="flex size-12 items-center justify-center rounded-full bg-amber-100 text-amber-700">
            <flux:icon.clock class="size-6" />
        </span>

        <flux:heading size="lg">{{ __('Your account is awaiting approval') }}</flux:heading>

        <flux:text>
            {{ __('You are signed in as :name, but an administrator still needs to activate your account before you can use Arkus.', ['name' => auth()->user()->email ?? auth()->user()->displayName()]) }}
        </flux:text>

        <flux:text>{{ __('Please contact your administrator to request access.') }}</flux:text>
    </div>

    <x-sign-out-button />
</x-layouts::auth>
