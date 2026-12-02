<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests d'acceptation du module M1.
 *
 * Critère clé : un autre compte ne voit pas et ne peut pas accéder à mon événement.
 */
class EventTest extends TestCase
{
    use RefreshDatabase;

    private function createUserAndLogin(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    private function makeEventForUser(User $user, array $overrides = []): Event
    {
        return Event::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Formation test',
            'start_date' => now()->addDay()->toDateString(),
            'days_count' => 3,
            'registration_open' => true,
            'columns_def' => [
                ['key' => 'telephone', 'header' => 'Téléphone', 'type' => 'phone', 'required' => true],
                ['key' => 'nom',       'header' => 'Nom',       'type' => 'text',  'required' => true],
            ],
            'key_column' => 'telephone',
        ], $overrides));
    }

    // ─── Accès ───────────────────────────────────────────────────────────────

    /** Un utilisateur non connecté est redirigé vers le login */
    public function test_guest_cannot_access_events(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    /** Le tableau de bord affiche les événements de l'utilisateur connecté */
    public function test_user_sees_own_events_on_dashboard(): void
    {
        $user = $this->createUserAndLogin();
        $event = $this->makeEventForUser($user);

        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee($event->title);
    }

    public function test_authenticated_dashboard_advertises_the_organizer_pwa(): void
    {
        $this->createUserAndLogin();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('organizer.webmanifest', false);
    }

    /** L'événement d'un autre utilisateur n'apparaît pas dans mon tableau de bord */
    public function test_user_does_not_see_other_users_events(): void
    {
        $otherUser = User::factory()->create();
        $otherEvent = $this->makeEventForUser($otherUser, ['title' => 'Événement secret']);

        $this->createUserAndLogin();

        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertDontSee('Événement secret');
    }

    public function test_archived_events_are_separated_from_dashboard_and_scoped_to_owner(): void
    {
        $user = $this->createUserAndLogin();
        $activeEvent = $this->makeEventForUser($user, ['title' => 'Événement actif']);
        $archivedEvent = $this->makeEventForUser($user, ['title' => 'Archive du propriétaire']);
        $archivedEvent->forceFill(['archived_at' => now()])->save();

        $otherArchivedEvent = $this->makeEventForUser(
            User::factory()->create(),
            ['title' => 'Archive d’un autre propriétaire'],
        );
        $otherArchivedEvent->forceFill(['archived_at' => now()])->save();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($activeEvent->title)
            ->assertDontSee($archivedEvent->title)
            ->assertDontSee($otherArchivedEvent->title);

        $this->get(route('events.archived'))
            ->assertOk()
            ->assertSee($archivedEvent->title)
            ->assertDontSee($activeEvent->title)
            ->assertDontSee($otherArchivedEvent->title);
    }

    public function test_archived_event_is_read_only_and_cannot_be_deleted(): void
    {
        $user = $this->createUserAndLogin();
        $event = $this->makeEventForUser($user);
        $event->forceFill(['archived_at' => now()])->save();

        $response = $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('lecture seule')
            ->assertDontSee('Scanner');

        $this->assertStringNotContainsString(
            'action="'.route('events.destroy', $event).'"',
            $response->getContent(),
        );

        $this->patch(route('events.toggle-registration', $event))->assertForbidden();
        $this->delete(route('events.destroy', $event))->assertForbidden();

        $this->assertModelExists($event);
    }

    /** Un utilisateur ne peut pas voir la fiche d'un événement qui ne lui appartient pas */
    public function test_user_cannot_view_other_users_event(): void
    {
        $otherUser = User::factory()->create();
        $otherEvent = $this->makeEventForUser($otherUser);

        $this->createUserAndLogin();

        $response = $this->get("/events/{$otherEvent->id}");
        $response->assertStatus(403);
    }

    /** Un utilisateur ne peut pas supprimer l'événement d'un autre */
    public function test_user_cannot_delete_other_users_event(): void
    {
        $otherUser = User::factory()->create();
        $otherEvent = $this->makeEventForUser($otherUser);

        $this->createUserAndLogin();

        $response = $this->delete("/events/{$otherEvent->id}");
        $response->assertStatus(403);
    }

    /** Un utilisateur ne peut pas changer le statut d'inscription d'un événement qui n'est pas le sien */
    public function test_user_cannot_toggle_registration_of_other_users_event(): void
    {
        $otherUser = User::factory()->create();
        $otherEvent = $this->makeEventForUser($otherUser);

        $this->createUserAndLogin();

        $response = $this->patch("/events/{$otherEvent->id}/toggle-registration");
        $response->assertStatus(403);
    }

    // ─── Création ────────────────────────────────────────────────────────────

    /** Le formulaire de création s'affiche correctement */
    public function test_create_form_is_accessible(): void
    {
        $this->createUserAndLogin();

        $response = $this->get('/events/create');
        $response->assertStatus(200);
    }

    /** Création d'un événement via POST */
    public function test_can_create_event(): void
    {
        $user = $this->createUserAndLogin();

        $response = $this->post('/events', [
            'title' => 'Atelier Alpha',
            'start_date' => now()->addDay()->toDateString(),
            'days_count' => 2,
            'columns' => [
                ['header' => 'Téléphone', 'type' => 'phone', 'required' => '1'],
                ['header' => 'Nom',       'type' => 'text',  'required' => '1'],
            ],
            'key_column' => '0',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('events', [
            'user_id' => $user->id,
            'title' => 'Atelier Alpha',
        ]);
    }

    /** Le lien public est unique et généré automatiquement */
    public function test_event_has_unique_public_code(): void
    {
        $user = $this->createUserAndLogin();

        $e1 = $this->makeEventForUser($user);
        $e2 = $this->makeEventForUser($user, ['title' => 'Deuxième']);

        $this->assertNotEquals($e1->public_code, $e2->public_code);
    }

    // ─── Suppression ─────────────────────────────────────────────────────────

    /** Supprimer son propre événement fonctionne */
    public function test_can_delete_own_event(): void
    {
        $user = $this->createUserAndLogin();
        $event = $this->makeEventForUser($user);

        $response = $this->delete("/events/{$event->id}");

        $response->assertRedirect('/dashboard');
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    // ─── Toggle inscription ──────────────────────────────────────────────────

    /** Ouvrir/fermer les inscriptions */
    public function test_can_toggle_registration(): void
    {
        $user = $this->createUserAndLogin();
        $event = $this->makeEventForUser($user);

        $this->assertTrue($event->registration_open);

        $this->patch("/events/{$event->id}/toggle-registration");
        $event->refresh();
        $this->assertFalse($event->registration_open);

        $this->patch("/events/{$event->id}/toggle-registration");
        $event->refresh();
        $this->assertTrue($event->registration_open);
    }
}
