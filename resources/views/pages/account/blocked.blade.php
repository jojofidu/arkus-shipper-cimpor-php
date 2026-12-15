<x-layouts::auth :title="__('Access blocked')" wide>
    <div class="flex flex-col items-center gap-3 text-center">
        <span class="flex size-12 items-center justify-center rounded-full bg-red-100 text-red-700">
            <flux:icon.no-symbol class="size-6" />
        </span>

        <flux:heading size="lg">{{ __('Your access has been blocked') }}</flux:heading>

        <flux:text>{{ __('An administrator has blocked access to Arkus for this account.') }}</flux:text>

        <flux:text>{{ __('If you think this is a mistake, please contact your administrator.') }}</flux:text>
    </div>

    <x-sign-out-button />
</x-layouts::auth>
