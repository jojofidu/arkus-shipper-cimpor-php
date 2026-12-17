{{--
    A text filter that holds several terms as removable chips; a row matches when it contains any of them.
    What is being typed already filters the list; Enter turns it into a chip.
    Props: label, filter (the Livewire array property: names, emails or phones), draft (the property bound
    to the input), terms (the filter property's value), placeholder.
--}}
@props(['label', 'filter', 'draft', 'terms' => [], 'placeholder' => null])

<flux:field {{ $attributes }}>
    <flux:label>{{ $label }}</flux:label>

    <flux:input
        size="sm"
        icon="magnifying-glass"
        wire:model.live.debounce.400ms="{{ $draft }}"
        wire:keydown.enter.prevent="addTerm('{{ $filter }}')"
        :placeholder="$placeholder ?? __('Type, then Enter to add')"
    />

    @if (collect($terms)->filter(fn ($term) => is_string($term))->isNotEmpty())
        <div class="flex flex-wrap gap-1" data-test="{{ $filter }}-terms">
            @foreach ($terms as $index => $term)
                @if (is_string($term))
                    <flux:badge size="sm" wire:key="{{ $filter }}-term-{{ $index }}-{{ md5($term) }}">
                        {{ $term }}
                        <flux:badge.close wire:click="removeTerm('{{ $filter }}', {{ $index }})" :aria-label="__('Remove :term', ['term' => $term])" />
                    </flux:badge>
                @endif
            @endforeach
        </div>
    @endif
</flux:field>
