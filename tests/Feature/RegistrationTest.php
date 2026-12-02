<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests d'acceptation du module M2.
 *
 * Critère clé : même téléphone deux fois → refus.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function makeEvent(array $overrides = []): Event
    {
        $user = User::factory()->create();

        return Event::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Formation test',
            'start_date' => now()->addDay()->toDateString(),
            'days_count' => 2,
            'registration_open' => true,
            'columns_def' => [
                ['key' => 'telephone', 'header' => 'Téléphone', 'type' => 'phone',  'required' => true],
                ['key' => 'nom',       'header' => 'Nom',       'type' => 'text',   'required' => true],
                ['key' => 'age',       'header' => 'Âge',       'type' => 'number', 'required' => false],
            ],
            'key_column' => 'telephone',
        ], $overrides));
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'fields' => [
                'telephone' => '70 00 00 01',
                'nom' => 'Kaboré Issaka',
                'age' => '35',
            ],
        ], $overrides);
    }

    // ─── Formulaire public ───────────────────────────────────────────────────

    /** Le formulaire s'affiche pour un événement existant */
    public function test_registration_form_is_accessible(): void
    {
        $event = $this->makeEvent();

        $response = $this->get("/e/{$event->public_code}");

        $response->assertStatus(200);
        $response->assertSee($event->title);
        $response->assertSee('Téléphone');
        $response->assertSee('Nom');
    }

    /** Un code inexistant renvoie 404 */
    public function test_unknown_code_returns_404(): void
    {
        $response = $this->get('/e/code-inexistant');
        $response->assertStatus(404);
    }

    /** Inscriptions fermées : le formulaire affiche le message de fermeture */
    public function test_closed_event_shows_closed_message(): void
    {
        $event = $this->makeEvent(['registration_open' => false]);

        $response = $this->get("/e/{$event->public_code}");

        $response->assertStatus(200);
        $response->assertSee('Inscriptions fermées');
    }

    // ─── Inscription valide ───────────────────────────────────────────────────

    /** Une inscription valide crée un participant et redirige vers le succès */
    public function test_valid_registration_creates_participant(): void
    {
        $event = $this->makeEvent();

        $response = $this->post("/e/{$event->public_code}", $this->validPayload());

        $response->assertRedirect();
        $this->assertDatabaseHas('participants', [
            'event_id' => $event->id,
            'key_value' => '70000001', // normalisé : chiffres uniquement
        ]);
    }

    /** La valeur clé est bien normalisée (espaces et indicatifs retirés) */
    public function test_phone_key_value_is_normalized(): void
    {
        $event = $this->makeEvent();

        // Différents formats du même numéro
        $this->post("/e/{$event->public_code}", array_merge($this->validPayload(), [
            'fields' => ['telephone' => '+226 70 00 00 01', 'nom' => 'Test'],
        ]));

        $this->assertDatabaseHas('participants', [
            'event_id' => $event->id,
            'key_value' => '22670000001',
        ]);
    }

    // ─── Rejet des doublons ───────────────────────────────────────────────────

    /**
     * Critère M2 : même téléphone deux fois → refus.
     * Le deuxième envoi doit être rejeté avec un message d'erreur.
     */
    public function test_duplicate_registration_is_rejected(): void
    {
        $event = $this->makeEvent();

        // Première inscription — doit réussir
        $this->post("/e/{$event->public_code}", $this->validPayload());
        $this->assertDatabaseCount('participants', 1);

        // Deuxième inscription avec le même téléphone — doit être refusée
        $response = $this->post("/e/{$event->public_code}", $this->validPayload());

        $response->assertSessionHasErrors('fields.telephone');
        $this->assertDatabaseCount('participants', 1); // toujours 1 seul
    }

    /** Même numéro avec formats différents est quand même refusé */
    public function test_duplicate_with_different_format_is_rejected(): void
    {
        $event = $this->makeEvent();

        // Première inscription
        $this->post("/e/{$event->public_code}", $this->validPayload([
            'fields' => ['telephone' => '70000001', 'nom' => 'Kaboré'],
        ]));

        // Deuxième inscription — même numéro, format différent
        $response = $this->post("/e/{$event->public_code}", $this->validPayload([
            'fields' => ['telephone' => '70 00 00 01', 'nom' => 'Kaboré Issaka'],
        ]));

        $response->assertSessionHasErrors('fields.telephone');
        $this->assertDatabaseCount('participants', 1);
    }

    /** Deux personnes différentes peuvent s'inscrire */
    public function test_different_people_can_register(): void
    {
        $event = $this->makeEvent();

        $this->post("/e/{$event->public_code}", $this->validPayload([
            'fields' => ['telephone' => '70000001', 'nom' => 'Kaboré'],
        ]));
        $this->post("/e/{$event->public_code}", $this->validPayload([
            'fields' => ['telephone' => '70000002', 'nom' => 'Traoré'],
        ]));

        $this->assertDatabaseCount('participants', 2);
    }

    // ─── Inscriptions fermées ─────────────────────────────────────────────────

    /** POST refusé si inscriptions fermées */
    public function test_closed_event_rejects_post(): void
    {
        $event = $this->makeEvent(['registration_open' => false]);

        $response = $this->post("/e/{$event->public_code}", $this->validPayload());

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('participants', 0);
    }

    public function test_archived_event_rejects_registration_even_if_registration_is_open(): void
    {
        $event = $this->makeEvent();
        $event->forceFill(['archived_at' => now()])->save();

        $this->post(route('registration.store', $event->public_code), $this->validPayload())
            ->assertSessionHas('error');

        $this->assertDatabaseCount('participants', 0);
    }

    // ─── Validation par type ─────────────────────────────────────────────────

    /** Un champ obligatoire vide est refusé */
    public function test_required_field_cannot_be_empty(): void
    {
        $event = $this->makeEvent();

        $response = $this->post("/e/{$event->public_code}", [
            'fields' => ['telephone' => '', 'nom' => 'Test'],
        ]);

        $response->assertSessionHasErrors('fields.telephone');
    }

    /** Un champ nombre refuse du texte */
    public function test_number_field_rejects_text(): void
    {
        $event = $this->makeEvent();

        $response = $this->post("/e/{$event->public_code}", [
            'fields' => [
                'telephone' => '70000001',
                'nom' => 'Test',
                'age' => 'trente-cinq', // invalide
            ],
        ]);

        $response->assertSessionHasErrors('fields.age');
    }

    // ─── Page de succès ───────────────────────────────────────────────────────

    /** La page de succès affiche les informations du participant */
    public function test_success_page_shows_participant_info(): void
    {
        $event = $this->makeEvent();

        $response = $this->post("/e/{$event->public_code}", $this->validPayload());

        // Suivre la redirection vers la page de succès
        $response->assertRedirect();
        $redirectUrl = $response->headers->get('Location');

        $successResponse = $this->get($redirectUrl);
        $successResponse->assertStatus(200);
        $successResponse->assertHeader('Cache-Control', 'no-store, private');
        $successResponse->assertSee('Inscription confirmée');
        $successResponse->assertSee('Kaboré Issaka');
    }

    public function test_participant_manifest_opens_the_correct_offline_page(): void
    {
        $event = $this->makeEvent();
        $participant = Participant::create([
            'event_id' => $event->id,
            'answers' => ['nom' => 'Participant Test'],
            'key_value' => '70000002',
        ]);

        $response = $this->get(route('registration.manifest', [
            'code' => $event->public_code,
            'uuid' => $participant->uuid,
        ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('start_url', route('registration.success', [
                'code' => $event->public_code,
                'uuid' => $participant->uuid,
            ], false))
            ->assertJsonPath('scope', route('registration.show', $event->public_code, false).'/')
            ->assertJsonPath('display', 'standalone');
    }

    public function test_participant_manifest_does_not_expose_a_participant_from_another_event(): void
    {
        $event = $this->makeEvent();
        $otherEvent = $this->makeEvent();
        $participant = Participant::create([
            'event_id' => $otherEvent->id,
            'answers' => ['nom' => 'Participant Test'],
            'key_value' => '70000003',
        ]);

        $this->get(route('registration.manifest', [
            'code' => $event->public_code,
            'uuid' => $participant->uuid,
        ]))->assertNotFound();
    }
}
