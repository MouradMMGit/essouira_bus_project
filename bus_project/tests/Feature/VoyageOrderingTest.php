<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\Reservation;
use App\Models\Trajet;
use App\Models\User;
use App\Models\Voyage;
use App\Models\VoyageArret;
use Database\Seeders\DemoTransportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class VoyageOrderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-01 10:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_location_search_shows_at_most_ten_local_departures_that_serve_the_stop(): void
    {
        $voyage = $this->createVoyage(suffix: '0');

        for ($index = 1; $index < 21; $index++) {
            $this->createVoyage(suffix: (string) $index);
        }

        $response = $this->get(route('voyages.disponibles', ['lieu' => 'Essaouira Médina']));

        $response->assertOk()
            ->assertSee('Départs disponibles demain à Essaouira')
            ->assertSee('Essaouira Médina')
            ->assertViewHas('voyages', fn ($voyages): bool => $voyages->count() === 10);

        $this->get(route('buses.show', $voyage))
            ->assertOk()
            ->assertSee('Horaires complets du bus pour demain')
            ->assertSee('Essaouira Gare routière')
            ->assertSee('Connectez-vous pour choisir vos arrêts');

        $this->actingAs(User::factory()->create())
            ->get(route('orders.create', $voyage))
            ->assertOk()
            ->assertSee('Réserver le départ de 08:00');
    }

    public function test_demo_seeder_creates_ten_buses_with_repeatable_full_day_schedules(): void
    {
        $this->seed(DemoTransportSeeder::class);
        $this->seed(DemoTransportSeeder::class);

        $this->assertSame(67, Voyage::query()->count());
        $this->assertSame(10, Bus::query()->count());
        $this->assertSame(6, VoyageArret::query()->where('voyage_id', Voyage::query()->firstOrFail()->id)->count());
        $this->get(route('voyages.disponibles', ['lieu' => 'Essaouira']))
            ->assertOk()
            ->assertViewHas('voyages', fn ($voyages): bool => $voyages->count() === 10);
    }

    public function test_demo_bus_schedule_refreshes_daily_in_the_local_environment(): void
    {
        $event = collect(Schedule::events())->first(
            fn ($event): bool => str_contains($event->getSummaryForDisplay(), DemoTransportSeeder::class),
        );

        $this->assertNotNull($event);
        $this->assertSame('5 0 * * *', $event->expression);
        $this->assertSame('Africa/Casablanca', $event->timezone);
        $this->assertSame(['local'], $event->environments);
    }

    public function test_departure_list_rolls_over_at_midnight_in_essaouira_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01 23:59:00', 'Africa/Casablanca'));
        $todayTrip = $this->createVoyage(suffix: 'BEFORE-MIDNIGHT');
        $tomorrowTrip = $this->createVoyage(suffix: 'AFTER-MIDNIGHT', daysFromTomorrow: 1);
        $nextRefreshAt = Carbon::tomorrow('Africa/Casablanca')
            ->startOfDay()
            ->addMinutes(6)
            ->utc()
            ->getTimestampMs();

        $this->get(route('voyages.disponibles'))
            ->assertOk()
            ->assertSee('Bus TEST-BEFORE-MIDNIGHT')
            ->assertDontSee('Bus TEST-AFTER-MIDNIGHT')
            ->assertSee('data-next-refresh-at="'.$nextRefreshAt.'"', false)
            ->assertSee('visibilitychange', false);

        Carbon::setTestNow(Carbon::parse('2026-03-02 00:01:00', 'Africa/Casablanca'));

        $this->get(route('voyages.disponibles'))
            ->assertOk()
            ->assertDontSee('Bus TEST-BEFORE-MIDNIGHT')
            ->assertSee('Bus TEST-AFTER-MIDNIGHT')
            ->assertViewHas('nextRefreshAt', Carbon::tomorrow('Africa/Casablanca')
                ->startOfDay()
                ->addMinutes(6)
                ->utc()
                ->getTimestampMs());
    }

    public function test_bus_detail_shows_every_departure_and_stop_for_the_day(): void
    {
        $this->seed(DemoTransportSeeder::class);
        $voyage = Voyage::query()
            ->whereHas('bus', fn ($query) => $query->where('immatriculation', 'DEMO-ESS-01'))
            ->orderBy('date_depart')
            ->firstOrFail();
        $voyageDuSoir = Voyage::query()
            ->where('bus_id', $voyage->bus_id)
            ->where('date_depart', Carbon::tomorrow('Africa/Casablanca')->setTime(20, 0)->utc())
            ->firstOrFail();

        $this->get(route('buses.show', $voyage))
            ->assertOk()
            ->assertSee('Horaires complets du bus pour demain')
            ->assertSee('google-map-link', false)
            ->assertSee('Départ 20:00')
            ->assertSee(route('buses.show', $voyageDuSoir).'#booking', false)
            ->assertSee('Essaouira Bab Doukkala')
            ->assertSee('Essaouira Port')
            ->assertSee('Prochain arrêt');
    }

    public function test_user_can_choose_and_book_one_specific_daily_departure(): void
    {
        $this->seed(DemoTransportSeeder::class);
        $voyage = Voyage::query()
            ->whereHas('bus', fn ($query) => $query->where('immatriculation', 'DEMO-ESS-01'))
            ->where('date_depart', Carbon::tomorrow('Africa/Casablanca')->setTime(20, 0)->utc())
            ->firstOrFail();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('buses.show', $voyage))
            ->assertOk()
            ->assertSee('Réserver ce départ')
            ->assertSee('Réserver le départ de 20:00')
            ->assertSee('id="booking-duration"', false)
            ->assertSee('à cette heure uniquement.');

        $arrets = $voyage->arrets;
        $this->post(route('orders.store', $voyage), [
            'depart_arret_id' => $arrets[0]->id,
            'arrivee_arret_id' => $arrets[1]->id,
            'nombre_places' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('reservations', [
            'user_id' => $user->id,
            'voyage_id' => $voyage->id,
            'depart_arret_id' => $arrets[0]->id,
            'arrivee_arret_id' => $arrets[1]->id,
        ]);
    }

    public function test_home_page_displays_available_departures_and_links_to_voyages_page(): void
    {
        $this->seed(DemoTransportSeeder::class);

        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('nextRefreshAt', Carbon::tomorrow('Africa/Casablanca')
                ->startOfDay()
                ->addMinutes(6)
                ->utc()
                ->getTimestampMs())
            ->assertViewHas('voyages', fn ($voyages): bool => $voyages->count() === 10)
            ->assertSee('Explorer les voyages')
            ->assertSee(route('voyages.disponibles'), false)
            ->assertSee('Départs disponibles demain à Essaouira')
            ->assertSee('class="departure-link"', false)
            ->assertSee('images/hero-essaouira-coastal-bus.jpeg')
            ->assertSee('images/hero-transit-traveler.jpg')
            ->assertSee('images/about-community.jpg')
            ->assertSee('id="bus-search"', false)
            ->assertSee('data-bus-card', false)
            ->assertSee('aria-label="Navigation principale"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('<svg aria-hidden="true" focusable="false"', false)
            ->assertDontSee('Paiements')
            ->assertSee('Horaires, arrêts et réservations pour vos déplacements à Essaouira.')
            ->assertSee('plateforme de démonstration conçue pour rendre les informations')
            ->assertSee('Le site sert actuellement de démonstration')
            ->assertSee('about-image', false)
            ->assertSee('site-footer-links', false)
            ->assertSee('class="site-layout"', false)
            ->assertSee('class="site-main"', false)
            ->assertSee('data-next-refresh-at="', false)
            ->assertSee('refreshWhenDateChanges', false)
            ->assertDontSee('#contact')
            ->assertDontSee('>Contact</span>', false)
            ->assertDontSee('Réserver', false);

        $this->get(route('home', ['lieu' => 'Agadir']))
            ->assertOk()
            ->assertSee('value="Agadir"', false)
            ->assertDontSee('data-bus-card', false);

        $this->get(route('voyages.disponibles'))
            ->assertOk()
            ->assertSee('Départs disponibles demain à Essaouira')
            ->assertSee('DEMO-ESS-01')
            ->assertViewHas('voyages', fn ($voyages): bool => $voyages->count() === 10);
    }

    public function test_home_navigation_shows_payment_links_for_signed_in_users(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Paiements')
            ->assertSee(route('payment.index'), false);
    }

    public function test_search_matches_stop_route_and_bus_number(): void
    {
        $this->seed(DemoTransportSeeder::class);

        $this->get(route('voyages.disponibles', ['lieu' => 'Essaouira Médina']))
            ->assertViewHas('voyages', fn ($voyages): bool => $voyages->count() === 10);

        $this->get(route('voyages.disponibles', ['lieu' => 'Centre-ville']))
            ->assertViewHas('voyages', fn ($voyages): bool => $voyages->count() === 10);

        $this->get(route('voyages.disponibles', ['lieu' => 'DEMO-ESS-01']))
            ->assertOk()
            ->assertViewHas('voyages', fn ($voyages): bool => $voyages->count() === 1);

        $this->get(route('voyages.disponibles', ['lieu' => 'not-a-bus-or-stop']))
            ->assertOk()
            ->assertSee('Aucun bus de ville programmé demain ne dessert cet arrêt.');
    }

    public function test_two_demo_buses_arrive_at_ghazoua_at_eight(): void
    {
        $this->seed(DemoTransportSeeder::class);

        $arrivals = VoyageArret::query()
            ->with('voyage.bus')
            ->where('lieu', 'Ghazoua')
            ->get()
            ->filter(fn (VoyageArret $arret): bool => $arret->date_heure
                ->timezone('Africa/Casablanca')
                ->format('H:i') === '08:00')
            ->sortBy(fn (VoyageArret $arret): string => $arret->voyage->bus->immatriculation)
            ->values();

        $this->assertCount(2, $arrivals);
        $this->assertSame(
            ['DEMO-ESS-04', 'DEMO-ESS-05'],
            $arrivals->map(fn (VoyageArret $arret): string => $arret->voyage->bus->immatriculation)->all(),
        );
        $this->assertSame(
            $arrivals[0]->voyage->date_depart->toISOString(),
            $arrivals[1]->voyage->date_depart->toISOString(),
        );

        $this->get(route('voyages.disponibles', ['lieu' => 'Ghazoua']))
            ->assertOk()
            ->assertSee('Bus DEMO-ESS-04')
            ->assertSee('Bus DEMO-ESS-05')
            ->assertSee('08:00')
            ->assertViewHas('voyages', fn ($voyages): bool => $voyages->count() === 10);
    }

    public function test_return_trip_takes_thirty_minutes_from_ghazoua_to_bab_doukkala(): void
    {
        $this->seed(DemoTransportSeeder::class);
        $voyage = Voyage::query()
            ->whereHas('bus', fn ($query) => $query->where('immatriculation', 'DEMO-ESS-01'))
            ->orderBy('date_depart')
            ->skip(1)
            ->firstOrFail();
        $arrets = $voyage->arrets;
        $ghazoua = $arrets->firstWhere('lieu', 'Ghazoua');
        $babDoukkala = $arrets->firstWhere('lieu', 'Essaouira Bab Doukkala');

        $this->assertSame(
            ['Essaouira Gare routière', 'Essaouira Port', 'Ghazoua', 'Essaouira Bab Doukkala', 'Essaouira Médina', 'Essaouira Centre-ville'],
            $arrets->pluck('lieu')->all(),
        );
        $this->assertSame(30.0, $ghazoua->date_heure->diffInMinutes($babDoukkala->date_heure));
    }

    public function test_intercity_trips_are_not_listed_or_bookable(): void
    {
        $voyage = $this->createVoyage(suffix: 'OUTSIDE', destination: 'Agadir');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('buses.show', $voyage));

        $this->get(route('buses.show', $voyage))->assertNotFound();

        $this->actingAs(User::factory()->create())
            ->from(route('home'))
            ->post(route('orders.store', $voyage), [
                'depart_arret_id' => $voyage->arrets->first()->id,
                'arrivee_arret_id' => $voyage->arrets->last()->id,
                'nombre_places' => 1,
            ])
            ->assertSessionHasErrors('voyage');
    }

    public function test_a_reservation_only_uses_seats_on_its_selected_route_segment(): void
    {
        $voyage = $this->createVoyage(capacite: 4);
        $arrets = $voyage->arrets;
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('orders.store', $voyage), [
                'depart_arret_id' => $arrets[0]->id,
                'arrivee_arret_id' => $arrets[1]->id,
                'nombre_places' => 4,
            ])
            ->assertRedirect();

        $reservation = Reservation::query()->firstOrFail();
        $this->get(route('reservations.show', $reservation))
            ->assertOk()
            ->assertSee('Votre réservation est en attente');

        $this->assertDatabaseHas('reservations', [
            'voyage_id' => $voyage->id,
            'depart_arret_id' => $arrets[0]->id,
            'arrivee_arret_id' => $arrets[1]->id,
            'nombre_places' => 4,
            'montant_total' => '20.00',
            'statut' => 'en_attente',
        ]);
        $this->assertSame(4, $voyage->fresh()->placesDisponibles($arrets[1], $arrets[3]));

        $this->actingAs(User::factory()->create())
            ->post(route('orders.store', $voyage), [
                'depart_arret_id' => $arrets[1]->id,
                'arrivee_arret_id' => $arrets[3]->id,
                'nombre_places' => 4,
            ])
            ->assertRedirect();

        $this->actingAs(User::factory()->create())
            ->from(route('buses.show', $voyage))
            ->post(route('orders.store', $voyage), [
                'depart_arret_id' => $arrets[0]->id,
                'arrivee_arret_id' => $arrets[2]->id,
                'nombre_places' => 1,
            ])
            ->assertSessionHasErrors('nombre_places');

        $this->assertSame(0, $voyage->fresh()->placesDisponibles($arrets[0], $arrets[2]));
        $this->assertSame(0, $voyage->fresh()->placesDisponibles($arrets[1], $arrets[3]));
    }

    public function test_trips_departing_after_tomorrow_are_not_listed_or_bookable(): void
    {
        $voyage = $this->createVoyage(daysFromTomorrow: 1);

        $this->get(route('voyages.disponibles'))
            ->assertOk()
            ->assertDontSee(route('buses.show', $voyage));

        $this->actingAs(User::factory()->create())
            ->post(route('orders.store', $voyage), [
                'depart_arret_id' => $voyage->arrets->first()->id,
                'arrivee_arret_id' => $voyage->arrets->last()->id,
                'nombre_places' => 1,
            ])
            ->assertSessionHasErrors('voyage');
    }

    public function test_admin_can_create_a_voyage_with_a_valid_stop_schedule(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $bus = Bus::create([
            'immatriculation' => 'ADMIN-1',
            'capacite' => 40,
            'categorie' => 'Confort',
        ]);

        $response = $this->actingAs($admin)->post(route('voyages.store'), [
            'bus_id' => $bus->id,
            'trajet_id' => '',
            'ville_depart' => 'Essaouira Centre-ville',
            'destination' => 'Essaouira Gare routière',
            'distance_km' => 6,
            'date_depart' => '2026-03-02T08:00',
            'prix' => '5.00',
            'statut' => 'programme',
            'arrets' => [
                ['lieu' => 'Essaouira Médina', 'date_heure' => '2026-03-02T09:00', 'distance_km' => 2],
                ['lieu' => 'Essaouira Gare routière', 'date_heure' => '2026-03-02T10:00', 'distance_km' => 6],
            ],
        ]);

        $voyage = Voyage::query()->firstOrFail();
        $response->assertRedirect(route('voyages.show', $voyage));

        $this->assertDatabaseHas('voyage_arrets', [
            'voyage_id' => $voyage->id,
            'position' => 1,
            'lieu' => 'Essaouira Médina',
            'distance_km' => 2,
        ]);
    }

    public function test_admin_cannot_create_an_intercity_voyage(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $bus = Bus::create([
            'immatriculation' => 'ADMIN-OUTSIDE',
            'capacite' => 40,
            'categorie' => 'Confort',
        ]);

        $this->actingAs($admin)
            ->from(route('voyages.create'))
            ->post(route('voyages.store'), [
                'bus_id' => $bus->id,
                'trajet_id' => '',
                'ville_depart' => 'Essaouira',
                'destination' => 'Agadir',
                'distance_km' => 175,
                'date_depart' => '2026-03-02T08:00',
                'prix' => '5.00',
                'statut' => 'programme',
                'arrets' => [
                    ['lieu' => 'Essaouira Médina', 'date_heure' => '2026-03-02T09:00', 'distance_km' => 40],
                    ['lieu' => 'Agadir', 'date_heure' => '2026-03-02T11:00', 'distance_km' => 175],
                ],
            ])
            ->assertSessionHasErrors('trajet_id');

        $this->assertSame(0, Voyage::query()->count());
    }

    public function test_cancelling_a_pending_reservation_releases_its_seats(): void
    {
        $voyage = $this->createVoyage(capacite: 4);
        $user = User::factory()->create();
        $arrets = $voyage->arrets;

        $this->actingAs($user)
            ->post(route('orders.store', $voyage), [
                'depart_arret_id' => $arrets[0]->id,
                'arrivee_arret_id' => $arrets[1]->id,
                'nombre_places' => 4,
            ])
            ->assertRedirect();

        $reservation = Reservation::query()->firstOrFail();

        $this->delete(route('reservations.cancel', $reservation))
            ->assertRedirect(route('voyages.disponibles'));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'statut' => 'annulee',
        ]);
        $this->assertSame(4, $voyage->fresh()->placesDisponibles($arrets[0], $arrets[1]));
    }

    public function test_bus_capacity_cannot_be_reduced_below_reserved_seats(): void
    {
        $voyage = $this->createVoyage(capacite: 4);
        $arrets = $voyage->arrets;
        Reservation::create([
            'user_id' => User::factory()->create()->id,
            'voyage_id' => $voyage->id,
            'depart_arret_id' => $arrets[0]->id,
            'arrivee_arret_id' => $arrets[1]->id,
            'reference' => 'test-capacity-reservation',
            'nombre_places' => 4,
            'montant_total' => '40.00',
            'statut' => 'en_attente',
        ]);
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)
            ->put(route('admin.buses.update', $voyage->bus), [
                'immatriculation' => $voyage->bus->immatriculation,
                'capacite' => 3,
                'categorie' => $voyage->bus->categorie,
            ])
            ->assertSessionHasErrors('capacite');

        $this->assertSame(4, $voyage->bus->fresh()->capacite);
    }

    private function createVoyage(
        int $capacite = 4,
        string $suffix = 'A',
        int $daysFromTomorrow = 0,
        string $destination = 'Essaouira Gare routière',
    ): Voyage {
        $trajet = Trajet::firstOrCreate(
            ['ville_depart' => 'Essaouira Centre-ville', 'destination' => $destination],
            ['distance_km' => $destination === 'Essaouira Gare routière' ? 6 : 175],
        );
        $bus = Bus::create([
            'immatriculation' => 'TEST-'.$suffix,
            'capacite' => $capacite,
            'categorie' => 'Confort',
        ]);
        $depart = Carbon::tomorrow('Africa/Casablanca')
            ->startOfDay()
            ->setTime(8, 0)
            ->addDays($daysFromTomorrow)
            ->utc();
        $voyage = Voyage::create([
            'bus_id' => $bus->id,
            'trajet_id' => $trajet->id,
            'date_depart' => $depart,
            'prix' => 5,
            'statut' => 'programme',
        ]);

        foreach ([
            ['lieu' => 'Essaouira Centre-ville', 'minutes' => 0, 'distance' => 0],
            ['lieu' => 'Essaouira Médina', 'minutes' => 10, 'distance' => 2],
            ['lieu' => 'Essaouira Bab Doukkala', 'minutes' => 20, 'distance' => 4],
            [
                'lieu' => $destination,
                'minutes' => $destination === 'Essaouira Gare routière' ? 30 : 180,
                'distance' => $destination === 'Essaouira Gare routière' ? 6 : 175,
            ],
        ] as $position => $arret) {
            VoyageArret::create([
                'voyage_id' => $voyage->id,
                'position' => $position,
                'lieu' => $arret['lieu'],
                'date_heure' => $depart->copy()->addMinutes($arret['minutes']),
                'distance_km' => $arret['distance'],
            ]);
        }

        return $voyage->load('arrets');
    }
}
