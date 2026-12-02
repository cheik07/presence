<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Tests d'acceptation du module M0.
 *
 * Critère de validation : tous ces tests doivent être verts avant de passer à M1.
 */
class SchemaTest extends TestCase
{
    use RefreshDatabase;

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function makeUser(): User
    {
        return User::factory()->create();
    }

    private function makeEvent(array $overrides = []): Event
    {
        return Event::create(array_merge([
            'user_id' => $this->makeUser()->id,
            'title' => 'Formation test',
            'start_date' => '2026-12-01',
            'days_count' => 3,
            'columns_def' => [
                ['key' => 'phone', 'header' => 'Téléphone', 'type' => 'phone', 'required' => true],
                ['key' => 'name',  'header' => 'Nom',       'type' => 'text',  'required' => true],
            ],
            'key_column' => 'phone',
        ], $overrides));
    }

    private function makeParticipant(Event $event, string $keyValue = '70000001'): Participant
    {
        return Participant::create([
            'event_id' => $event->id,
            'answers' => ['phone' => $keyValue, 'name' => 'Test'],
            'key_value' => $keyValue,
        ]);
    }

    // ─── Tests événement ─────────────────────────────────────────────────────

    /** Test 1 : public_code généré automatiquement à la création */
    public function test_event_has_public_code(): void
    {
        $event = $this->makeEvent();

        $this->assertNotEmpty($event->public_code);
        $this->assertIsString($event->public_code);
    }

    /** Test 2 : qr_secret généré automatiquement à la création */
    public function test_event_has_qr_secret(): void
    {
        $event = $this->makeEvent();

        $this->assertNotEmpty($event->qr_secret);
        $this->assertIsString($event->qr_secret);
    }

    /** Test 3 : archivage prévu 30 jours après le dernier jour */
    public function test_event_archive_at_is_thirty_days_after_its_last_day(): void
    {
        $event = $this->makeEvent([
            'start_date' => '2026-12-01',
            'days_count' => 3,
        ]);

        // Dernier jour : 2026-12-03; archivage : 30 jours plus tard.
        $expected = Carbon::parse('2026-12-01')->addDays(3 - 1 + 30);

        $this->assertTrue(
            $event->archive_at->isSameDay($expected),
            "archive_at attendu {$expected->toDateString()}, obtenu {$event->archive_at->toDateString()}"
        );
    }

    /** Test 4 : extend() ajoute des jours et recalcule archive_at */
    public function test_event_extend_adds_days_and_recalculates_archive_at(): void
    {
        $event = $this->makeEvent([
            'start_date' => '2026-12-01',
            'days_count' => 3,
        ]);

        $event->extend(2); // 3 + 2 = 5 jours

        $event->refresh();

        $this->assertEquals(5, $event->days_count);

        // Dernier jour : 2026-12-05; archivage : 30 jours plus tard.
        $expected = Carbon::parse('2026-12-01')->addDays(5 - 1 + 30);
        $this->assertTrue(
            $event->archive_at->isSameDay($expected),
            "archive_at après prolongation attendu {$expected->toDateString()}, obtenu {$event->archive_at->toDateString()}"
        );
    }

    // ─── Tests participant ────────────────────────────────────────────────────

    /** Test 5 : UUID généré automatiquement pour chaque participant */
    public function test_participant_has_uuid(): void
    {
        $event = $this->makeEvent();
        $participant = $this->makeParticipant($event);

        $this->assertNotEmpty($participant->uuid);
        // Format uuid4 : xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $participant->uuid
        );
    }

    /** Test 6 : doublon refusé — même key_value dans le même événement */
    public function test_duplicate_key_value_is_rejected(): void
    {
        $this->expectException(QueryException::class);

        $event = $this->makeEvent();
        $this->makeParticipant($event, '70000001');
        $this->makeParticipant($event, '70000001'); // doit lever une exception
    }

    // ─── Tests pointage ──────────────────────────────────────────────────────

    /** Test 7 : un seul pointage par participant par jour */
    public function test_one_attendance_per_day(): void
    {
        $this->expectException(QueryException::class);

        $event = $this->makeEvent();
        $participant = $this->makeParticipant($event);

        Attendance::create(['participant_id' => $participant->id, 'day_number' => 1]);
        Attendance::create(['participant_id' => $participant->id, 'day_number' => 1]); // doublon
    }

    // ─── Tests de suppression en cascade ─────────────────────────────────────

    /** Test 8 : supprimer un événement supprime ses participants */
    public function test_deleting_event_cascades_to_participants(): void
    {
        $event = $this->makeEvent();
        $participant = $this->makeParticipant($event);

        $event->delete();

        $this->assertDatabaseMissing('participants', ['id' => $participant->id]);
    }

    /** Test 9 : supprimer un participant supprime ses pointages */
    public function test_deleting_participant_cascades_to_attendances(): void
    {
        $event = $this->makeEvent();
        $participant = $this->makeParticipant($event);
        $attendance = Attendance::create([
            'participant_id' => $participant->id,
            'day_number' => 1,
        ]);

        $participant->delete();

        $this->assertDatabaseMissing('attendances', ['id' => $attendance->id]);
    }

    // ─── Tests de relations ───────────────────────────────────────────────────

    /** Test 10 : un événement appartient à un utilisateur */
    public function test_event_belongs_to_user(): void
    {
        $user = $this->makeUser();
        $event = $this->makeEvent(['user_id' => $user->id]);

        $this->assertTrue($event->user->is($user));
    }

    /** Test 11 : un participant appartient à un événement */
    public function test_participant_belongs_to_event(): void
    {
        $event = $this->makeEvent();
        $participant = $this->makeParticipant($event);

        $this->assertTrue($participant->event->is($event));
    }
}
