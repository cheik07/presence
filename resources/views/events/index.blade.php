<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('My Events') }}
            </h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('events.archived') }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 transition">
                    Archives
                </a>
                <a href="{{ route('events.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    + {{ __('New Event') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 rounded-md bg-green-50 p-4">
                    <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                </div>
            @endif

            @forelse ($events as $event)
                <div class="mb-4 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-start justify-between">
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
                                    {{ $event->participants_count }} {{ __('registered participants') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                @if ($event->registration_open)
                                    <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">
                                        {{ __('Registration Open') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">
                                        {{ __('Registration Closed') }}
                                    </span>
                                @endif
                                <a href="{{ route('events.show', $event) }}"
                                   class="text-sm text-indigo-600 hover:text-indigo-900 font-medium">
                                    {{ __('View') }} →
                                </a>
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-gray-400">
                            Archivage prévu le {{ $event->archive_at->translatedFormat('d F Y') }}
                        </p>
                    </div>
                </div>
            @empty
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                        <h3 class="mt-2 text-sm font-semibold text-gray-900">{{ __('No events yet.') }}</h3>
                        <p class="mt-1 text-sm text-gray-500">{{ __('Create your first event to get started.') }}</p>
                        <div class="mt-6">
                            <a href="{{ route('events.create') }}"
                               class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                                + {{ __('New Event') }}
                            </a>
                        </div>
                    </div>
                </div>
            @endforelse

        </div>
    </div>
</x-app-layout>
