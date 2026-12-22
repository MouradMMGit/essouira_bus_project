<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\User;
use App\Models\Voyage;
use Database\Seeders\DemoTransportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_dashboard_requires_an_admin_account(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_dashboard_charts_only_count_paid_confirmed_reservations_in_local_time(): void
    {
        $this->seed(DemoTransportSeeder::class);
        $voyages = Voyage::with('arrets')->orderBy('bus_id')->get()->unique('bus_id')->values();
        $firstVoyage = $voyages[0];
        $secondVoyage = $voyages[1];
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $this->recordPurchase($firstVoyage, $firstUser, '2026-12-21 09:05:00', 2);
        $this->recordPurchase($firstVoyage, $firstUser, '2026-12-21 09:45:00', 1);
        $this->recordPurchase($secondVoyage, $secondUser, '2026-12-21 17:15:00', 1);
        $this->recordPurchase($firstVoyage, $firstUser, '2026-12-21 12:00:00', 5, 'en_attente');
        $this->recordPurchase($firstVoyage, $firstUser, '2026-10-21 09:00:00', 4);

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Tableau de bord')
            ->assertSee('admin-sidebar-nav', false)
            ->assertDontSee('Paiements &amp; NFC')
            ->assertSee('Ventes de billets')
            ->assertSee('Réservations payées par jour')
            ->assertSee('admin-dashboard-grid', false)
            ->assertSee('Réservations payées par jour')
            ->assertSee('class="admin-chart-line"', false)
            ->assertSee('class="admin-chart-point"', false)
            ->assertSee('class="admin-scatter-point"', false)
            ->assertSee('class="admin-doughnut-segment"', false)
            ->assertViewHas('summary', fn ($summary): bool => (int) $summary->reservation_count === 3
                && (int) $summary->ticket_count === 4
                && (int) $summary->buyer_count === 2)
            ->assertViewHas('hourlyPurchases', fn (array $hours): bool => $hours[9] === 2 && $hours[17] === 1)
            ->assertViewHas('dailyPurchases', function (array $days): bool {
                $yesterday = collect($days)->firstWhere('date', '21/12');

                return count($days) === 30
                    && $days[0]['date'] === '23/11'
                    && $days[29]['date'] === '22/12'
                    && $yesterday['count'] === 3;
            })
            ->assertViewHas('maxDailyPurchases', 3)
            ->assertViewHas('scatterPurchases', fn (array $points): bool => $points === [
                ['hour' => 9, 'places' => 1, 'purchase_count' => 1],
                ['hour' => 9, 'places' => 2, 'purchase_count' => 1],
                ['hour' => 17, 'places' => 1, 'purchase_count' => 1],
            ])
            ->assertViewHas('busChartTotal', 3)
            ->assertViewHas('busChartSegments', fn (array $segments): bool => count($segments) === 2
                && $segments[0]['label'] === $firstVoyage->bus->immatriculation
                && $segments[0]['booking_count'] === 2
                && $segments[1]['booking_count'] === 1)
            ->assertViewHas('peakHour', '09h')
            ->assertViewHas('topBuses', fn ($buses): bool => $buses->first()->immatriculation === $firstVoyage->bus->immatriculation)
            ->assertViewHas('topLocations', function ($locations) use ($firstVoyage): bool {
                $departure = $firstVoyage->arrets->first();
                $popularLocation = $locations->firstWhere('lieu', $departure->lieu);

                return $popularLocation && (int) $popularLocation->booking_count >= 2;
            });
    }

    private function recordPurchase(
        Voyage $voyage,
        User $user,
        string $localPurchaseTime,
        int $places,
        string $reservationStatus = 'confirmee',
    ): void {
        $stops = $voyage->arrets;
        $amount = number_format((float) $voyage->prix * $places, 2, '.', '');
        $reservation = Reservation::create([
            'user_id' => $user->id,
            'voyage_id' => $voyage->id,
            'depart_arret_id' => $stops->first()->id,
            'arrivee_arret_id' => $stops->last()->id,
            'reference' => (string) Str::uuid(),
            'nombre_places' => $places,
            'montant_total' => $amount,
            'statut' => $reservationStatus,
        ]);

        DB::table('paiements')->insert([
            'reservation_id' => $reservation->id,
            'montant' => $amount,
            'methode' => 'bank',
            'statut' => 'paye',
            'reference_transaction' => (string) Str::uuid(),
            'created_at' => Carbon::parse($localPurchaseTime, 'Africa/Casablanca')->utc()->toDateTimeString(),
            'updated_at' => Carbon::parse($localPurchaseTime, 'Africa/Casablanca')->utc()->toDateTimeString(),
        ]);
    }
}
