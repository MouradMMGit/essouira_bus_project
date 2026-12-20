<?php

namespace Database\Seeders;

use App\Models\Bus;
use App\Models\Trajet;
use App\Models\Voyage;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoTransportSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $trajet = Trajet::firstOrCreate(
            ['ville_depart' => 'Essaouira Centre-ville', 'destination' => 'Essaouira Gare routière'],
            ['distance_km' => 6],
        );
        $demain = Carbon::tomorrow('Africa/Casablanca')->startOfDay();
        $debutDemain = $demain->copy()->utc();
        $finDemain = $demain->copy()->endOfDay()->utc();
        $heuresPremierDepart = ['06:00', '06:30', '07:00', '07:30', '07:30', '08:00', '08:30', '09:00', '09:30', '10:00'];

        for ($index = 1; $index <= 10; $index++) {
            $bus = Bus::firstOrCreate(
                ['immatriculation' => sprintf('DEMO-ESS-%02d', $index)],
                ['capacite' => 40, 'categorie' => 'Urbain'],
            );
            [$heure, $minute] = array_map('intval', explode(':', $heuresPremierDepart[$index - 1]));
            $depart = $demain->copy()->setTime($heure, $minute);
            $aller = true;

            while ($depart->format('H:i') <= '20:00') {
                $voyage = Voyage::query()
                    ->where('bus_id', $bus->id)
                    ->where('date_depart', $depart->copy()->utc())
                    ->first();

                if (! $voyage || ! $voyage->reservations()->exists()) {
                    $voyage ??= new Voyage;
                    $voyage->fill([
                        'bus_id' => $bus->id,
                        'trajet_id' => $trajet->id,
                        'date_depart' => $depart->copy()->utc(),
                        'prix' => 5,
                        'statut' => 'programme',
                    ])->save();

                    $arretsAller = [
                        ['lieu' => 'Essaouira Centre-ville', 'minutes' => 0, 'distance_km' => 0],
                        ['lieu' => 'Essaouira Médina', 'minutes' => 15, 'distance_km' => 1],
                        ['lieu' => 'Essaouira Bab Doukkala', 'minutes' => 25, 'distance_km' => 2],
                        ['lieu' => 'Ghazoua', 'minutes' => 30, 'distance_km' => 3],
                        ['lieu' => 'Essaouira Port', 'minutes' => 45, 'distance_km' => 5],
                        ['lieu' => 'Essaouira Gare routière', 'minutes' => 60, 'distance_km' => 6],
                    ];
                    $arretsRetour = [
                        ['lieu' => 'Essaouira Gare routière', 'minutes' => 0, 'distance_km' => 6],
                        ['lieu' => 'Essaouira Port', 'minutes' => 15, 'distance_km' => 5],
                        ['lieu' => 'Ghazoua', 'minutes' => 30, 'distance_km' => 3],
                        ['lieu' => 'Essaouira Bab Doukkala', 'minutes' => 60, 'distance_km' => 2],
                        ['lieu' => 'Essaouira Médina', 'minutes' => 70, 'distance_km' => 1],
                        ['lieu' => 'Essaouira Centre-ville', 'minutes' => 85, 'distance_km' => 0],
                    ];
                    $arrets = $aller ? $arretsAller : $arretsRetour;

                    $voyage->arrets()->delete();
                    $voyage->arrets()->createMany(array_map(
                        fn (array $arret, int $position): array => [
                            'position' => $position,
                            'lieu' => $arret['lieu'],
                            'date_heure' => $depart->copy()->addMinutes($arret['minutes'])->utc(),
                            'distance_km' => $arret['distance_km'],
                        ],
                        $arrets,
                        array_keys($arrets),
                    ));
                }

                $aller = ! $aller;
                $depart->addHours(2);
            }
        }

        $anciensNumeros = collect(range(11, 15))
            ->map(fn (int $index): string => sprintf('DEMO-ESS-%02d', $index));
        $anciensBus = Bus::query()->whereIn('immatriculation', $anciensNumeros)->pluck('id');

        Voyage::query()
            ->whereIn('bus_id', $anciensBus)
            ->whereBetween('date_depart', [$debutDemain, $finDemain])
            ->whereDoesntHave('reservations')
            ->update(['statut' => 'annule']);
    }
}
