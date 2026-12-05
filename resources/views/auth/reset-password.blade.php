<x-guest-layout>
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Sécurité du compte</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">Nouveau mot de passe</h1>
        <p class="mt-2 text-sm leading-6 text-gray-500">Choisissez un nouveau mot de passe pour votre compte Présence.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="space-y-5">
            <div>
                <x-input-label for="email" value="Adresse e-mail" />
                <x-text-input id="email" class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 shadow-none focus:border-indigo-500 focus:ring-indigo-500" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" placeholder="nom@exemple.com" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" value="Nouveau mot de passe" />
                <x-text-input id="password" class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 shadow-none focus:border-indigo-500 focus:ring-indigo-500" type="password" name="password" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password_confirmation" value="Confirmer le mot de passe" />
                <x-text-input id="password_confirmation" class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 shadow-none focus:border-indigo-500 focus:ring-indigo-500" type="password" name="password_confirmation" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <div class="mt-7">
            <x-primary-button class="w-full justify-center rounded-xl px-5 py-3 text-sm normal-case tracking-normal">
                Réinitialiser le mot de passe
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
