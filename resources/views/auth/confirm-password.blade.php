<x-guest-layout>
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Vérification de sécurité</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">Confirmez votre identité</h1>
        <p class="mt-2 text-sm leading-6 text-gray-500">
            Pour continuer, veuillez confirmer le mot de passe de votre compte.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div>
            <x-input-label for="password" value="Mot de passe" />
            <x-text-input id="password" class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 shadow-none focus:border-indigo-500 focus:ring-indigo-500" type="password" name="password" required autocomplete="current-password" placeholder="Votre mot de passe" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-7">
            <x-primary-button class="w-full justify-center rounded-xl px-5 py-3 text-sm normal-case tracking-normal">
                Confirmer et continuer
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
