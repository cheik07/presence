<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#4f46e5">

        <title>Présence — Espace organisateur</title>

        <link rel="icon" href="{{ asset('icons/presence.svg') }}" type="image/svg+xml">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900">
        <main class="min-h-screen bg-gradient-to-br from-indigo-50 via-white to-slate-100 px-4 py-8 sm:px-6 lg:flex lg:items-center lg:justify-center lg:py-12">
            <div class="mx-auto w-full max-w-6xl">
                <a href="{{ url('/') }}" class="mb-8 inline-flex items-center gap-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 lg:mb-10">
                    <img src="{{ asset('icons/presence.svg') }}" alt="" class="h-11 w-11 rounded-xl bg-indigo-600 p-2 shadow-sm">
                    <span class="text-2xl font-bold tracking-tight text-gray-900">Présence</span>
                </a>

                <div class="grid overflow-hidden rounded-3xl border border-white bg-white shadow-xl shadow-indigo-950/5 lg:grid-cols-2">
                    <section class="hidden flex-col justify-between bg-indigo-700 p-10 text-white lg:flex xl:p-14">
                        <div>
                            <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-indigo-100">
                                Espace organisateur
                            </span>
                            <h1 class="mt-8 max-w-md text-4xl font-bold leading-tight">
                                Vos événements, simplement.
                            </h1>
                            <p class="mt-4 max-w-md text-base leading-7 text-indigo-100">
                                Gérez les inscriptions, accueillez vos participants et suivez les présences au même endroit.
                            </p>
                        </div>

                        <div class="mt-12 space-y-4 text-sm text-indigo-50">
                            <p class="flex items-center gap-3">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-white/10" aria-hidden="true">✓</span>
                                Créez et partagez vos événements
                            </p>
                            <p class="flex items-center gap-3">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-white/10" aria-hidden="true">✓</span>
                                Pointez les présences par QR code
                            </p>
                            <p class="flex items-center gap-3">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-white/10" aria-hidden="true">✓</span>
                                Retrouvez vos résultats et exports
                            </p>
                        </div>
                    </section>

                    <section class="flex items-center justify-center p-6 sm:p-10 lg:p-12">
                        <div class="w-full max-w-md">
                            <div class="mb-8 lg:hidden">
                                <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Espace organisateur</p>
                                <p class="mt-2 text-sm leading-6 text-gray-500">
                                    Gérez vos événements et suivez les présences depuis un seul endroit.
                                </p>
                            </div>

                            {{ $slot }}

                            <p class="mt-8 text-center text-xs text-gray-400">
                                Présence · Gestion simple des événements et des présences
                            </p>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </body>
</html>
