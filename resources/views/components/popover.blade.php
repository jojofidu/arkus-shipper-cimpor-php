{{--
    A small floating panel anchored under its trigger (Alpine + the anchor plugin bundled with Livewire).
    Closes on Escape or a click outside. Props: open (start opened), align (start or end), panel-class.
    Slots: trigger, and the panel content as the default slot.
--}}
@props(['open' => false, 'align' => 'start', 'panelClass' => 'w-72'])

<div
    x-data="{ open: @js($open) }"
    x-on:keydown.escape.window="open = false"
    {{ $attributes->class('relative') }}
>
    <div x-ref="trigger" x-on:click="open = ! open">
        {{ $trigger }}
    </div>

    <div
        x-ref="panel"
        x-show="open"
        x-cloak
        x-anchor.bottom-{{ $align }}.offset.6="$refs.trigger"
        x-on:click.outside="if (! $refs.trigger.contains($event.target)) open = false"
        x-effect="if (open) $nextTick(() => $refs.panel.querySelector('input:not([type=checkbox]), textarea')?.focus())"
        x-transition.opacity.duration.100ms
        class="z-40 rounded-lg border border-zinc-200 bg-white p-3 shadow-lg {{ $panelClass }}"
    >
        {{ $slot }}
    </div>
</div>
