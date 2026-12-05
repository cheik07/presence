<x-guest-layout>
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Récupération du compte</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">Mot de passe oublié ?</h1>
        <p class="mt-2 text-sm leading-6 text-gray-500">
            Indiquez l’adresse e-mail de votre compte. Si elle est enregistrée, vous recevrez un lien pour choisir un nouveau mot de passe.
        </p>
    </div>

    <x-auth-session-status class="mb-5 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-700" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Adresse e-mail" />
            <x-text-input id="email" class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 shadow-none focus:border-indigo-500 focus:ring-indigo-500" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nom@exemple.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-7 space-y-4">
            <x-primary-button class="w-full justify-center rounded-xl px-5 py-3 text-sm normal-case tracking-normal">
                Envoyer le lien de réinitialisation
            </x-primary-button>
            <p class="text-center text-sm text-gray-500">
                <a class="font-semibold text-indigo-600 hover:text-indigo-800" href="{{ route('login') }}">Retour à la connexion</a>
            </p>
        </div>
    </form>
</x-guest-layout>
