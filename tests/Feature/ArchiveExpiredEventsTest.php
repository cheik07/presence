<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ArchiveExpiredEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_archives_due_events_closes_registration_and_preserves_records(): void
    {
        $this->travelTo(Carbon::parse('2026-02-01 02:00:00', 'Africa/Ouagadougou'));
        $user = User::factory()->create();
        $event = $this->createEvent($user, '2026-01-01', 2);
        $participant = Participant::create([
            'event_id' => $event->id,
            'answers' => ['name' => 'Participant conservé'],
            'key_value' => 'participant conserve',
        ]);
        $attendance = Attendance::create([
            'participant_id' => $participant->id,
            'day_number' => 1,
        ]);

        $this->artisan('events:archive-expired')->assertExitCode(0);

        $event->refresh();
        $this->assertNotNull($event->archived_at);
        $this->assertFalse($event->registration_open);
        $this->assertModelExists($participant);
        $this->assertModelExists($attendance);
    }

    public function test_does_not_archive_event_before_its_archive_date(): void
    {
        $this->travelTo(Carbon::parse('2026-06-29 02:00:00', 'Africa/Ouagadougou'));
        $user = User::factory()->create();
        $event = $this->createEvent($user, '2026-05-31', 1);

        $this->artisan('events:archive-expired')->assertExitCode(0);

        $event->refresh();
        $this->assertNull($event->archived_at);
        $this->assertTrue($event->registration_open);
    }

    private function createEvent(User $user, string $startDate, int $daysCount): Event
    {
        return Event::create([
            'user_id' => $user->id,
            'title' => 'Événement test',
            'start_date' => $startDate,
            'days_count' => $daysCount,
            'registration_open' => true,
            'columns_def' => [
                ['key' => 'name', 'header' => 'Nom', 'type' => 'text', 'required' => true],
            ],
            'key_column' => 'name',
        ]);
    }
}
