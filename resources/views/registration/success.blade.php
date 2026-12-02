<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription confirmée — {{ $event->title }}</title>
    <meta name="description" content="Votre inscription à {{ $event->title }} est confirmée. Vos codes QR de présence sont disponibles ci-dessous.">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Présence">
    <link rel="manifest" href="{{ route('registration.manifest', ['code' => $event->public_code, 'uuid' => $participant->uuid]) }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/presence-192.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* ── Design system M4 ── */
        :root {
            --indigo-50:  #eef2ff;
            --indigo-100: #e0e7ff;
            --indigo-600: #4f46e5;
            --indigo-700: #4338ca;
            --indigo-800: #3730a3;
            --indigo-900: #312e81;
        }

        body { font-family: 'Figtree', sans-serif; }

        /* Carrousel QR */
        .qr-carousel { position: relative; }
        .qr-slides   { display: flex; overflow: hidden; }
        .qr-slide    {
            flex: 0 0 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1.5rem 1rem;
            transition: transform 0.35s cubic-bezier(.4,0,.2,1);
        }
        .qr-slide svg { width: 200px; height: 200px; border-radius: 0.5rem; }

        /* Pastilles de jours */
        .day-btn {
            width: 2rem; height: 2rem;
            border-radius: 9999px;
            border: 2px solid #c7d2fe;
            background: white;
            color: #4338ca;
            font-weight: 600;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.15s ease;
            display: flex; align-items: center; justify-content: center;
        }
        .day-btn.active {
            background: var(--indigo-700);
            border-color: var(--indigo-700);
            color: white;
            transform: scale(1.1);
        }
        .day-btn:hover:not(.active) { background: var(--indigo-50); }

        /* Animation d'entrée */
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-in { animation: slideUp 0.4s ease both; }
        .delay-1    { animation-delay: 0.1s; }
        .delay-2    { animation-delay: 0.2s; }
        .delay-3    { animation-delay: 0.3s; }
    </style>
</head>
<body class="font-sans antialiased bg-gray-50 min-h-screen">

    <div class="min-h-screen flex flex-col justify-center py-10 px-4 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md space-y-5">

            {{-- ── En-tête de confirmation ── --}}
            <div class="text-center animate-in">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100 mb-4 shadow-sm">
                    <svg class="h-8 w-8 text-green-600" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-gray-900">Inscription confirmée !</h1>
                <p class="mt-1 text-sm text-gray-600 font-medium">{{ $event->title }}</p>
                <p class="text-xs text-gray-400 mt-0.5">
                    {{ $event->start_date->translatedFormat('d F Y') }}
                    @if ($event->days_count > 1)
                        — {{ $event->days_count }} jours
                    @endif
                </p>
            </div>

            {{-- ── Récapitulatif infos ── --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 animate-in delay-1">
                <h2 class="text-xs font-semibold text-gray-500 mb-3 uppercase tracking-widest">Vos informations</h2>
                <dl class="space-y-2.5">
                    @foreach ($event->columns_def as $col)
                        @php $value = $participant->answers[$col['key']] ?? '—'; @endphp
                        <div class="flex justify-between items-baseline gap-4">
                            <dt class="text-sm text-gray-500 shrink-0">{{ $col['header'] }}</dt>
                            <dd class="text-sm font-semibold text-gray-900 text-right break-all">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{-- ── Codes QR ── --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden animate-in delay-2" id="qr-section">

                <div class="px-5 pt-5 pb-3 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-800">Vos codes QR de présence</h2>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Présentez le code du bon jour à l'entrée.
                        </p>
                    </div>
                    {{-- Pastilles de navigation (uniquement si > 1 jour) --}}
                    @if (count($qrSvgs) > 1)
                        <div class="flex gap-1.5 flex-wrap justify-end" id="day-dots">
                            @foreach ($qrSvgs as $day => $svg)
                                <button
                                    class="day-btn {{ $loop->first ? 'active' : '' }}"
                                    id="dot-{{ $day }}"
                                    onclick="showQr({{ $day }})"
                                    aria-label="Jour {{ $day }}"
                                    title="Jour {{ $day }}"
                                >{{ $day }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Conteneur du carrousel --}}
                <div class="qr-carousel">
                    <div class="qr-slides" id="qr-slides">
                        @foreach ($qrSvgs as $day => $svg)
                            <div class="qr-slide" id="qr-day-{{ $day }}" style="{{ !$loop->first ? 'display:none' : '' }}">

                                {{-- Badge du jour --}}
                                <div class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-100">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5" />
                                    </svg>
                                    @if ($event->days_count > 1)
                                        Jour {{ $day }} / {{ $event->days_count }}
                                        — {{ $event->start_date->addDays($day - 1)->translatedFormat('d M') }}
                                    @else
                                        {{ $event->start_date->translatedFormat('d M Y') }}
                                    @endif
                                </div>

                                {{-- QR Code SVG inline --}}
                                <div class="qr-code rounded-xl overflow-hidden shadow-md border border-gray-100 p-2 bg-white">
                                    {!! $svg !!}
                                </div>

                                {{-- Contenu encodé (pour debug / impression) --}}
                                <p class="mt-3 text-[10px] text-gray-300 font-mono text-center break-all px-4 select-all">
                                    {{ $participant->uuid }}.{{ $day }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="px-5 pb-5">
                    <button
                        type="button"
                        id="download-qr"
                        class="w-full rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Télécharger le QR du jour en image
                    </button>
                    <p id="download-status" class="mt-2 text-center text-xs text-gray-500" role="status" aria-live="polite"></p>
                </div>
            </div>

            {{-- ── Accès hors ligne ── --}}
            <div class="p-4 bg-amber-50 rounded-xl border border-amber-100 animate-in delay-3">
                <div class="flex gap-3">
                    <span class="text-lg leading-none">💡</span>
                    <div>
                        <h3 class="text-xs font-semibold text-amber-800 mb-1">Vos codes sur cet appareil</h3>
                        <p class="text-xs text-amber-700 leading-relaxed">
                            Préparez cette page avant l’événement pour retrouver vos codes sans connexion.
                        </p>
                        <p id="offline-status" class="mt-1.5 text-xs text-amber-700" role="status" aria-live="polite"></p>
                        <button
                            type="button"
                            id="install-app"
                            class="mt-3 rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs font-semibold text-amber-900 hover:bg-amber-100"
                            hidden
                        >
                            Ajouter à l'écran d'accueil
                        </button>
                        <p id="install-help" class="mt-2 text-xs text-amber-700"></p>
                        <p class="mt-2 text-xs text-amber-600">
                            Le lien et les QR codes sont personnels — ne les partagez pas. Le mode hors ligne dépend du stockage du navigateur; téléchargez les codes en secours.
                        </p>
                    </div>
                </div>
            </div>

            {{-- UUID discret pour support --}}
            <p class="text-center text-[10px] text-gray-300 font-mono break-all px-2">
                Réf : {{ $participant->uuid }}
            </p>

        </div>
    </div>

    <script>
        const qrSvgs = @js($qrSvgs);
        const participantUuid = @js($participant->uuid);
        const eventTitle = @js($event->title);
        const startDate = @js($event->start_date->toDateString());
        const daysCount = {{ $event->days_count }};
        let currentDay = {{ array_key_first($qrSvgs ?? [1 => '']) }};
        let deferredInstallPrompt = null;

        function showQr(day) {
            const prev = document.getElementById('qr-day-' + currentDay);
            if (prev) prev.style.display = 'none';

            const prevDot = document.getElementById('dot-' + currentDay);
            if (prevDot) prevDot.classList.remove('active');

            currentDay = day;
            const next = document.getElementById('qr-day-' + day);
            if (next) {
                next.style.display  = 'flex';
                next.style.animation = 'slideUp 0.25s ease both';
            }

            const nextDot = document.getElementById('dot-' + day);
            if (nextDot) nextDot.classList.add('active');
        }

        async function prepareOfflineAccess() {
            const offlineStatus = document.getElementById('offline-status');
            const installButton = document.getElementById('install-app');
            const offlineRecord = {
                participantUuid,
                eventTitle,
                startDate,
                daysCount,
                qrSvgs,
            };
            let savedLocally = false;

            try {
                localStorage.setItem('presence:participant:' + participantUuid, JSON.stringify(offlineRecord));
                savedLocally = true;
            } catch (error) {
                console.error('Impossible d’enregistrer les QR codes hors ligne.', error);
                offlineStatus.textContent = 'Le navigateur n’a pas pu enregistrer vos QR codes. Téléchargez chaque code en image avant de fermer cette page.';
            }

            if (!('serviceWorker' in navigator) || !window.isSecureContext) {
                if (savedLocally) {
                    offlineStatus.textContent = 'Les QR codes sont enregistrés sur cet appareil, mais l’ouverture hors ligne n’est pas disponible dans ce navigateur ou cette connexion. Téléchargez-les en secours.';
                }

                return;
            }

            try {
                await navigator.serviceWorker.register('/service-worker.js');
                await navigator.serviceWorker.ready;

                if (savedLocally) {
                    offlineStatus.textContent = 'Copie hors ligne prête sur cet appareil. Vous pourrez rouvrir cette page sans connexion; téléchargez aussi vos codes en secours.';
                    installButton.hidden = false;
                }
            } catch (error) {
                console.error('Impossible de préparer l’ouverture hors ligne.', error);

                if (savedLocally) {
                    offlineStatus.textContent = 'Les QR codes sont enregistrés, mais la page hors ligne n’a pas pu être préparée. Téléchargez-les en image avant de fermer cette page.';
                }
            }
        }

        function downloadCurrentQr() {
            const downloadStatus = document.getElementById('download-status');
            const dayToDownload = currentDay;
            const slide = document.querySelector('#qr-day-' + currentDay + ' .qr-code svg');

            if (!slide) {
                downloadStatus.textContent = 'Le QR du jour est introuvable.';
                return;
            }

            const svg = new XMLSerializer().serializeToString(slide);
            const svgUrl = URL.createObjectURL(new Blob([svg], { type: 'image/svg+xml;charset=utf-8' }));
            const image = new Image();

            image.onload = function () {
                const canvas = document.createElement('canvas');
                canvas.width = 512;
                canvas.height = 512;
                const context = canvas.getContext('2d');

                if (!context) {
                    URL.revokeObjectURL(svgUrl);
                    downloadStatus.textContent = 'La création de l’image a échoué. Essayez de faire une capture d’écran du QR.';
                    return;
                }

                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(image, 0, 0, canvas.width, canvas.height);
                URL.revokeObjectURL(svgUrl);

                canvas.toBlob(function (imageBlob) {
                    if (!imageBlob) {
                        downloadStatus.textContent = 'Le téléchargement a échoué. Essayez de faire une capture d’écran du QR.';
                        return;
                    }

                    const downloadUrl = URL.createObjectURL(imageBlob);
                    const link = document.createElement('a');
                    link.href = downloadUrl;
                    link.download = 'presence-' + participantUuid + '-jour-' + dayToDownload + '.png';
                    link.click();
                    window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
                    downloadStatus.textContent = 'Image PNG téléchargée.';
                }, 'image/png');
            };

            image.onerror = function () {
                URL.revokeObjectURL(svgUrl);
                downloadStatus.textContent = 'Le téléchargement a échoué. Essayez de faire une capture d’écran du QR.';
            };

            image.src = svgUrl;
        }

        document.getElementById('download-qr').addEventListener('click', downloadCurrentQr);

        document.getElementById('install-app').addEventListener('click', async function () {
            const installHelp = document.getElementById('install-help');

            if (!deferredInstallPrompt) {
                installHelp.textContent = /iPhone|iPad|iPod/i.test(navigator.userAgent)
                    ? 'Dans Safari, touchez Partager, puis « Sur l’écran d’accueil ».'
                    : 'Ouvrez le menu du navigateur et choisissez « Installer l’application » ou « Ajouter à l’écran d’accueil ».';
                return;
            }

            deferredInstallPrompt.prompt();
            await deferredInstallPrompt.userChoice;
            deferredInstallPrompt = null;
            document.getElementById('install-app').hidden = true;
        });

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            deferredInstallPrompt = event;
            document.getElementById('install-app').hidden = false;
        });

        window.addEventListener('appinstalled', function () {
            document.getElementById('install-help').textContent = 'Présence a été ajoutée à votre écran d’accueil.';
        });

        prepareOfflineAccess();
    </script>

</body>
</html>
