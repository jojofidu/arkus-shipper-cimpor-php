<x-layouts::app :title="__('My Account')">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl" level="1">{{ __('My Account') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Welcome, :name.', ['name' => auth()->user()->displayName()]) }}</flux:text>
        </div>

        <flux:separator variant="subtle" />
    </div>
</x-layouts::app>
