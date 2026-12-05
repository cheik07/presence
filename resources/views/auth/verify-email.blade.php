<x-guest-layout>
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Sécurité du compte</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">Vérifiez votre adresse e-mail</h1>
        <p class="mt-2 text-sm leading-6 text-gray-500">
            Cliquez sur le lien reçu par e-mail pour confirmer votre adresse. Si vous ne l’avez pas reçu, vous pouvez demander un nouvel envoi.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-700">
            Un nouveau lien de vérification vient d’être envoyé à l’adresse indiquée lors de votre inscription.
        </div>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-primary-button class="w-full justify-center rounded-xl px-5 py-3 text-sm normal-case tracking-normal">
                Renvoyer le lien
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="w-full rounded-xl px-4 py-3 text-sm font-semibold text-gray-500 transition hover:bg-gray-100 hover:text-gray-800 sm:w-auto">
                Se déconnecter
            </button>
        </form>
    </div>
</x-guest-layout>
