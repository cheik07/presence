<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'start_date',
        'days_count',
        'columns_def',
        'key_column',
        'public_code',
        'registration_open',
        'qr_secret',
    ];

    protected $casts = [
        'start_date' => 'date',
        'archive_at' => 'date',
        'archived_at' => 'datetime',
        'days_count' => 'integer',
        'registration_open' => 'boolean',
        'columns_def' => 'array',
    ];

    /**
     * Génère automatiquement les identifiants et la date d'archivage.
     */
    protected static function booted(): void
    {
        static::creating(function (self $event) {
            if (empty($event->public_code)) {
                $event->public_code = Str::random(12);
            }

            if (empty($event->qr_secret)) {
                $event->qr_secret = Str::random(40);
            }
        });

        static::saving(function (self $event): void {
            if ($event->isDirty(['start_date', 'days_count']) || empty($event->archive_at)) {
                $event->archive_at = static::computeArchiveAt(
                    $event->start_date,
                    (int) $event->days_count,
                );
            }
        });
    }

    /**
     * Calcule l'archivage 30 jours après le dernier jour de l'événement.
     */
    public static function computeArchiveAt(Carbon|string $startDate, int $daysCount): Carbon
    {
        return Carbon::parse($startDate)->addDays($daysCount - 1 + 30);
    }

    /**
     * Prolonge l'événement d'un nombre de jours supplémentaires.
     * La durée totale ne peut pas dépasser 7 jours.
     *
     * @throws \InvalidArgumentException
     */
    public function extend(int $extraDays): void
    {
        $newCount = $this->days_count + $extraDays;

        if ($newCount > 7) {
            throw new \InvalidArgumentException(
                "La durée totale ne peut pas dépasser 7 jours (actuel : {$this->days_count})."
            );
        }

        $this->days_count = $newCount;
        $this->save();
    }

    // ─── Relations ───────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }
}
