<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus', function (Blueprint $table) {
            $table->id();
            $table->string('immatriculation')->unique();
            $table->unsignedSmallInteger('capacite');
            $table->string('categorie');
            $table->timestamps();
        });
        Schema::create('trajets', function (Blueprint $table) {
            $table->id();
            $table->string('ville_depart');
            $table->string('destination');
            $table->unsignedSmallInteger('distance_km');
            $table->unique(['ville_depart', 'destination']);
            $table->timestamps();
        });
        Schema::create('voyages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_id')->constrained('bus')->restrictOnDelete();
            $table->foreignId('trajet_id')->constrained()->restrictOnDelete();
            $table->dateTime('date_depart')->index();
            $table->decimal('prix', 8, 2);
            $table->string('statut')->default('programme');
            $table->unique(['bus_id', 'date_depart']);
            $table->timestamps();
        });
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('voyage_id')->constrained()->restrictOnDelete();
            $table->uuid('reference')->unique();
            $table->unsignedSmallInteger('nombre_places');
            $table->decimal('montant_total', 12, 2);
            $table->string('statut')->default('en_attente');
            $table->timestamps();
        });
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('montant', 12, 2);
            $table->string('methode');
            $table->string('statut');
            $table->string('reference_transaction')->unique();
            $table->timestamps();
        });
        Schema::create('billets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('code_unique')->unique();
            $table->string('statut');
            $table->dateTime('date_validation')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['billets', 'paiements', 'reservations', 'voyages', 'trajets', 'bus'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
