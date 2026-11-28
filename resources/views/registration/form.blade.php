<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Inscription — {{ $event->title }}</title>
    <meta name="description" content="Inscrivez-vous à l'événement : {{ $event->title }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-50 min-h-screen">

    <div class="min-h-screen flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md">

            {{-- En-tête événement --}}
            <div class="text-center mb-8">
                <h1 class="text-2xl font-bold text-gray-900">{{ $event->title }}</h1>
                <p class="mt-2 text-sm text-gray-600">
                    {{ $event->start_date->translatedFormat('d F Y') }}
                    @if ($event->days_count > 1)
                        — {{ $event->days_count }} jours
                    @endif
                </p>
            </div>

            {{-- Inscriptions fermées --}}
            @if (!$event->registration_open)
                <div class="bg-red-50 border border-red-200 rounded-xl p-6 text-center">
                    <svg class="mx-auto h-10 w-10 text-red-400 mb-3" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <h2 class="text-lg font-semibold text-red-800">Inscriptions fermées</h2>
                    <p class="mt-1 text-sm text-red-600">Les inscriptions pour cet événement sont actuellement fermées.</p>
                </div>

            @else
                {{-- Formulaire d'inscription --}}
                <div class="bg-white py-8 px-6 shadow-sm rounded-xl border border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-900 mb-6 pb-3 border-b border-gray-100">
                        Formulaire d'inscription
                    </h2>

                    @if (session('error'))
                        <div class="mb-4 rounded-lg bg-red-50 p-4 border border-red-200">
                            <p class="text-sm text-red-700">{{ session('error') }}</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('registration.store', $event->public_code) }}" novalidate>
                        @csrf

                        @foreach ($event->columns_def as $col)
                            <div class="mb-5">
                                <label for="field_{{ $col['key'] }}"
                                       class="block text-sm font-medium text-gray-700 mb-1">
                                    {{ $col['header'] }}
                                    @if ($col['required'])
                                        <span class="text-red-500">*</span>
                                    @endif
                                </label>

                                @php
                                    $inputType = match($col['type']) {
                                        'phone'  => 'tel',
                                        'number' => 'number',
                                        default  => 'text',
                                    };
                                    $hasError = $errors->has('fields.' . $col['key']);
                                    $baseClass = 'block w-full rounded-lg border px-4 py-3 text-sm shadow-sm focus:outline-none focus:ring-2 transition';
                                    $stateClass = $hasError
                                        ? 'border-red-300 bg-red-50 focus:border-red-400 focus:ring-red-200'
                                        : 'border-gray-300 bg-white focus:border-indigo-400 focus:ring-indigo-100';
                                @endphp

                                <input
                                    type="{{ $inputType }}"
                                    id="field_{{ $col['key'] }}"
                                    name="fields[{{ $col['key'] }}]"
                                    value="{{ old('fields.' . $col['key']) }}"
                                    @if ($col['required']) required @endif
                                    @if ($col['type'] === 'phone') inputmode="tel" autocomplete="tel" @endif
                                    @if ($col['type'] === 'number') inputmode="numeric" @endif
                                    class="{{ $baseClass }} {{ $stateClass }}"
                                    placeholder="{{ $col['header'] }}"
                                />

                                @error('fields.' . $col['key'])
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach

                        <div class="mt-6">
                            <button type="submit"
                                    class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition">
                                S'inscrire
                            </button>
                        </div>

                        <p class="mt-4 text-xs text-gray-400 text-center">
                            * Champs obligatoires. Chaque personne ne peut s'inscrire qu'une seule fois.
                        </p>
                    </form>
                </div>
            @endif

        </div>
    </div>

</body>
</html>
