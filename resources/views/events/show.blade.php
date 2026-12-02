<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $event->title }}
            </h2>
            <a href="{{ route('dashboard') }}"
               class="text-sm text-gray-600 hover:text-gray-900">
                ← {{ __('Back') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 rounded-md bg-green-50 p-4">
                    <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                </div>
            @endif

            {{-- Infos générales --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <p class="text-sm font-medium text-gray-500">{{ __('Start Date') }}</p>
                            <p class="mt-1 text-lg font-semibold text-gray-900">
                                {{ $event->start_date->translatedFormat('d F Y') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">{{ __('Number of Days') }}</p>
                            <p class="mt-1 text-lg font-semibold text-gray-900">
                                {{ $event->days_count }} {{ __('day(s)') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">{{ __('Registered') }}</p>
                            <p class="mt-1 text-lg font-semibold text-gray-900">
                                {{ $event->participants_count }} {{ __('registered participants') }}
                            </p>
                        </div>
                    </div>
                    <p class="mt-4 text-xs text-gray-400">
                        @if ($event->archived_at)
                            Événement archivé le {{ $event->archived_at->translatedFormat('d F Y à H:i') }}.
                            Les données sont conservées en lecture seule.
                        @else
                            Archivage prévu le {{ $event->archive_at->translatedFormat('d F Y') }}.
                        @endif
                    </p>
                </div>
            </div>

            {{-- Lien d'inscription --}}
            @unless ($event->archived_at)
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6" x-data="{ copied: false }">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">{{ __('Registration Link') }}</h3>

                    <div class="flex items-center gap-3">
                        <input id="registration-link" type="text" readonly
                               value="{{ url('/e/' . $event->public_code) }}"
                               class="flex-1 bg-gray-50 border-gray-300 rounded-md text-sm text-gray-700" />

                        <button type="button"
                                @click="
                                    navigator.clipboard.writeText($refs.link || document.getElementById('registration-link').value);
                                    copied = true;
                                    setTimeout(() => copied = false, 2000);
                                "
                                class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                            <span x-show="!copied">{{ __('Copy Link') }}</span>
                            <span x-show="copied" x-cloak>{{ __('Link copied!') }}</span>
                        </button>
                    </div>
                </div>
            </div>
            @endunless

            {{-- Statut inscriptions + Actions --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <h3 class="text-lg font-semibold text-gray-900">{{ __('Registration Open') }}</h3>
                            @if ($event->registration_open && !$event->archived_at)
                                <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">
                                    {{ __('Yes') }}
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">
                                    {{ __('No') }}
                                </span>
                            @endif
                            @if ($event->archived_at)
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                                    Archivé
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            @unless ($event->archived_at)
                            {{-- Ouvrir / Fermer les inscriptions --}}
                            <form method="POST" action="{{ route('events.toggle-registration', $event) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm bg-white hover:bg-gray-50 transition">
                                    @if ($event->registration_open)
                                        {{ __('Close Registration') }}
                                    @else
                                        {{ __('Open Registration') }}
                                    @endif
                                </button>
                            </form>

                            {{-- Scanner QR --}}
                            <a href="{{ route('scan.index', $event) }}"
                               class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition shadow-sm">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75ZM6.75 16.5h.75v.75h-.75V16.5ZM16.5 6.75h.75v.75h-.75v-.75Z"/>
                                </svg>
                                Scanner
                            </a>
                            @endunless

                            {{-- Tableau de présences --}}
                            <a href="{{ route('attendance.index', $event) }}"
                               class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 transition shadow-sm">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"/>
                                </svg>
                                Présences
                            </a>
                        </div>
                    </div>
                </div>
            </div>


            {{-- Colonnes du formulaire --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">{{ __('Form Columns') }}</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Header') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Type') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Required') }}</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Key Column') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($event->columns_def as $col)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ $col['header'] }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-600">
                                            @switch($col['type'])
                                                @case('text') {{ __('Text') }} @break
                                                @case('phone') {{ __('Phone') }} @break
                                                @case('number') {{ __('Number') }} @break
                                            @endswitch
                                        </td>
                                        <td class="px-4 py-2 text-sm">
                                            @if ($col['required'])
                                                <span class="text-green-600">{{ __('Yes') }}</span>
                                            @else
                                                <span class="text-gray-400">{{ __('No') }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-sm">
                                            @if ($col['key'] === $event->key_column)
                                                <span class="inline-flex items-center rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-800">
                                                    🔑 {{ __('Key Column') }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Supprimer --}}
            @unless ($event->archived_at)
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg" x-data="{ confirmDelete: false }">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-red-600">{{ __('Delete Event') }}</h3>
                            <p class="text-sm text-gray-500">{{ __('This action cannot be undone.') }}</p>
                        </div>
                        <button type="button" @click="confirmDelete = true"
                                x-show="!confirmDelete"
                                class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                            {{ __('Delete Event') }}
                        </button>
                    </div>

                    <div x-show="confirmDelete" x-cloak class="mt-4 p-4 bg-red-50 rounded-lg border border-red-200">
                        <p class="text-sm text-red-800 mb-3">{{ __('Are you sure you want to delete this event?') }}</p>
                        <div class="flex gap-3">
                            <form method="POST" action="{{ route('events.destroy', $event) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                                    {{ __('Delete') }}
                                </button>
                            </form>
                            <button type="button" @click="confirmDelete = false"
                                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 transition">
                                {{ __('Cancel') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            @endunless

        </div>
    </div>
</x-app-layout>
