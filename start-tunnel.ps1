# =============================================================
#  start-tunnel.ps1  — Lance Laravel + Cloudflare Tunnel
#  Usage : .\start-tunnel.ps1
#  Pré-requis : cloudflared.exe dans le PATH ou dans ce dossier
# =============================================================

$ErrorActionPreference = "Stop"
$port    = 8000
$envFile = Join-Path $PSScriptRoot ".env"

Write-Host ""
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host "  Présence App — Démarrage avec tunnel HTTPS" -ForegroundColor Cyan
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host ""

# --- 1. Vérifie cloudflared ---
$cloudflared = $null
if (Test-Path "$PSScriptRoot\cloudflared.exe") {
    $cloudflared = "$PSScriptRoot\cloudflared.exe"
} elseif (Get-Command cloudflared -ErrorAction SilentlyContinue) {
    $cloudflared = "cloudflared"
} else {
    Write-Host "❌  cloudflared introuvable !" -ForegroundColor Red
    Write-Host ""
    Write-Host "   Télécharge-le ici :" -ForegroundColor Yellow
    Write-Host "   https://github.com/cloudflare/cloudflared/releases/latest" -ForegroundColor Yellow
    Write-Host "   → Prends : cloudflared-windows-amd64.exe" -ForegroundColor Yellow
    Write-Host "   → Renomme-le cloudflared.exe et place-le dans ce dossier." -ForegroundColor Yellow
    Write-Host ""
    Read-Host "Appuie sur Entrée pour quitter"
    exit 1
}

# --- 2. Build les assets (css/js) ---
Write-Host "⚙️  Build des assets (npm run build)..." -ForegroundColor Yellow
Push-Location $PSScriptRoot
npm run build --silent
if ($LASTEXITCODE -ne 0) {
    Write-Host "❌  npm run build a échoué. Vérifie node/npm." -ForegroundColor Red
    Pop-Location; exit 1
}
Pop-Location
Write-Host "✅  Assets buildés." -ForegroundColor Green
Write-Host ""

# --- 3. Applique les migrations locales en attente ---
Write-Host "🗄️  Vérification et application des migrations..." -ForegroundColor Yellow
Push-Location $PSScriptRoot
php artisan migrate --no-interaction
$migrationExitCode = $LASTEXITCODE
Pop-Location
if ($migrationExitCode -ne 0) {
    Write-Host "❌  Migration échouée. Vérifie que MySQL est démarré et que .env pointe vers la base locale." -ForegroundColor Red
    exit 1
}
Write-Host "✅  Base de données prête." -ForegroundColor Green
Write-Host ""

# --- 4. Lance php artisan serve en arrière-plan ---
Write-Host "🚀  Lancement de Laravel sur http://127.0.0.1:$port ..." -ForegroundColor Yellow
$artisan = Start-Process -FilePath "php" `
    -ArgumentList "artisan","serve","--host=127.0.0.1","--port=$port" `
    -WorkingDirectory $PSScriptRoot `
    -PassThru -WindowStyle Minimized
Start-Sleep -Seconds 2
Write-Host "✅  Laravel démarré (PID $($artisan.Id))." -ForegroundColor Green
Write-Host ""

# --- 5. Lance cloudflared et capture l'URL ---
Write-Host "🌐  Ouverture du tunnel Cloudflare..." -ForegroundColor Yellow
Write-Host "    (attends 5-10 secondes...)" -ForegroundColor DarkGray
Write-Host ""

$tunnelUrl = $null
$logFile   = Join-Path $env:TEMP ("cloudflared_presapp_{0}.log" -f $PID)
Remove-Item -LiteralPath $logFile -Force -ErrorAction SilentlyContinue

$tunnel = Start-Process -FilePath $cloudflared `
    -ArgumentList "tunnel","--url","http://127.0.0.1:$port","--logfile",$logFile `
    -PassThru -WindowStyle Minimized

# Attend l'URL dans le log (max 20 secondes)
$deadline = (Get-Date).AddSeconds(20)
while ((Get-Date) -lt $deadline -and -not $tunnelUrl) {
    Start-Sleep -Milliseconds 500
    if (Test-Path $logFile) {
        $content = Get-Content $logFile -Raw -ErrorAction SilentlyContinue
        if ($content -match 'https://[a-z0-9\-]+\.trycloudflare\.com') {
            $tunnelUrl = $Matches[0]
        }
    }
}

if (-not $tunnelUrl) {
    # Fallback : demande à l'utilisateur
    Write-Host "⚠️  Impossible de détecter l'URL automatiquement." -ForegroundColor Yellow
    $tunnelUrl = Read-Host "   Colle ici l'URL https://xxxx.trycloudflare.com affichée dans la fenêtre cloudflared"
}

# --- 6. Met à jour APP_URL dans .env ---
Write-Host ""
Write-Host "🔧  Mise à jour de APP_URL dans .env ..." -ForegroundColor Yellow
$envContent = Get-Content $envFile -Raw
$envContent = $envContent -replace 'APP_URL=.*', "APP_URL=$tunnelUrl"
Set-Content -Path $envFile -Value $envContent -NoNewline
Write-Host "✅  APP_URL=$tunnelUrl" -ForegroundColor Green

# --- 7. Vide le cache de config Laravel ---
Write-Host "🧹  php artisan config:clear ..." -ForegroundColor Yellow
Push-Location $PSScriptRoot
php artisan config:clear | Out-Null
Pop-Location
Write-Host "✅  Cache vidé." -ForegroundColor Green

# --- 8. Affiche le résumé ---
Write-Host ""
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host "  🎉 TUNNEL ACTIF" -ForegroundColor Green
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "  🖥️  Sur ton PC :" -ForegroundColor White
Write-Host "      $tunnelUrl" -ForegroundColor Green
Write-Host ""
Write-Host "  📱  Sur ton téléphone (même URL) :" -ForegroundColor White
Write-Host "      $tunnelUrl" -ForegroundColor Green
Write-Host ""
Write-Host "  🔍  Page diagnostic (ouvre SUR LE TÉLÉPHONE) :" -ForegroundColor White
Write-Host "      $tunnelUrl/diag" -ForegroundColor Green
Write-Host ""
Write-Host "  🔑  Connexion organisateur :" -ForegroundColor White
Write-Host "      $tunnelUrl/login" -ForegroundColor Green
Write-Host ""
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host "  Ctrl+C pour tout arrêter" -ForegroundColor DarkGray
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host ""

# Ouvre automatiquement la page de diagnostic dans le navigateur du PC
Start-Process "$tunnelUrl/diag"

# --- 9. Attend Ctrl+C ---
try {
    Write-Host "En attente... (Ctrl+C pour arrêter)" -ForegroundColor DarkGray
    while ($true) { Start-Sleep -Seconds 5 }
} finally {
    Write-Host ""
    Write-Host "🛑  Arrêt en cours..." -ForegroundColor Yellow
    Stop-Process -Id $artisan.Id  -ErrorAction SilentlyContinue
    Stop-Process -Id $tunnel.Id   -ErrorAction SilentlyContinue
    # Remet APP_URL à localhost
    $envContent = Get-Content $envFile -Raw
    $envContent = $envContent -replace 'APP_URL=.*', "APP_URL=http://localhost:8000"
    Set-Content -Path $envFile -Value $envContent -NoNewline
    Push-Location $PSScriptRoot
    php artisan config:clear | Out-Null
    Pop-Location
    Write-Host "✅  APP_URL remis à http://localhost:8000. À bientôt !" -ForegroundColor Green
}
