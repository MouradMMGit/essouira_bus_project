<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('voyage_arrets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voyage_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('lieu');
            $table->dateTime('date_heure')->nullable();
            $table->unsignedSmallInteger('distance_km');
            $table->unique(['voyage_id', 'position']);
            $table->timestamps();
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('depart_arret_id')->nullable()->constrained('voyage_arrets')->restrictOnDelete();
            $table->foreignId('arrivee_arret_id')->nullable()->constrained('voyage_arrets')->restrictOnDelete();
        });

        DB::table('voyages')
            ->join('trajets', 'trajets.id', '=', 'voyages.trajet_id')
            ->select([
                'voyages.id as voyage_id',
                'voyages.date_depart',
                'trajets.ville_depart',
                'trajets.destination',
                'trajets.distance_km',
            ])
            ->orderBy('voyages.id')
            ->each(function (object $voyage): void {
                $timestamp = now();
                $departArretId = DB::table('voyage_arrets')->insertGetId([
                    'voyage_id' => $voyage->voyage_id,
                    'position' => 0,
                    'lieu' => $voyage->ville_depart,
                    'date_heure' => $voyage->date_depart,
                    'distance_km' => 0,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
                $arriveeArretId = DB::table('voyage_arrets')->insertGetId([
                    'voyage_id' => $voyage->voyage_id,
                    'position' => 1,
                    'lieu' => $voyage->destination,
                    'date_heure' => null,
                    'distance_km' => $voyage->distance_km,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);

                DB::table('reservations')->where('voyage_id', $voyage->voyage_id)->update([
                    'depart_arret_id' => $departArretId,
                    'arrivee_arret_id' => $arriveeArretId,
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('depart_arret_id');
            $table->dropConstrainedForeignId('arrivee_arret_id');
        });

        Schema::dropIfExists('voyage_arrets');
    }
};
