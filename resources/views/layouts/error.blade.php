@props([
    'code',
    'title',
    'message',
    'icon' => 'exclamation-triangle',
])

{{-- Standalone layout for HTTP error pages: it must not depend on the signed-in user or the session. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title])
    </head>
    <body class="min-h-screen bg-eggshell text-ink antialiased">
        <main class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 text-center">
            <span class="flex size-14 items-center justify-center rounded-full bg-navy-950 text-white">
                <flux:icon :icon="$icon" class="size-7" />
            </span>

            <div class="flex flex-col gap-2">
                <p class="text-sm font-semibold tracking-widest text-navy-700">{{ $code }}</p>
                <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
                <p class="max-w-md text-zinc-600">{{ $message }}</p>
            </div>

            <div class="flex flex-wrap justify-center gap-3">
                {{ $slot }}

                <flux:button variant="primary" :href="url('/')" icon="home">
                    {{ __('Go to start page') }}
                </flux:button>
            </div>
        </main>

        @fluxScripts
    </body>
</html>
