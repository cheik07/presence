<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->renameColumn('delete_at', 'archive_at');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('archive_at');
        });

        DB::table('events')
            ->select(['id', 'start_date', 'days_count'])
            ->orderBy('id')
            ->chunkById(100, function ($events): void {
                foreach ($events as $event) {
                    $archiveAt = Carbon::parse($event->start_date)
                        ->addDays((int) $event->days_count - 1 + 30)
                        ->toDateString();

                    DB::table('events')
                        ->where('id', $event->id)
                        ->update(['archive_at' => $archiveAt]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->renameColumn('archive_at', 'delete_at');
        });

        DB::table('events')
            ->select(['id', 'start_date', 'days_count'])
            ->orderBy('id')
            ->chunkById(100, function ($events): void {
                foreach ($events as $event) {
                    $deleteAt = Carbon::parse($event->start_date)
                        ->addDays((int) $event->days_count + 7)
                        ->toDateString();

                    DB::table('events')
                        ->where('id', $event->id)
                        ->update(['delete_at' => $deleteAt]);
                }
            });
    }
};
