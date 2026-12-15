<x-layouts::error code="401" icon="lock-closed" :title="__('Sign-in required')" :message="__('You need to sign in to see this page.')">
    <flux:button :href="route('login')" icon="arrow-right-end-on-rectangle">{{ __('Sign in') }}</flux:button>
</x-layouts::error>
