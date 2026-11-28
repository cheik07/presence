<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Diagnostic — Présence App</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; padding: 1rem; }
        h1 { font-size: 1.4rem; font-weight: 700; color: #38bdf8; margin-bottom: 1.5rem; text-align: center; }
        h2 { font-size: 1rem; font-weight: 600; color: #94a3b8; margin-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; }
        .card { background: #1e293b; border-radius: 0.75rem; padding: 1.25rem; margin-bottom: 1rem; }
        .row { display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; border-bottom: 1px solid #334155; }
        .row:last-child { border-bottom: none; }
        .label { color: #94a3b8; font-size: 0.875rem; }
        .val { font-weight: 600; font-size: 0.875rem; }
        .ok   { color: #4ade80; }
        .warn { color: #facc15; }
        .err  { color: #f87171; }
        .btn { display: block; width: 100%; padding: 0.9rem; background: #3b82f6; color: #fff;
               border: none; border-radius: 0.5rem; font-size: 1rem; font-weight: 600;
               cursor: pointer; margin-top: 0.75rem; }
        .btn:active { background: #2563eb; }
        #camResult { margin-top: 0.75rem; font-size: 0.875rem; color: #94a3b8; min-height: 1.5rem; }
        video { width: 100%; border-radius: 0.5rem; margin-top: 0.75rem; display: none; background: #000; }
    </style>
</head>
<body>

<h1>🔍 Diagnostic — Présence App</h1>

{{-- ====== Bloc 1 : CE QUE LARAVEL VOIT ====== --}}
<div class="card">
    <h2>1 · Serveur Laravel</h2>

    @php
        $scheme   = request()->getScheme();
        $isHttps  = request()->isSecure();
        $appUrl   = config('app.url');
        $host     = request()->getHost();
        $ip       = request()->ip();
        $env      = app()->environment();
        $tz       = config('app.timezone');
        $now      = now()->format('Y-m-d H:i:s T');
    @endphp

    <div class="row">
        <span class="label">Protocole détecté</span>
        <span class="val {{ $isHttps ? 'ok' : 'err' }}">
            {{ strtoupper($scheme) }}
            {{ $isHttps ? '✅ HTTPS' : '❌ HTTP (caméra bloquée)' }}
        </span>
    </div>
    <div class="row">
        <span class="label">APP_URL (.env)</span>
        <span class="val {{ str_starts_with($appUrl,'https') ? 'ok' : 'warn' }}">{{ $appUrl }}</span>
    </div>
    <div class="row">
        <span class="label">Hôte de la requête</span>
        <span class="val">{{ $host }}</span>
    </div>
    <div class="row">
        <span class="label">IP client</span>
        <span class="val">{{ $ip }}</span>
    </div>
    <div class="row">
        <span class="label">Environnement</span>
        <span class="val {{ $env === 'local' ? 'warn' : 'ok' }}">{{ $env }}</span>
    </div>
    <div class="row">
        <span class="label">Heure serveur</span>
        <span class="val">{{ $now }}</span>
    </div>
    <div class="row">
        <span class="label">Lien de scan généré</span>
        <span class="val {{ str_starts_with(url('/events/test/scan'),'https') ? 'ok' : 'err' }}">
            {{ url('/events/test/scan') }}
        </span>
    </div>
</div>

{{-- ====== Bloc 2 : CE QUE LE NAVIGATEUR VOIT ====== --}}
<div class="card">
    <h2>2 · Navigateur (JavaScript)</h2>
    <div class="row">
        <span class="label">HTTPS (window.location)</span>
        <span class="val" id="jsHttps">—</span>
    </div>
    <div class="row">
        <span class="label">BarcodeDetector (natif)</span>
        <span class="val" id="jsBarcodeDetector">—</span>
    </div>
    <div class="row">
        <span class="label">Service Worker</span>
        <span class="val" id="jsSw">—</span>
    </div>
    <div class="row">
        <span class="label">Stockage local (localStorage)</span>
        <span class="val" id="jsStorage">—</span>
    </div>
    <div class="row">
        <span class="label">Vibration API</span>
        <span class="val" id="jsVibration">—</span>
    </div>
    <div class="row">
        <span class="label">User Agent</span>
        <span class="val" id="jsUA" style="font-size:0.7rem;text-align:right;max-width:60%;">—</span>
    </div>
</div>

{{-- ====== Bloc 3 : TEST CAMÉRA ====== --}}
<div class="card">
    <h2>3 · Test caméra</h2>
    <p style="font-size:0.8rem;color:#94a3b8;margin-bottom:0.5rem;">
        La caméra ne s'ouvre que si HTTPS est actif (ou localhost).
    </p>
    <button class="btn" id="btnCam">📷 Ouvrir la caméra</button>
    <div id="camResult"></div>
    <video id="camVideo" autoplay playsinline muted></video>
</div>

{{-- ====== Bloc 4 : LIENS RAPIDES ====== --}}
<div class="card">
    <h2>4 · Liens rapides</h2>
    <div class="row">
        <span class="label">Accueil</span>
        <span class="val"><a href="{{ url('/') }}" style="color:#38bdf8;">{{ url('/') }}</a></span>
    </div>
    <div class="row">
        <span class="label">Login</span>
        <span class="val"><a href="{{ route('login') }}" style="color:#38bdf8;">{{ route('login') }}</a></span>
    </div>
    <div class="row">
        <span class="label">Register</span>
        <span class="val"><a href="{{ route('register') }}" style="color:#38bdf8;">{{ route('register') }}</a></span>
    </div>
    <div class="row">
        <span class="label">Dashboard</span>
        <span class="val"><a href="{{ route('dashboard') }}" style="color:#38bdf8;">{{ route('dashboard') }}</a></span>
    </div>
</div>

<script>
// --- Bloc 2 : détection navigateur ---
document.addEventListener('DOMContentLoaded', () => {
    const ok   = txt => `<span class="ok">✅ ${txt}</span>`;
    const warn = txt => `<span class="warn">⚠️ ${txt}</span>`;
    const err  = txt => `<span class="err">❌ ${txt}</span>`;

    // HTTPS
    const isHttps = location.protocol === 'https:';
    document.getElementById('jsHttps').innerHTML =
        isHttps ? ok('Oui — caméra autorisée') : err('Non — caméra bloquée');

    // BarcodeDetector
    document.getElementById('jsBarcodeDetector').innerHTML =
        'BarcodeDetector' in window ? ok('Oui (natif)') : warn('Non (fallback jsQR utilisé)');

    // Service Worker
    document.getElementById('jsSw').innerHTML =
        'serviceWorker' in navigator ? ok('Supporté') : err('Non supporté');

    // localStorage
    try { localStorage.setItem('_diag', '1'); localStorage.removeItem('_diag');
          document.getElementById('jsStorage').innerHTML = ok('Disponible'); }
    catch (e) { document.getElementById('jsStorage').innerHTML = err('Bloqué'); }

    // Vibration
    document.getElementById('jsVibration').innerHTML =
        'vibrate' in navigator ? ok('Oui') : warn('Non (iOS Safari)');

    // UA
    document.getElementById('jsUA').textContent = navigator.userAgent.slice(0, 80);

    // --- Bloc 3 : test caméra ---
    document.getElementById('btnCam').addEventListener('click', async () => {
        const result = document.getElementById('camResult');
        const video  = document.getElementById('camVideo');
        result.innerHTML = '⏳ Demande d\'accès à la caméra…';
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment' }
            });
            video.srcObject = stream;
            video.style.display = 'block';
            result.innerHTML = '<span class="ok">✅ Caméra ouverte ! Le scanner QR fonctionnera.</span>';
            if (navigator.vibrate) navigator.vibrate(100);
        } catch (err) {
            video.style.display = 'none';
            if (err.name === 'NotAllowedError') {
                result.innerHTML = '<span class="err">❌ Permission refusée. Autorise la caméra dans les réglages du navigateur.</span>';
            } else if (err.name === 'NotFoundError') {
                result.innerHTML = '<span class="err">❌ Aucune caméra trouvée sur cet appareil.</span>';
            } else {
                result.innerHTML = `<span class="err">❌ ${err.name}: ${err.message}</span>`;
            }
        }
    });
});
</script>

</body>
</html>
