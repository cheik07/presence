<x-guest-layout>
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Ravi de vous revoir</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">Connexion</h1>
        <p class="mt-2 text-sm leading-6 text-gray-500">Connectez-vous pour gérer vos événements et suivre les présences.</p>
    </div>

    <x-auth-session-status class="mb-5 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-700" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="space-y-5">
            <div>
                <x-input-label for="email" value="Adresse e-mail" />
                <x-text-input id="email" class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 shadow-none focus:border-indigo-500 focus:ring-indigo-500" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nom@exemple.com" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" value="Mot de passe" />
                <x-text-input id="password" class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 shadow-none focus:border-indigo-500 focus:ring-indigo-500"
                                type="password"
                                name="password"
                                required autocomplete="current-password" placeholder="Votre mot de passe" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-gray-600">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span>Se souvenir de moi</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-semibold text-indigo-600 hover:text-indigo-800 focus:outline-none focus:underline" href="{{ route('password.request') }}">
                    Mot de passe oublié ?
                </a>
            @endif
        </div>

        <div class="mt-7">
            <x-primary-button class="w-full justify-center rounded-xl px-5 py-3 text-sm normal-case tracking-normal">
                Se connecter
            </x-primary-button>
        </div>
    </form>

    @if (Route::has('register'))
        <p class="mt-6 text-center text-sm text-gray-500">
            Vous n’avez pas encore de compte ?
            <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-800">Créer un compte</a>
        </p>
    @endif
</x-guest-layout>
