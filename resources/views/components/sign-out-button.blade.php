<form method="POST" action="{{ route('logout') }}" {{ $attributes }}>
    @csrf
    <flux:button type="submit" variant="primary" icon="arrow-right-start-on-rectangle" class="w-full" data-test="logout-button">
        {{ __('Sign out') }}
    </flux:button>
</form>
