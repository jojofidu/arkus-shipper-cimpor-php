<x-layouts::error code="419" icon="clock" :title="__('Session expired')" :message="__('Your session expired, so the last action was not completed. Please sign in again and retry.')">
    <flux:button :href="route('login')" icon="arrow-right-end-on-rectangle">{{ __('Sign in') }}</flux:button>
</x-layouts::error>
