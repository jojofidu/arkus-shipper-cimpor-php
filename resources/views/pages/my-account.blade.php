@php($user = auth()->user())
@php($provider = $user->authProvider())

<x-layouts::app :title="__('My Account')">
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
        <flux:heading size="xl" level="1">{{ __('My Account') }}</flux:heading>

        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white">
            <div class="flex items-center gap-4 p-6">
                <flux:avatar size="lg" :name="$user->displayName()" :initials="$user->initials()" />

                <div class="min-w-0">
                    <flux:heading size="lg" class="truncate">{{ $user->displayName() }}</flux:heading>

                    <div class="mt-1 inline-flex items-center gap-2 rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-sm text-zinc-700" data-test="sign-in-provider">
                        @if ($provider)
                            <x-provider-logo :provider="$provider" class="size-3.5" />
                            {{ __('Signed in with :provider', ['provider' => $provider->label()]) }}
                        @else
                            <flux:icon.wrench-screwdriver variant="micro" class="text-zinc-500" />
                            {{ __('Development sign-in') }}
                        @endif
                    </div>
                </div>
            </div>

            <dl class="divide-y divide-zinc-100 border-t border-zinc-100">
                @foreach ([
                    ['icon' => 'user', 'label' => __('Name'), 'value' => $user->name],
                    ['icon' => 'envelope', 'label' => __('Email'), 'value' => $user->email],
                    ['icon' => 'phone', 'label' => __('Phone'), 'value' => $user->phone],
                    ...($user->userRole() === \App\Enums\UserRole::ShipperAgent
                        ? [['icon' => 'building-office', 'label' => __('Company'), 'value' => $user->shipperCompany?->name]]
                        : []),
                ] as $detail)
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-4">
                        <dt class="flex items-center gap-2 text-sm font-medium text-zinc-500">
                            <flux:icon :icon="$detail['icon']" variant="mini" class="text-zinc-400" />
                            {{ $detail['label'] }}
                        </dt>
                        <dd class="text-sm break-words sm:col-span-2 {{ filled($detail['value']) ? 'text-ink' : 'text-zinc-400 italic' }}">
                            {{ $detail['value'] ?? __('Not provided') }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>

        @if ($provider)
            <flux:text size="sm" class="text-center">
                {{ __('These details come from your :provider account and are updated each time you sign in.', ['provider' => $provider->label()]) }}
            </flux:text>
        @endif
    </div>
</x-layouts::app>
