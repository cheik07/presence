<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Participant;
use App\Models\User;
use App\Services\QrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * M5 — Tests d'acceptation du contrôleur de scan.
 *
 * Couverture :
 *   ✓ scan valide               → 200, status=ok, attendance créée
 *   ✓ doublon même jour         → 200, status=already, 1 seul enregistrement
 *   ✓ mauvais jour QR           → 422, status=wrong_day
 *   ✓ signature falsifiée       → 422, status=invalid
 *   ✓ format invalide           → 422, status=invalid
 *   ✓ participant inconnu       → 422, status=not_found
 *   ✓ hors période événement    → 422, status=closed
 *   ✓ non authentifié           → 302 redirect (auth guard)
 *   ✓ GET scanner               → 200, page visible
 */
class ScanTest extends TestCase
{
    use RefreshDatabase;

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Crée un événement dont le premier jour est AUJOURD'HUI par défaut.
     */
    private function makeEvent(array $overrides = []): Event
    {
        $user = User::factory()->create();

        return Event::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Scan Test Event',
            'start_date' => now()->toDateString(),   // aujourd'hui = jour 1
            'days_count' => 2,
            'registration_open' => false,
            'columns_def' => [
                ['key' => 'nom', 'header' => 'Nom', 'type' => 'text', 'required' => true],
            ],
            'key_column' => 'nom',
        ], $overrides));
    }

    /**
     * Crée un participant lié à l'événement et retourne le contenu QR du jour $day.
     */
    private function makeParticipantQr(Event $event, int $day = 1): array
    {
        $participant = Participant::create([
            'event_id' => $event->id,
            'answers' => ['nom' => 'Traoré Aminata'],
            'key_value' => 'traoré aminata',
        ]);

        $content = QrService::generate($participant->uuid, $day, $event->qr_secret);

        return [$participant, $content];
    }

    /** Poste un scan en tant qu'utilisateur authentifié. */
    private function postScan(Event $event, string $content, ?User $user = null): TestResponse
    {
        $user ??= $event->user;

        return $this->actingAs($user)
            ->postJson(route('scan.store', $event), ['content' => $content]);
    }

    // ─── Authentification ─────────────────────────────────────────────────────

    /** Sans auth → redirection (guard auth) */
    public function test_unauthenticated_post_is_redirected(): void
    {
        $event = $this->makeEvent();
        $this->postJson(route('scan.store', $event), ['content' => 'x'])
            ->assertStatus(401);
    }

    /** Sans auth → GET redirige vers login */
    public function test_unauthenticated_get_is_redirected(): void
    {
        $event = $this->makeEvent();
        $this->get(route('scan.index', $event))
            ->assertRedirect(route('login'));
    }

    // ─── GET : interface scanner ───────────────────────────────────────────────

    /** La page de scan s'affiche avec le titre de l'événement */
    public function test_scan_page_is_accessible(): void
    {
        $event = $this->makeEvent();
        $user = $event->user;

        $this->actingAs($user)
            ->get(route('scan.index', $event))
            ->assertStatus(200)
            ->assertSee($event->title)
            ->assertSee('organizer.webmanifest', false)
            ->assertDontSee('cdn.jsdelivr.net');
    }

    public function test_other_user_cannot_access_or_scan_event(): void
    {
        $event = $this->makeEvent();
        [, $content] = $this->makeParticipantQr($event);
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('scan.index', $event))->assertForbidden();
        $this->actingAs($other)->postJson(route('scan.store', $event), ['content' => $content])->assertForbidden();
    }

    public function test_archived_event_cannot_be_scanned(): void
    {
        $event = $this->makeEvent();
        [, $content] = $this->makeParticipantQr($event);
        $event->forceFill(['archived_at' => now()])->save();

        $this->actingAs($event->user)
            ->get(route('scan.index', $event))
            ->assertForbidden();

        $this->actingAs($event->user)
            ->postJson(route('scan.store', $event), ['content' => $content])
            ->assertForbidden();
    }

    // ─── Scan valide ──────────────────────────────────────────────────────────

    /** Scan valide aujourd'hui → status=ok, attendance créée en base */
    public function test_valid_scan_today_records_attendance(): void
    {
        $event = $this->makeEvent(['start_date' => now()->toDateString()]);
        [$participant, $content] = $this->makeParticipantQr($event, 1);

        $response = $this->postScan($event, $content);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok');

        $this->assertDatabaseHas('attendances', [
            'participant_id' => $participant->id,
            'day_number' => 1,
        ]);
    }

    /** La réponse ok contient les données du participant */
    public function test_ok_response_contains_participant_data(): void
    {
        $event = $this->makeEvent();
        [, $content] = $this->makeParticipantQr($event, 1);

        $response = $this->postScan($event, $content);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['participant' => ['uuid', 'answers']]);
    }

    // ─── Doublon ─────────────────────────────────────────────────────────────

    /** Deuxième scan du même participant le même jour → status=already */
    public function test_duplicate_scan_same_day_returns_already(): void
    {
        $event = $this->makeEvent();
        [$participant, $content] = $this->makeParticipantQr($event, 1);

        $user = $event->user;

        // Premier scan
        $this->actingAs($user)->postJson(route('scan.store', $event), ['content' => $content]);
        $this->assertDatabaseCount('attendances', 1);

        // Deuxième scan identique
        $response = $this->actingAs($user)->postJson(route('scan.store', $event), ['content' => $content]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'already');

        // Toujours 1 seul enregistrement
        $this->assertDatabaseCount('attendances', 1);
    }

    // ─── Mauvais jour ────────────────────────────────────────────────────────

    /**
     * Code QR signé pour le jour 2, scanné alors que nous sommes au jour 1
     * → status=wrong_day.
     */
    public function test_qr_for_wrong_day_is_rejected(): void
    {
        // Événement 2 jours commençant aujourd'hui → jour actuel = 1
        $event = $this->makeEvent(['days_count' => 2, 'start_date' => now()->toDateString()]);

        // Code QR généré pour le jour 2
        [, $contentDay2] = $this->makeParticipantQr($event, 2);

        $response = $this->postScan($event, $contentDay2);

        $response->assertStatus(422)
            ->assertJsonPath('status', 'wrong_day');

        $this->assertDatabaseCount('attendances', 0);
    }

    // ─── QR falsifié ─────────────────────────────────────────────────────────

    /** Signature modifiée d'un seul caractère → status=invalid */
    public function test_forged_signature_is_rejected(): void
    {
        $event = $this->makeEvent();
        [, $content] = $this->makeParticipantQr($event, 1);

        // Modifier le dernier char de la signature
        $parts = explode('.', $content);
        $parts[2] = substr($parts[2], 0, -1).($parts[2][-1] === 'A' ? 'B' : 'A');
        $forged = implode('.', $parts);

        $response = $this->postScan($event, $forged);

        $response->assertStatus(422)
            ->assertJsonPath('status', 'invalid');
    }

    /** Day tampered (changé sans re-signer) → status=invalid */
    public function test_day_tampering_is_rejected(): void
    {
        $event = $this->makeEvent(['days_count' => 2]);
        [, $content] = $this->makeParticipantQr($event, 1);

        // Changer le jour de 1 à 2 sans toucher la signature
        $parts = explode('.', $content);
        $parts[1] = '2';
        $tampered = implode('.', $parts);

        $response = $this->postScan($event, $tampered);

        $response->assertStatus(422)
            ->assertJsonPath('status', 'invalid');
    }

    // ─── Format invalide ──────────────────────────────────────────────────────

    /** Contenu vide → status=invalid */
    public function test_empty_content_is_invalid(): void
    {
        $event = $this->makeEvent();

        $this->postScan($event, '')
            ->assertStatus(422)
            ->assertJsonPath('status', 'invalid');
    }

    /** Contenu arbitraire → status=invalid */
    public function test_garbage_content_is_invalid(): void
    {
        $event = $this->makeEvent();

        $this->postScan($event, 'pas-un-qr-code')
            ->assertStatus(422)
            ->assertJsonPath('status', 'invalid');
    }

    // ─── Participant inconnu ──────────────────────────────────────────────────

    /** UUID valide mais inconnu dans cet événement → status=not_found */
    public function test_unknown_participant_returns_not_found(): void
    {
        $event = $this->makeEvent();
        $fakeUuid = (string) Str::uuid();

        // Générer un code avec un UUID qui n'existe pas en base
        $content = QrService::generate($fakeUuid, 1, $event->qr_secret);

        $this->postScan($event, $content)
            ->assertStatus(422)
            ->assertJsonPath('status', 'not_found');
    }

    // ─── Hors période ────────────────────────────────────────────────────────

    /** Événement dont la période est passée → status=closed */
    public function test_scan_outside_event_period_returns_closed(): void
    {
        // Événement hier seulement (1 jour)
        $event = $this->makeEvent([
            'start_date' => now()->subDay()->toDateString(),
            'days_count' => 1,
        ]);
        [, $content] = $this->makeParticipantQr($event, 1);

        $this->postScan($event, $content)
            ->assertStatus(422)
            ->assertJsonPath('status', 'closed');
    }

    /** Événement qui commence demain → status=closed */
    public function test_scan_before_event_starts_returns_closed(): void
    {
        $event = $this->makeEvent(['start_date' => now()->addDay()->toDateString()]);
        [, $content] = $this->makeParticipantQr($event, 1);

        $this->postScan($event, $content)
            ->assertStatus(422)
            ->assertJsonPath('status', 'closed');
    }

    // ─── Multi-jours ─────────────────────────────────────────────────────────

    /** Deux participants peuvent être pointés le même jour */
    public function test_two_participants_scanned_same_day(): void
    {
        $event = $this->makeEvent();
        $user = $event->user;

        // Deux participants distincts (key_value différentes)
        $p1 = Participant::create([
            'event_id' => $event->id,
            'answers' => ['nom' => 'Traoré Aminata'],
            'key_value' => 'traoré aminata',
        ]);
        $p2 = Participant::create([
            'event_id' => $event->id,
            'answers' => ['nom' => 'Kaboré Ibrahim'],
            'key_value' => 'kaboré ibrahim',
        ]);

        $c1 = QrService::generate($p1->uuid, 1, $event->qr_secret);
        $c2 = QrService::generate($p2->uuid, 1, $event->qr_secret);

        $this->actingAs($user)->postJson(route('scan.store', $event), ['content' => $c1])
            ->assertJsonPath('status', 'ok');
        $this->actingAs($user)->postJson(route('scan.store', $event), ['content' => $c2])
            ->assertJsonPath('status', 'ok');

        $this->assertDatabaseCount('attendances', 2);
    }
}
