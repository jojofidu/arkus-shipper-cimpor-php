{{-- Dropdown menu for the signed-in user, shared by the desktop sidebar and the mobile header. --}}
<flux:menu>
    <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
        <flux:avatar :name="auth()->user()->displayName()" :initials="auth()->user()->initials()" />

        <div class="grid flex-1 text-start text-sm leading-tight">
            <flux:heading class="truncate">{{ auth()->user()->displayName() }}</flux:heading>
            <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
        </div>
    </div>

    <flux:menu.separator />

    <flux:menu.item :href="route('my-account')" icon="user-circle">
        {{ __('My Account') }}
    </flux:menu.item>

    <form method="POST" action="{{ route('logout') }}" class="w-full">
        @csrf
        <flux:menu.item
            as="button"
            type="submit"
            icon="arrow-right-start-on-rectangle"
            class="w-full cursor-pointer"
            data-test="logout-button"
        >
            {{ __('Sign out') }}
        </flux:menu.item>
    </form>
</flux:menu>
