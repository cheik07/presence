<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();

            // Identifiant public utilisé dans le QR code (uuid v4)
            $table->uuid('uuid')->unique();

            // Réponses du participant au formulaire : {"phone":"…", "name":"…", …}
            $table->json('answers');

            // Valeur normalisée de la colonne clé (ex. numéro de téléphone sans espaces)
            // MySQL peut garantir l'unicité sur cette colonne, pas sur un champ JSON imbriqué
            $table->string('key_value', 255);

            $table->timestamps();

            // Un seul inscrit par valeur clé par événement
            $table->unique(['event_id', 'key_value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
