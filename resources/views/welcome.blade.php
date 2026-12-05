<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4f46e5">
    <meta name="description" content="Créez vos événements, partagez les inscriptions et suivez les présences avec des QR codes.">
    <title>Présence — Gérez vos événements simplement</title>
    <link rel="icon" href="{{ asset('icons/presence.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased text-gray-900">
    <div class="min-h-screen overflow-hidden bg-white">
        <header class="relative z-10">
            <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-5 sm:px-6 lg:px-8" aria-label="Navigation principale">
                <a href="{{ url('/') }}" class="inline-flex shrink-0 items-center gap-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <img src="{{ asset('icons/presence.svg') }}" alt="" class="h-10 w-10 rounded-xl shadow-sm">
                    <span class="text-xl font-bold tracking-tight text-gray-900">Présence</span>
                </a>

                <div class="flex items-center gap-3">
                    <a href="#fonctionnalites" class="hidden text-sm font-medium text-gray-600 transition hover:text-indigo-700 sm:inline-flex">
                        Fonctionnalités
                    </a>
                    @guest
                        <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 hover:text-indigo-700">
                            Se connecter
                        </a>
                        <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            Créer un compte
                        </a>
                    @endguest
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            Mon tableau de bord
                        </a>
                    @endauth
                </div>
            </nav>
        </header>

        <main>
            <section class="relative isolate">
                <div class="absolute inset-x-0 top-0 -z-10 h-full bg-gradient-to-br from-indigo-50 via-white to-violet-50" aria-hidden="true"></div>
                <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-2 lg:gap-16 lg:px-8 lg:py-24">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-white/80 px-3.5 py-1.5 text-sm font-semibold text-indigo-700 shadow-sm">
                            <span class="h-2 w-2 rounded-full bg-indigo-500" aria-hidden="true"></span>
                            Gestion simple des événements
                        </span>
                        <h1 class="mt-7 text-4xl font-bold leading-tight tracking-tight text-gray-950 sm:text-5xl lg:text-6xl">
                            Organisez vos événements.<br class="hidden sm:block">
                            <span class="text-indigo-600">Suivez chaque présence.</span>
                        </h1>
                        <p class="mt-6 max-w-xl text-lg leading-8 text-gray-600">
                            Créez un événement, partagez son inscription et contrôlez les présences avec un QR code, jour après jour.
                        </p>

                        <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                            @guest
                                <a href="{{ route('register') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl bg-indigo-600 px-6 py-3 text-base font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:-translate-y-0.5 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    Commencer gratuitement
                                </a>
                                <a href="{{ route('login') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-gray-200 bg-white px-6 py-3 text-base font-semibold text-gray-700 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    J’ai déjà un compte
                                </a>
                            @endguest
                            @auth
                                <a href="{{ route('dashboard') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl bg-indigo-600 px-6 py-3 text-base font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:-translate-y-0.5 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    Ouvrir mes événements
                                </a>
                                <a href="{{ route('events.create') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-gray-200 bg-white px-6 py-3 text-base font-semibold text-gray-700 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    Créer un événement
                                </a>
                            @endauth
                        </div>

                        <p class="mt-5 text-sm text-gray-500">
                            Les participants s’inscrivent avec le lien de l’événement. Aucun compte participant n’est nécessaire.
                        </p>
                    </div>

                    <div class="relative mx-auto w-full max-w-xl">
                        <div class="absolute -inset-5 rounded-[2rem] bg-gradient-to-br from-indigo-200/60 to-violet-100/40 blur-2xl" aria-hidden="true"></div>
                        <div class="relative rounded-3xl border border-indigo-100/80 bg-white p-5 shadow-2xl shadow-indigo-900/10 sm:p-7">
                            <div class="flex items-start justify-between gap-4 border-b border-gray-100 pb-5">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Votre espace organisateur</p>
                                    <h2 class="mt-2 text-xl font-bold text-gray-900">Tout pour votre événement</h2>
                                </div>
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600" aria-hidden="true">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <rect x="3.5" y="5" width="17" height="16" rx="2.5"></rect>
                                        <path stroke-linecap="round" d="M7.5 3v4M16.5 3v4M3.5 9.5h17M8 13h3m-3 4h3m3-4h2m-2 4h2"></path>
                                    </svg>
                                </div>
                            </div>

                            <div class="mt-5 rounded-2xl bg-gray-50 p-4 sm:p-5">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900">Un parcours clair, de l’inscription au bilan</p>
                                        <p class="mt-1 text-sm text-gray-500">Les outils essentiels réunis au même endroit.</p>
                                    </div>
                                    <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm sm:flex" aria-hidden="true">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5 9.5 17 19 7.5"></path>
                                        </svg>
                                    </span>
                                </div>

                                <div class="mt-5 space-y-3">
                                    <div class="flex items-center gap-3 rounded-xl border border-gray-100 bg-white p-3">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-violet-50 text-violet-700" aria-hidden="true">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                                                <path stroke-linecap="round" d="M8 9h8M8 13h5M8 16h3"></path>
                                            </svg>
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-800">Inscription personnalisée</p>
                                            <p class="text-xs text-gray-500">Partagez un formulaire adapté à votre événement</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3 rounded-xl border border-gray-100 bg-white p-3">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700" aria-hidden="true">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 14h2M14 18h2M18 18h2"></path>
                                            </svg>
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-800">Pointage par QR code</p>
                                            <p class="text-xs text-gray-500">Contrôlez les présences pour chaque jour</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3 rounded-xl border border-gray-100 bg-white p-3">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700" aria-hidden="true">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16M8 15v-4m4 4V8m4 7V5m4 10V9"></path>
                                            </svg>
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-800">Suivi et exports</p>
                                            <p class="text-xs text-gray-500">Consultez et exportez les résultats</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <p class="mt-4 text-center text-xs text-gray-400">Aperçu des fonctionnalités de Présence</p>
                        </div>
                    </div>
                </div>
            </section>

            <section id="fonctionnalites" class="mx-auto max-w-7xl scroll-mt-8 px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Simple à prendre en main</p>
                    <h2 class="mt-3 text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Du premier inscrit au dernier scan</h2>
                    <p class="mt-4 text-base leading-7 text-gray-600">
                        Concentrez-vous sur l’accueil de vos participants. Présence organise les étapes de suivi.
                    </p>
                </div>

                <div class="mt-12 grid gap-5 md:grid-cols-3">
                    <article class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700" aria-hidden="true">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <rect x="3.5" y="5" width="17" height="16" rx="2.5"></rect>
                                <path stroke-linecap="round" d="M7.5 3v4M16.5 3v4M3.5 9.5h17"></path>
                            </svg>
                        </span>
                        <h3 class="mt-5 text-lg font-semibold text-gray-900">Créez votre événement</h3>
                        <p class="mt-2 text-sm leading-6 text-gray-600">Définissez les dates et les informations à recueillir dans le formulaire d’inscription.</p>
                    </article>

                    <article class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-violet-50 text-violet-700" aria-hidden="true">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 14h2M14 18h2M18 18h2"></path>
                            </svg>
                        </span>
                        <h3 class="mt-5 text-lg font-semibold text-gray-900">Partagez les inscriptions</h3>
                        <p class="mt-2 text-sm leading-6 text-gray-600">Chaque participant s’inscrit avec le lien public et reçoit ses QR codes personnels.</p>
                    </article>

                    <article class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5 9.5 17 19 7.5"></path>
                                <circle cx="12" cy="12" r="9"></circle>
                            </svg>
                        </span>
                        <h3 class="mt-5 text-lg font-semibold text-gray-900">Suivez les présences</h3>
                        <p class="mt-2 text-sm leading-6 text-gray-600">Scannez les QR codes pendant l’événement, puis consultez ou exportez les résultats.</p>
                    </article>
                </div>
            </section>

            <section class="bg-indigo-700">
                <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-8 px-4 py-12 sm:px-6 md:flex-row md:items-center lg:px-8 lg:py-14">
                    <div class="max-w-2xl">
                        <h2 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">Prêt à organiser votre prochain événement ?</h2>
                        <p class="mt-3 text-sm leading-6 text-indigo-100">Créez votre espace organisateur et préparez votre première liste d’inscription.</p>
                    </div>
                    @guest
                        <a href="{{ route('register') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-indigo-700">
                            Créer mon compte
                        </a>
                    @endguest
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-indigo-700">
                            Accéder au tableau de bord
                        </a>
                    @endauth
                </div>
            </section>
        </main>

        <footer class="border-t border-gray-100 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-6 text-sm text-gray-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 font-semibold text-gray-700">
                    <img src="{{ asset('icons/presence.svg') }}" alt="" class="h-6 w-6 rounded-md">
                    Présence
                </a>
                <p>Gestion simple des événements et des présences.</p>
            </div>
        </footer>
    </div>
</body>
</html>
