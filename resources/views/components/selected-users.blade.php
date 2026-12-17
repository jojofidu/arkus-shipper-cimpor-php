{{--
    Who a bulk action applies to: a small table of names and emails. Past the first few users the
    rest is behind a "Show N more" toggle, so a large selection keeps the dialog short.
    Pass a collection of App\Models\User.
--}}
@props(['users', 'visible' => 4])

@php
    $hiddenCount = max($users->count() - $visible, 0);
@endphp

@if ($users->isNotEmpty())
    <div x-data="{ expanded: false }" {{ $attributes->class('flex flex-col gap-2 text-sm') }} data-test="selected-users">
        <ul class="max-h-60 divide-y divide-zinc-100 overflow-y-auto rounded-lg border border-zinc-200">
            @foreach ($users as $user)
                <li
                    class="flex items-center justify-between gap-3 px-3 py-1.5"
                    wire:key="selected-user-{{ $user->id }}"
                    @if ($loop->index >= $visible) x-show="expanded" x-cloak @endif
                >
                    <span class="truncate font-medium text-ink">{{ $user->displayName() }}</span>
                    <span class="truncate text-zinc-500">{{ $user->email }}</span>
                </li>
            @endforeach
        </ul>

        @if ($hiddenCount > 0)
            <button
                type="button"
                x-on:click="expanded = ! expanded"
                x-bind:aria-expanded="expanded"
                class="inline-flex w-fit cursor-pointer items-center gap-1 text-zinc-500 hover:text-ink"
            >
                <span x-text="expanded ? @js(__('Show less')) : @js(trans_choice('{1} Show 1 more|[2,*] Show :count more', $hiddenCount))">
                    {{ trans_choice('{1} Show 1 more|[2,*] Show :count more', $hiddenCount) }}
                </span>
                <flux:icon.chevron-down variant="micro" class="transition-transform" x-bind:class="expanded && 'rotate-180'" />
            </button>
        @endif
    </div>
@endif
