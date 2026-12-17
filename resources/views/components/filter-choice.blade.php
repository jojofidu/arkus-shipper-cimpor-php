{{--
    A filter where several values can be chosen; a row matches when it has any of them.
    Props: label, model (the Livewire array property), options (value => label), selected (the property's value).
--}}
@props(['label', 'model', 'options', 'selected' => []])

@php
    $selectedValues = collect($selected)->filter(fn ($value) => is_scalar($value))->map(fn ($value) => (string) $value)->all();
    $chosenLabels = collect($options)->filter(fn ($optionLabel, $value) => in_array((string) $value, $selectedValues, true))->values();

    $summary = match (true) {
        $chosenLabels->isEmpty() => __('Any'),
        $chosenLabels->count() <= 2 => $chosenLabels->join(', '),
        default => __(':count selected', ['count' => $chosenLabels->count()]),
    };
@endphp

<flux:field {{ $attributes }}>
    <flux:label>{{ $label }}</flux:label>

    <flux:dropdown position="bottom" align="start">
        <flux:button size="sm" icon:trailing="chevron-down" class="w-full justify-between! font-normal! {{ $chosenLabels->isEmpty() ? 'text-zinc-500!' : '' }}">
            <span class="truncate">{{ $summary }}</span>
        </flux:button>

        <flux:menu keep-open class="max-h-72 overflow-y-auto">
            <flux:menu.checkbox.group wire:model.live="{{ $model }}">
                @foreach ($options as $value => $optionLabel)
                    <flux:menu.checkbox value="{{ $value }}" wire:key="{{ $model }}-option-{{ $value }}">{{ $optionLabel }}</flux:menu.checkbox>
                @endforeach
            </flux:menu.checkbox.group>
        </flux:menu>
    </flux:dropdown>
</flux:field>
