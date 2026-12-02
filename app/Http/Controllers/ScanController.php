<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Participant;
use App\Services\QrService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * M5 — Contrôleur de scan QR.
 *
 * Deux routes, toutes deux protégées par auth :
 *   GET  /events/{event}/scan  → page de l'interface scanner
 *   POST /events/{event}/scan  → vérification + enregistrement → JSON
 *
 * Réponses JSON possibles (champ `status`) :
 *   ok           → pointage enregistré
 *   already      → déjà pointé ce jour
 *   wrong_day    → code d'un autre jour que le jour actuel de l'événement
 *   invalid      → signature invalide ou format incorrect
 *   not_found    → participant inconnu pour cet événement
 *   closed       → l'événement n'est pas en cours aujourd'hui
 */
class ScanController extends Controller
{
    // ─── GET : interface scanner ──────────────────────────────────────────────

    public function index(Event $event): View
    {
        $this->authorizeEvent($event);

        // Calculer le jour courant de l'événement (null si hors période)
        $todayNumber = $this->currentDayNumber($event);

        return view('scan.index', compact('event', 'todayNumber'));
    }

    // ─── POST : traitement du scan ────────────────────────────────────────────

    /**
     * Reçoit { "content": "uuid.day.signature" } en JSON ou form-data.
     * Répond toujours en JSON.
     */
    public function store(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEvent($event);

        // ── 1. Calculer le jour actuel de l'événement ──
        $todayNumber = $this->currentDayNumber($event);

        if ($todayNumber === null) {
            return $this->json('closed', "L'événement n'est pas en cours aujourd'hui.");
        }

        // ── 2. Récupérer le contenu QR ──
        $content = trim((string) $request->input('content', ''));

        if ($content === '') {
            return $this->json('invalid', 'Contenu QR vide.');
        }

        if (mb_strlen($content) > 128) {
            return $this->json('invalid', 'Contenu QR trop long.');
        }

        // ── 3. Vérifier la signature HMAC ──
        $parsed = QrService::parseAndVerify($content, $event->qr_secret);

        if (! $parsed['valid']) {
            $reason = $parsed['reason'] ?? 'unknown';

            return $this->json('invalid', "Code QR invalide ({$reason}).");
        }

        // ── 4. Vérifier que le jour encodé = jour actuel ──
        if ($parsed['day'] !== $todayNumber) {
            return $this->json('wrong_day', sprintf(
                'Ce code est pour le jour %d, mais nous sommes au jour %d.',
                $parsed['day'],
                $todayNumber,
            ));
        }

        // ── 5. Retrouver le participant dans cet événement ──
        $participant = Participant::where('event_id', $event->id)
            ->where('uuid', $parsed['uuid'])
            ->first();

        if ($participant === null) {
            return $this->json('not_found', 'Participant inconnu pour cet événement.');
        }

        // ── 6. Enregistrer le pointage (contrainte unique → doublon détecté) ──
        try {
            Attendance::create([
                'participant_id' => $participant->id,
                'day_number' => $todayNumber,
                'scanned_by' => $request->user()?->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->json('already', 'Participant déjà pointé aujourd\'hui.', $participant);
        }

        return $this->json('ok', 'Pointage enregistré.', $participant);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Retourne le numéro du jour actuel dans l'événement (1 = premier jour),
     * ou null si aujourd'hui est hors de la période de l'événement.
     */
    private function currentDayNumber(Event $event): ?int
    {
        $today = now()->startOfDay();
        $start = $event->start_date->startOfDay();
        $end = $start->copy()->addDays($event->days_count - 1)->endOfDay();

        if ($today->lt($start) || $today->gt($end)) {
            return null;
        }

        // days_count >= 1, day 1 = start_date
        return (int) $start->diffInDays($today) + 1;
    }

    /** Ensure that only the event owner can view or use its scanner. */
    private function authorizeEvent(Event $event): void
    {
        abort_unless($event->user_id === auth()->id(), 403);
        abort_if($event->archived_at !== null, 403);
    }

    /**
     * Construit une réponse JSON normalisée.
     *
     * @param  Participant|null  $participant  Données du participant (si identifié)
     */
    private function json(
        string $status,
        string $message,
        ?Participant $participant = null,
    ): JsonResponse {
        $data = [
            'status' => $status,
            'message' => $message,
        ];

        if ($participant !== null) {
            // On expose uniquement les champs utiles à l'affichage du feedback
            $keyCol = $participant->event?->key_column ?? '';
            $keyVal = $participant->answers[$keyCol] ?? '';

            $data['participant'] = [
                'uuid' => $participant->uuid,
                'key_label' => $keyCol,
                'key_value' => $keyVal,
                'answers' => $participant->answers,
            ];
        }

        $httpCode = match ($status) {
            'ok' => 200,
            'already' => 200,  // Pas une erreur serveur, juste un doublon
            'closed',
            'wrong_day',
            'not_found',
            'invalid' => 422,
            default => 500,
        };

        return response()->json($data, $httpCode);
    }
}
