<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Présences — {{ $event->title }}
                </h2>
                <p class="text-sm text-gray-500 mt-0.5">
                    {{ $event->start_date->translatedFormat('d F Y') }}
                    @if ($event->days_count > 1) — {{ $event->days_count }} jours @endif
                </p>
            </div>
            <div class="flex items-center gap-3">
                @unless ($event->archived_at)
                {{-- Bouton scanner --}}
                <a href="{{ route('scan.index', $event) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75ZM6.75 16.5h.75v.75h-.75V16.5ZM16.5 6.75h.75v.75h-.75v-.75Z"/>
                    </svg>
                    Scanner
                </a>
                @endunless
                {{-- Export CSV --}}
                <a href="{{ route('attendance.export', $event) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                    </svg>
                    CSV
                </a>
                {{-- Export Excel --}}
                <a href="{{ route('attendance.excel', $event) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0H3"/>
                    </svg>
                    Excel
                </a>
                {{-- Export PDF --}}
                <a href="{{ route('attendance.pdf', $event) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
                    </svg>
                    PDF
                </a>
                <a href="{{ route('events.show', $event) }}" class="text-sm text-gray-500 hover:text-gray-700">← Retour</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- ── Statistiques par jour ── --}}
            <div class="grid grid-cols-2 sm:grid-cols-{{ min($event->days_count + 1, 5) }} gap-4">

                {{-- Total inscrits --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 text-center">
                    <p class="text-3xl font-bold text-gray-900">{{ $total }}</p>
                    <p class="text-xs text-gray-500 mt-1 uppercase tracking-wide">Inscrits</p>
                </div>

                {{-- Présents par jour --}}
                @foreach ($byDay as $day => $count)
                    @php
                        $pct = $total > 0 ? round($count / $total * 100) : 0;
                        $color = $pct >= 80 ? 'green' : ($pct >= 50 ? 'amber' : 'red');
                    @endphp
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 text-center">
                        <p class="text-3xl font-bold text-{{ $color }}-600">{{ $count }}</p>
                        <p class="text-xs text-gray-500 mt-1 uppercase tracking-wide">Jour {{ $day }}</p>
                        <div class="mt-2 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full bg-{{ $color }}-500 rounded-full transition-all"
                                 style="width: {{ $pct }}%"></div>
                        </div>
                        <p class="text-xs text-gray-400 mt-1">{{ $pct }} %</p>
                    </div>
                @endforeach
            </div>

            {{-- ── Tableau croisé ── --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

                {{-- Barre de recherche --}}
                <div class="p-4 border-b border-gray-100 flex items-center gap-3">
                    <div class="relative flex-1 max-w-sm">
                        <svg class="absolute left-3 top-2.5 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                        </svg>
                        <input id="search-input" type="text" placeholder="Filtrer par nom, téléphone…"
                               oninput="filterTable()"
                               class="w-full pl-9 pr-3 py-2 text-sm border border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none">
                    </div>
                    <span class="text-xs text-gray-400" id="visible-count">{{ $total }} participant(s)</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100" id="attendance-table">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide sticky left-0 bg-gray-50 z-10 min-w-[180px]">
                                    Participant
                                </th>
                                @foreach ($event->columns_def as $col)
                                    @if ($col['key'] !== $event->key_column)
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide whitespace-nowrap">
                                            {{ $col['header'] }}
                                        </th>
                                    @endif
                                @endforeach
                                @for ($d = 1; $d <= $event->days_count; $d++)
                                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide min-w-[70px]">
                                        <div>J{{ $d }}</div>
                                        @if ($event->days_count > 1)
                                            <div class="font-normal normal-case text-gray-400 mt-0.5">
                                                {{ $event->start_date->addDays($d - 1)->translatedFormat('d M') }}
                                            </div>
                                        @endif
                                    </th>
                                @endfor
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide min-w-[80px]">
                                    Total
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-50" id="table-body">
                            @forelse ($participants as $p)
                                @php
                                    $attended    = $p->attendances->pluck('day_number')->toArray();
                                    $totalDays   = count($attended);
                                    $keyVal      = $p->answers[$event->key_column] ?? '—';
                                    $searchText  = strtolower(implode(' ', array_values($p->answers)));
                                @endphp
                                <tr class="hover:bg-gray-50 transition-colors participant-row"
                                    data-search="{{ $searchText }}">

                                    {{-- Colonne clé (sticky) --}}
                                    <td class="px-5 py-3.5 sticky left-0 bg-white hover:bg-gray-50 z-10">
                                        <span class="text-sm font-semibold text-gray-900">{{ $keyVal }}</span>
                                    </td>

                                    {{-- Autres colonnes --}}
                                    @foreach ($event->columns_def as $col)
                                        @if ($col['key'] !== $event->key_column)
                                            <td class="px-4 py-3.5 text-sm text-gray-600 whitespace-nowrap">
                                                {{ $p->answers[$col['key']] ?? '—' }}
                                            </td>
                                        @endif
                                    @endforeach

                                    {{-- Présence par jour --}}
                                    @for ($d = 1; $d <= $event->days_count; $d++)
                                        <td class="px-4 py-3.5 text-center">
                                            @if (in_array($d, $attended))
                                                @php
                                                    $att = $p->attendances->firstWhere('day_number', $d);
                                                    $time = $att?->scanned_at?->format('H:i');
                                                @endphp
                                                <span title="{{ $time ?? '' }}"
                                                      class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-green-100 text-green-700 cursor-default"
                                                      aria-label="Présent à {{ $time }}">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                                                    </svg>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-50 text-gray-300">
                                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 8 8">
                                                        <circle cx="4" cy="4" r="3"/>
                                                    </svg>
                                                </span>
                                            @endif
                                        </td>
                                    @endfor

                                    {{-- Total jours --}}
                                    <td class="px-4 py-3.5 text-center">
                                        @php $pctP = $event->days_count > 0 ? round($totalDays / $event->days_count * 100) : 0; @endphp
                                        <span class="inline-flex items-center gap-1 text-sm font-semibold
                                            {{ $totalDays === $event->days_count ? 'text-green-600' : ($totalDays > 0 ? 'text-amber-600' : 'text-gray-400') }}">
                                            {{ $totalDays }}/{{ $event->days_count }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 1 + count(array_filter($event->columns_def, fn($c) => $c['key'] !== $event->key_column)) + $event->days_count + 1 }}"
                                        class="px-5 py-10 text-center text-sm text-gray-400 italic">
                                        Aucun participant inscrit.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($total === 0)
                    <div class="p-6 text-center text-sm text-gray-400 italic border-t border-gray-50">
                        Aucun inscrit pour le moment.
                    </div>
                @endif
            </div>

        </div>
    </div>

    <script>
    function filterTable() {
        const q     = document.getElementById('search-input').value.toLowerCase().trim();
        const rows  = document.querySelectorAll('.participant-row');
        let visible = 0;

        rows.forEach(row => {
            const match = !q || row.dataset.search.includes(q);
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        document.getElementById('visible-count').textContent =
            visible + ' participant' + (visible > 1 ? 's' : '');
    }
    </script>
</x-app-layout>
