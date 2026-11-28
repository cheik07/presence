<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();

            // Numéro du jour de présence (1 = premier jour de l'événement)
            $table->unsignedTinyInteger('day_number');

            // Heure exacte du scan
            $table->timestamp('scanned_at')->useCurrent();

            // Responsable qui a scanné (nullable : scan automatique futur ou import manuel)
            $table->foreignId('scanned_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // Un seul pointage par participant par jour
            $table->unique(['participant_id', 'day_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
