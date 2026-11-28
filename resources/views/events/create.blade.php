<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Create Event') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6"
                     x-data="{
                        columns: [
                            { header: 'Téléphone', type: 'phone', required: true },
                            { header: 'Nom', type: 'text', required: true }
                        ],
                        keyColumn: '0',
                        addColumn() {
                            if (this.columns.length < 10) {
                                this.columns.push({ header: '', type: 'text', required: false });
                            }
                        },
                        removeColumn(index) {
                            if (this.columns.length > 1) {
                                this.columns.splice(index, 1);
                                if (parseInt(this.keyColumn) >= this.columns.length) {
                                    this.keyColumn = '0';
                                }
                            }
                        }
                     }">

                    <form method="POST" action="{{ route('events.store') }}">
                        @csrf

                        {{-- Titre --}}
                        <div>
                            <x-input-label for="title" :value="__('Event Title')" />
                            <x-text-input id="title" name="title" type="text" class="mt-1 block w-full"
                                          :value="old('title')" required autofocus />
                            <x-input-error :messages="$errors->get('title')" class="mt-2" />
                        </div>

                        {{-- Date de début --}}
                        <div class="mt-4">
                            <x-input-label for="start_date" :value="__('Start Date')" />
                            <x-text-input id="start_date" name="start_date" type="date" class="mt-1 block w-full"
                                          :value="old('start_date', now()->format('Y-m-d'))" required />
                            <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                        </div>

                        {{-- Nombre de jours --}}
                        <div class="mt-4">
                            <x-input-label for="days_count" :value="__('Number of Days')" />
                            <select id="days_count" name="days_count"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                @for ($i = 1; $i <= 7; $i++)
                                    <option value="{{ $i }}" @selected(old('days_count', 1) == $i)>
                                        {{ $i }} {{ __('day(s)') }}
                                    </option>
                                @endfor
                            </select>
                            <x-input-error :messages="$errors->get('days_count')" class="mt-2" />
                        </div>

                        {{-- Colonnes du formulaire --}}
                        <div class="mt-6">
                            <div class="flex items-center justify-between mb-3">
                                <x-input-label :value="__('Form Columns')" />
                                <button type="button" @click="addColumn()"
                                        x-show="columns.length < 10"
                                        class="inline-flex items-center px-3 py-1 bg-gray-100 border border-gray-300 rounded-md text-xs font-medium text-gray-700 hover:bg-gray-200 transition">
                                    + {{ __('Add Column') }}
                                </button>
                            </div>

                            <x-input-error :messages="$errors->get('columns')" class="mb-2" />
                            <x-input-error :messages="$errors->get('columns.*')" class="mb-2" />

                            <div class="space-y-3">
                                <template x-for="(col, index) in columns" :key="index">
                                    <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg border border-gray-200">
                                        {{-- En-tête --}}
                                        <div class="flex-1">
                                            <label class="block text-xs font-medium text-gray-600 mb-1" x-text="'{{ __('Header') }}'"></label>
                                            <input type="text"
                                                   :name="'columns[' + index + '][header]'"
                                                   x-model="col.header"
                                                   required
                                                   placeholder="{{ __('Header') }}"
                                                   class="block w-full text-sm border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" />
                                        </div>

                                        {{-- Type --}}
                                        <div class="w-32">
                                            <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('Type') }}</label>
                                            <select :name="'columns[' + index + '][type]'"
                                                    x-model="col.type"
                                                    class="block w-full text-sm border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                                <option value="text">{{ __('Text') }}</option>
                                                <option value="phone">{{ __('Phone') }}</option>
                                                <option value="number">{{ __('Number') }}</option>
                                            </select>
                                        </div>

                                        {{-- Obligatoire --}}
                                        <div class="w-24 text-center">
                                            <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('Required') }}</label>
                                            <div class="mt-1">
                                                <input type="hidden" :name="'columns[' + index + '][required]'" value="0" />
                                                <input type="checkbox"
                                                       :name="'columns[' + index + '][required]'"
                                                       value="1"
                                                       :checked="col.required"
                                                       @change="col.required = $event.target.checked"
                                                       class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
                                            </div>
                                        </div>

                                        {{-- Supprimer --}}
                                        <div class="pt-5">
                                            <button type="button"
                                                    @click="removeColumn(index)"
                                                    x-show="columns.length > 1"
                                                    class="text-red-500 hover:text-red-700 text-sm font-medium">
                                                ✕
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Colonne clé --}}
                        <div class="mt-4">
                            <x-input-label for="key_column" :value="__('Key Column')" />
                            <p class="text-xs text-gray-500 mb-1">
                                {{ __('The key column is used to prevent duplicate registrations (e.g. phone number).') }}
                            </p>
                            <select id="key_column" name="key_column" x-model="keyColumn"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <template x-for="(col, index) in columns" :key="'key-' + index">
                                    <option :value="index" x-text="col.header || ('Colonne ' + (index + 1))"></option>
                                </template>
                            </select>
                            <x-input-error :messages="$errors->get('key_column')" class="mt-2" />
                        </div>

                        {{-- Boutons --}}
                        <div class="flex items-center justify-end mt-6 gap-3">
                            <a href="{{ route('dashboard') }}"
                               class="text-sm text-gray-600 hover:text-gray-900">
                                {{ __('Cancel') }}
                            </a>
                            <x-primary-button>
                                {{ __('Create Event') }}
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
