@props([
    'title' => null,
    'wide' => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-ocean text-ink antialiased">
        <div class="flex min-h-svh flex-col items-center justify-center gap-8 p-6 md:p-10">
            <x-app-logo href="{{ route('home') }}" />

            <div @class([
                'w-full rounded-xl border border-white bg-white p-8 shadow-lg shadow-sky-900/5',
                'max-w-lg' => $wide,
                'max-w-sm' => ! $wide,
            ])>
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
