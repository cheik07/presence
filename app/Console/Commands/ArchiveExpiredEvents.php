<?php

namespace App\Console\Commands;

use App\Models\Event;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('events:archive-expired')]
#[Description('Archive les événements dont le délai de conservation est dépassé.')]
class ArchiveExpiredEvents extends Command
{
    public function handle(): int
    {
        $today = now('Africa/Ouagadougou')->toDateString();
        $archivedCount = 0;

        Event::query()
            ->whereNull('archived_at')
            ->whereDate('archive_at', '<=', $today)
            ->orderBy('id')
            ->chunkById(100, function ($events) use (&$archivedCount): void {
                foreach ($events as $event) {
                    $event->forceFill([
                        'archived_at' => now('Africa/Ouagadougou'),
                        'registration_open' => false,
                    ])->save();

                    $archivedCount++;
                }
            });

        $this->info("Événements archivés : {$archivedCount}");

        return self::SUCCESS;
    }
}
