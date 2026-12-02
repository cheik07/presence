<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Événements archivés
            </h2>
            <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 hover:text-gray-900">
                ← Événements actifs
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @forelse ($events as $event)
                <div class="mb-4 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">
                                <a href="{{ route('events.show', $event) }}" class="hover:text-indigo-600">
                                    {{ $event->title }}
                                </a>
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ $event->start_date->translatedFormat('d F Y') }}
                                — {{ $event->days_count }} {{ __('day(s)') }}
                            </p>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ $event->participants_count }} participant(s)
                                · Archivé le {{ $event->archived_at->translatedFormat('d F Y à H:i') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('attendance.index', $event) }}"
                               class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 transition">
                                Consulter les présences
                            </a>
                            <a href="{{ route('events.show', $event) }}"
                               class="text-sm text-indigo-600 hover:text-indigo-900 font-medium">
                                Détails →
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <h3 class="text-sm font-semibold text-gray-900">Aucun événement archivé.</h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Les événements seront archivés 30 jours après leur dernier jour.
                        </p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
