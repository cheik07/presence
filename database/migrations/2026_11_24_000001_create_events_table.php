<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('title');
            $table->date('start_date');
            $table->unsignedTinyInteger('days_count')->default(1); // 1–7

            // Définition des colonnes du formulaire : [{key, header, type, required}, …]
            $table->json('columns_def');

            // Colonne dont la valeur sert de clé anti-doublon (ex. "phone")
            $table->string('key_column', 100);

            // Code aléatoire dans l'URL publique /e/{public_code}
            $table->string('public_code', 32)->unique();

            $table->boolean('registration_open')->default(true);

            // Secret HMAC propre à l'événement, jamais exposé côté client
            $table->string('qr_secret', 64);

            // Date de suppression automatique : start_date + days_count + 7 jours
            $table->date('delete_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
