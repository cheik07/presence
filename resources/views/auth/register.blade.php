<x-guest-layout>
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Espace organisateur</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">Créer un compte</h1>
        <p class="mt-2 text-sm leading-6 text-gray-500">Inscrivez-vous pour commencer à gérer vos événements.</p>
    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="space-y-5">
            <div>
                <x-input-label for="name" value="Nom complet" />
                <x-text-input id="name" class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 shadow-none focus:border-indigo-500 focus:ring-indigo-500" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Votre nom" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="email" value="Adresse e-mail" />
                <x-text-input id="email" class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 shadow-none focus:border-indigo-500 focus:ring-indigo-500" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="nom@exemple.com" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" value="Mot de passe" />
                <x-text-input id="password" class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 shadow-none focus:border-indigo-500 focus:ring-indigo-500"
                                type="password"
                                name="password"
                                required autocomplete="new-password" placeholder="Choisissez un mot de passe" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password_confirmation" value="Confirmer le mot de passe" />
                <x-text-input id="password_confirmation" class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 shadow-none focus:border-indigo-500 focus:ring-indigo-500"
                                type="password"
                                name="password_confirmation" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <div class="mt-7 space-y-4">
            <x-primary-button class="w-full justify-center rounded-xl px-5 py-3 text-sm normal-case tracking-normal">
                Créer mon compte
            </x-primary-button>
            <p class="text-center text-sm text-gray-500">
                Déjà inscrit ?
                <a class="font-semibold text-indigo-600 hover:text-indigo-800" href="{{ route('login') }}">Se connecter</a>
            </p>
        </div>
    </form>
</x-guest-layout>
