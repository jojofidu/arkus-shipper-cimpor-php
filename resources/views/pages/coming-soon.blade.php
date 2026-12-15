{{-- Placeholder for menu entries whose page is not built yet. Expects $title (an untranslated string). --}}
<x-layouts::app :title="__($title)">
    <div class="flex flex-col gap-6">
        <flux:heading size="xl" level="1">{{ __($title) }}</flux:heading>

        <div class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-zinc-300 bg-white px-6 py-16 text-center">
            <flux:icon.wrench-screwdriver class="size-8 text-zinc-400" />
            <flux:heading>{{ __('Coming soon') }}</flux:heading>
            <flux:text>{{ __('This page has not been built yet.') }}</flux:text>
        </div>
    </div>
</x-layouts::app>
