@props([
    'sidebar' => false,
])

@if ($sidebar)
    <flux:sidebar.brand :name="config('app.name', 'Arkus')" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-md bg-white/10 text-white">
            <x-app-logo-icon class="size-5" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <a {{ $attributes->class('flex flex-col items-center gap-3') }}>
        <span class="flex size-12 items-center justify-center rounded-xl bg-navy-950 text-white shadow-sm">
            <x-app-logo-icon class="size-7" />
        </span>
        <span class="text-xl font-semibold tracking-tight text-ink">{{ config('app.name', 'Arkus') }}</span>
    </a>
@endif
