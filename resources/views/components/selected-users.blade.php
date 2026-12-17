{{-- The users a bulk action will apply to, shown in its confirmation dialog. Pass a collection of App\Models\User. --}}
@props(['users'])

<div {{ $attributes->class('max-h-40 overflow-y-auto rounded-lg border border-zinc-200 bg-zinc-50') }} data-test="selected-users">
    <ul class="divide-y divide-zinc-200">
        @foreach ($users as $user)
            <li class="flex items-center justify-between gap-3 px-3 py-2 text-sm" wire:key="selected-user-{{ $user->id }}">
                <span class="truncate font-medium text-ink">{{ $user->displayName() }}</span>
                <span class="truncate text-zinc-500">{{ $user->email }}</span>
            </li>
        @endforeach
    </ul>
</div>
