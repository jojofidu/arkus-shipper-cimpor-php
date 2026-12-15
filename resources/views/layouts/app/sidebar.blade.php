<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')

        {{-- Start with the desktop sidebar collapsed to icons; Flux remembers the user's choice afterwards. --}}
        <script>
            try {
                if (localStorage.getItem('flux-sidebar-collapsed-desktop') === null) {
                    localStorage.setItem('flux-sidebar-collapsed-desktop', 'true');
                }
            } catch (e) {}
        </script>
    </head>
    <body class="min-h-screen bg-eggshell text-ink antialiased">
        <flux:sidebar sticky collapsible class="dark border-e border-navy-800 bg-navy-950">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('home') }}" />
                <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-me-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.item icon="user-circle" :href="route('my-account')" :current="request()->routeIs('my-account')">
                    {{ __('My Account') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="clipboard-document-list" :href="route('sofs.index')" :current="request()->routeIs('sofs.*')">
                    {{ __('SOFs') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="users" :href="route('users.index')" :current="request()->routeIs('users.*')">
                    {{ __('Manage Users') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <flux:sidebar.spacer />

            <flux:dropdown position="top" align="start" class="max-lg:hidden">
                <flux:sidebar.profile
                    :name="auth()->user()->displayName()"
                    :initials="auth()->user()->initials()"
                    icon:trailing="chevron-up-down"
                    data-test="sidebar-menu-button"
                />

                <x-user-menu />
            </flux:dropdown>
        </flux:sidebar>

        <flux:header class="dark border-b border-navy-800 bg-navy-950 lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

                <x-user-menu />
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @fluxScripts
    </body>
</html>
