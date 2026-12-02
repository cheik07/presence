<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scanner — {{ $event->title }}</title>
    <meta name="description" content="Interface de scan QR pour {{ $event->title }}">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Présence">
    <link rel="manifest" href="{{ asset('organizer.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/presence-192.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/scan.js'])
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        if ('serviceWorker' in navigator && window.isSecureContext) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/service-worker.js')
                    .catch((error) => console.error('Impossible d’activer le mode PWA organisateur.', error));
            });
        }
    </script>

    <style>
        :root {
            --indigo-600: #4f46e5;
            --indigo-700: #4338ca;
            --indigo-900: #312e81;
            --green-500:  #22c55e;
            --amber-500:  #f59e0b;
            --red-500:    #ef4444;
        }

        body { font-family: 'Figtree', sans-serif; background: #0f0f1a; color: #f1f5f9; }

        /* ── Viewfinder ── */
        #video-wrap {
            position: relative;
            width: 100%;
            max-width: 420px;
            aspect-ratio: 1;
            overflow: hidden;
            border-radius: 1.25rem;
            background: #1e1b4b;
            box-shadow: 0 0 0 3px rgba(99,102,241,.4), 0 20px 60px rgba(0,0,0,.6);
        }
        #video {
            width: 100%; height: 100%;
            object-fit: cover;
            display: block;
        }

        /* Viseur animé */
        #viewfinder {
            position: absolute; inset: 0;
            pointer-events: none;
        }
        .vf-corner {
            position: absolute;
            width: 28px; height: 28px;
            border-color: #818cf8;
            border-style: solid;
        }
        .vf-corner.tl { top:16px;  left:16px;  border-width:3px 0 0 3px; border-radius: 6px 0 0 0; }
        .vf-corner.tr { top:16px;  right:16px; border-width:3px 3px 0 0; border-radius: 0 6px 0 0; }
        .vf-corner.bl { bottom:16px; left:16px;  border-width:0 0 3px 3px; border-radius: 0 0 0 6px; }
        .vf-corner.br { bottom:16px; right:16px; border-width:0 3px 3px 0; border-radius: 0 0 6px 0; }

        /* Ligne de scan animée */
        #scan-line {
            position: absolute; left: 16px; right: 16px; height: 2px;
            background: linear-gradient(90deg, transparent, #818cf8, transparent);
            border-radius: 2px;
            animation: scanAnim 2.2s ease-in-out infinite;
            box-shadow: 0 0 8px #818cf8;
        }
        @keyframes scanAnim {
            0%   { top: 16px;  opacity: 0; }
            10%  { opacity: 1; }
            90%  { opacity: 1; }
            100% { top: calc(100% - 18px); opacity: 0; }
        }

        /* ── Feedback ── */
        #feedback {
            transition: all .25s ease;
            border-radius: 1rem;
            font-weight: 600;
            font-size: .95rem;
            text-align: center;
            padding: 1rem 1.25rem;
            min-height: 60px;
            display: flex; align-items: center; justify-content: center; gap: .6rem;
        }
        #feedback.ok       { background: rgba(34,197,94,.15);  border: 1px solid rgba(34,197,94,.4);  color: #86efac; }
        #feedback.already  { background: rgba(245,158,11,.12); border: 1px solid rgba(245,158,11,.35); color: #fcd34d; }
        #feedback.error    { background: rgba(239,68,68,.12);  border: 1px solid rgba(239,68,68,.35);  color: #fca5a5; }
        #feedback.idle     { background: rgba(255,255,255,.04); border: 1px solid rgba(255,255,255,.08); color: #94a3b8; }
        #feedback.scanning { background: rgba(99,102,241,.1);  border: 1px solid rgba(99,102,241,.3);  color: #a5b4fc; }

        /* ── Participant card ── */
        #participant-card {
            display: none;
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 1rem;
            padding: 1rem 1.25rem;
        }
        #participant-card.visible { display: block; }

        /* ── Compteur ── */
        .stat-box {
            background: rgba(255,255,255,.05);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: .875rem;
            padding: .75rem 1rem;
            text-align: center;
        }
        .stat-num  { font-size: 1.75rem; font-weight: 700; color: #a5b4fc; line-height: 1; }
        .stat-label { font-size: .7rem; color: #64748b; text-transform: uppercase; letter-spacing: .06em; margin-top: .25rem; }

        /* ── Bouton pause ── */
        #btn-pause {
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.12);
            color: #94a3b8;
            border-radius: .75rem;
            padding: .5rem 1rem;
            font-size: .8rem;
            cursor: pointer;
            transition: all .15s;
        }
        #btn-pause:hover { background: rgba(255,255,255,.12); color: #e2e8f0; }
        #btn-pause.paused { border-color: rgba(99,102,241,.5); color: #818cf8; }

        /* ── Jour badge ── */
        .day-badge {
            display: inline-flex; align-items: center; gap: .4rem;
            background: rgba(99,102,241,.18);
            border: 1px solid rgba(99,102,241,.35);
            color: #a5b4fc;
            border-radius: 9999px;
            padding: .3rem .9rem;
            font-size: .78rem;
            font-weight: 600;
        }
        .day-badge.closed { background: rgba(239,68,68,.12); border-color: rgba(239,68,68,.3); color: #fca5a5; }

        @keyframes popIn {
            from { transform: scale(.85); opacity: 0; }
            to   { transform: scale(1);   opacity: 1; }
        }
        .pop-in { animation: popIn .22s cubic-bezier(.34,1.56,.64,1) both; }
    </style>
</head>
<body class="min-h-screen">

<div class="max-w-md mx-auto px-4 py-6 space-y-5">

    {{-- ── En-tête ── --}}
    <div class="flex items-start justify-between">
        <div>
            <a href="{{ route('events.show', $event) }}"
               class="text-xs text-indigo-400 hover:text-indigo-300 flex items-center gap-1 mb-2 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/>
                </svg>
                Retour
            </a>
            <h1 class="text-lg font-bold text-white leading-tight">{{ $event->title }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $event->start_date->translatedFormat('d F Y') }}
                @if ($event->days_count > 1) — {{ $event->days_count }} jours @endif
            </p>
        </div>

        {{-- Badge jour actuel --}}
        @if ($todayNumber !== null)
            <span class="day-badge shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25"/>
                </svg>
                Jour {{ $todayNumber }} / {{ $event->days_count }}
            </span>
        @else
            <span class="day-badge closed shrink-0">Hors période</span>
        @endif
    </div>

    {{-- ── Statistiques ── --}}
    <div class="grid grid-cols-3 gap-3" id="stats">
        <div class="stat-box">
            <div class="stat-num" id="cnt-ok">0</div>
            <div class="stat-label">Pointés</div>
        </div>
        <div class="stat-box">
            <div class="stat-num" id="cnt-already" style="color:#fcd34d">0</div>
            <div class="stat-label">Doublons</div>
        </div>
        <div class="stat-box">
            <div class="stat-num" id="cnt-error" style="color:#fca5a5">0</div>
            <div class="stat-label">Erreurs</div>
        </div>
    </div>

    {{-- ── Viewfinder ── --}}
    <div class="flex flex-col items-center gap-4">
        <div id="video-wrap">
            <video id="video" autoplay playsinline muted></video>
            <canvas id="canvas" style="display:none"></canvas>
            <div id="viewfinder">
                <div class="vf-corner tl"></div>
                <div class="vf-corner tr"></div>
                <div class="vf-corner bl"></div>
                <div class="vf-corner br"></div>
                <div id="scan-line"></div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button id="btn-pause" onclick="togglePause()">⏸ Pause</button>
            <span id="engine-badge" class="text-xs text-slate-600 font-mono"></span>
        </div>
    </div>

    {{-- ── Feedback ── --}}
    <div id="feedback" class="idle">
        <span id="feedback-icon">📷</span>
        <span id="feedback-msg">Pointez la caméra vers un QR code</span>
    </div>

    {{-- ── Carte participant (après scan réussi) ── --}}
    <div id="participant-card">
        <p class="text-xs text-slate-500 mb-2 uppercase tracking-widest font-semibold">Participant identifié</p>
        <div id="participant-info" class="space-y-1"></div>
    </div>

    {{-- ── Log des scans ── --}}
    <div>
        <p class="text-xs text-slate-600 uppercase tracking-widest font-semibold mb-2">Derniers scans</p>
        <ul id="scan-log" class="space-y-1.5 text-sm"></ul>
        <p id="log-empty" class="text-xs text-slate-700 italic">Aucun scan pour l'instant.</p>
    </div>

</div>

<script>
// ── Configuration ──────────────────────────────────────────────────────────
const SCAN_URL   = "{{ route('scan.store', $event) }}";
const CSRF_TOKEN = document.querySelector('meta[name=csrf-token]').content;
const TODAY_DAY  = {{ $todayNumber ?? 'null' }};

// Cooldown entre deux scans du même contenu (ms)
const COOLDOWN_MS = 3000;

// ── État ───────────────────────────────────────────────────────────────────
let paused        = false;
let scanning      = false;
let lastContent   = '';
let lastContentAt = 0;
let counters      = { ok: 0, already: 0, error: 0 };
let usingNative   = false;
let detector      = null;
let rafId         = null;

// ── Démarrage caméra ───────────────────────────────────────────────────────
async function startCamera() {
    const video = document.getElementById('video');
    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment', width: { ideal: 1280 } },
            audio: false,
        });
        video.srcObject = stream;
        await video.play();
        initDetector();
    } catch (err) {
        setFeedback('error', '❌', 'Accès caméra refusé : ' + err.message);
    }
}

// ── Choisir le moteur de décodage ─────────────────────────────────────────
function initDetector() {
    if ('BarcodeDetector' in window) {
        BarcodeDetector.getSupportedFormats().then(formats => {
            if (formats.includes('qr_code')) {
                detector    = new BarcodeDetector({ formats: ['qr_code'] });
                usingNative = true;
                document.getElementById('engine-badge').textContent = 'BarcodeDetector ✓';
                scheduleNativeScan();
                return;
            }
            startJsQrFallback();
        });
    } else {
        startJsQrFallback();
    }
}

async function startJsQrFallback() {
    try {
        await waitForJsQR();
        document.getElementById('engine-badge').textContent = 'jsQR local';
        startJsQrLoop();
    } catch (error) {
        setFeedback('error', '❌', error.message);
    }
}

function waitForJsQR() {
    if (typeof window.jsQR === 'function') {
        return Promise.resolve();
    }

    return new Promise((resolve, reject) => {
        const timeout = setTimeout(() => {
            reject(new Error('La bibliothèque locale jsQR n’a pas pu être chargée.'));
        }, 10000);

        window.addEventListener('presence:jsqr-ready', () => {
            clearTimeout(timeout);
            resolve();
        }, { once: true });
    });
}

// ── Moteur 1 : BarcodeDetector (Chrome/Android) ───────────────────────────
async function scheduleNativeScan() {
    if (paused) { setTimeout(scheduleNativeScan, 300); return; }
    const video = document.getElementById('video');
    if (video.readyState >= 2 && !scanning) {
        try {
            const barcodes = await detector.detect(video);
            if (barcodes.length > 0) {
                handleContent(barcodes[0].rawValue);
            }
        } catch (_) {}
    }
    rafId = requestAnimationFrame(scheduleNativeScan);
}

// ── Moteur 2 : jsQR (fallback canvas) ─────────────────────────────────────
function startJsQrLoop() {
    const video  = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const ctx    = canvas.getContext('2d', { willReadFrequently: true });

    function tick() {
        rafId = requestAnimationFrame(tick);
        if (paused || scanning || video.readyState < 2) return;

        canvas.width  = video.videoWidth;
        canvas.height = video.videoHeight;
        ctx.drawImage(video, 0, 0);

        const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const result  = window.jsQR(imgData.data, imgData.width, imgData.height, {
            inversionAttempts: 'dontInvert',
        });
        if (result) handleContent(result.data);
    }
    tick();
}

// ── Traitement du contenu détecté ─────────────────────────────────────────
async function handleContent(content) {
    const now = Date.now();

    // Anti-doublon local : ignorer si même contenu dans les COOLDOWN_MS
    if (content === lastContent && now - lastContentAt < COOLDOWN_MS) return;

    lastContent   = content;
    lastContentAt = now;
    scanning      = true;

    setFeedback('scanning', '⏳', 'Vérification en cours…');

    try {
        const res  = await fetch(SCAN_URL, {
            method:  'POST',
            headers: {
                'Content-Type':  'application/json',
                'Accept':        'application/json',
                'X-CSRF-TOKEN':  CSRF_TOKEN,
            },
            body: JSON.stringify({ content }),
        });

        const data = await res.json();
        handleResponse(data);
    } catch (err) {
        setFeedback('error', '🌐', 'Erreur réseau : ' + err.message);
        counters.error++;
        updateCounters();
    } finally {
        // Ré-activer après le cooldown
        setTimeout(() => { scanning = false; }, COOLDOWN_MS);
    }
}

// ── Interprétation de la réponse ──────────────────────────────────────────
function handleResponse(data) {
    switch (data.status) {
        case 'ok':
            setFeedback('ok', '✅', data.message);
            showParticipant(data.participant);
            addLog('ok', data.participant);
            counters.ok++;
            vibrate([100, 50, 100]);
            break;

        case 'already':
            setFeedback('already', '⚠️', data.message);
            showParticipant(data.participant);
            addLog('already', data.participant);
            counters.already++;
            vibrate([200]);
            break;

        default:
            setFeedback('error', '❌', data.message ?? 'Erreur inconnue');
            hideParticipant();
            addLog('error', null, data.message);
            counters.error++;
            vibrate([500]);
    }

    updateCounters();
}

// ── UI helpers ─────────────────────────────────────────────────────────────
function setFeedback(type, icon, msg) {
    const el = document.getElementById('feedback');
    el.className = 'pop-in ' + type;
    document.getElementById('feedback-icon').textContent = icon;
    document.getElementById('feedback-msg').textContent  = msg;

    // Remettre en mode idle après 4s (sauf scanning)
    if (type !== 'scanning') {
        clearTimeout(el._timer);
        el._timer = setTimeout(() => {
            el.className = 'idle';
            document.getElementById('feedback-icon').textContent = '📷';
            document.getElementById('feedback-msg').textContent  = 'Pointez la caméra vers un QR code';
        }, 4000);
    }
}

function showParticipant(p) {
    if (!p) return;
    const card = document.getElementById('participant-card');
    const info = document.getElementById('participant-info');
    card.classList.add('visible');

    info.replaceChildren();
    for (const [key, value] of Object.entries(p.answers ?? {})) {
        const row = document.createElement('div');
        row.className = 'flex justify-between gap-4';

        const label = document.createElement('span');
        label.className = 'text-xs text-slate-500';
        label.textContent = key;

        const field = document.createElement('span');
        field.className = 'text-sm font-semibold text-slate-200 text-right';
        field.textContent = String(value ?? '');

        row.append(label, field);
        info.append(row);
    }
}

function hideParticipant() {
    document.getElementById('participant-card').classList.remove('visible');
}

function addLog(type, participant, errorMsg) {
    const log   = document.getElementById('scan-log');
    const empty = document.getElementById('log-empty');
    empty.style.display = 'none';

    const icon  = type === 'ok' ? '✅' : type === 'already' ? '⚠️' : '❌';
    const label = participant
        ? Object.values(participant.answers ?? {}).slice(0, 2).join(' · ')
        : (errorMsg ?? 'Erreur');

    const time  = new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });

    const li = document.createElement('li');
    li.className = 'flex items-center justify-between gap-2 text-xs py-1.5 border-b border-white/5';
    const summary = document.createElement('span');
    const summaryText = document.createElement('span');
    summaryText.className = 'text-slate-300';
    summaryText.textContent = label;
    summary.append(`${icon} `, summaryText);

    const timestamp = document.createElement('span');
    timestamp.className = 'text-slate-600 font-mono shrink-0';
    timestamp.textContent = time;
    li.append(summary, timestamp);

    log.prepend(li);

    // Limiter à 20 entrées
    while (log.children.length > 20) log.removeChild(log.lastChild);
}

function updateCounters() {
    document.getElementById('cnt-ok').textContent     = counters.ok;
    document.getElementById('cnt-already').textContent = counters.already;
    document.getElementById('cnt-error').textContent   = counters.error;
}

function togglePause() {
    paused = !paused;
    const btn = document.getElementById('btn-pause');
    btn.textContent = paused ? '▶ Reprendre' : '⏸ Pause';
    btn.classList.toggle('paused', paused);

    const scanLine = document.getElementById('scan-line');
    scanLine.style.animationPlayState = paused ? 'paused' : 'running';

    if (paused) {
        setFeedback('idle', '⏸', 'Scanner en pause');
    } else {
        setFeedback('idle', '📷', 'Pointez la caméra vers un QR code');
    }
}

function vibrate(pattern) {
    if ('vibrate' in navigator) navigator.vibrate(pattern);
}

// ── Alerte si hors période ─────────────────────────────────────────────────
if (TODAY_DAY === null) {
    setFeedback('error', '📅', "L'événement n'est pas en cours aujourd'hui — les scans seront refusés.");
}

// ── Démarrage ─────────────────────────────────────────────────────────────
startCamera();
</script>
</body>
</html>
