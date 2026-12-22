<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    private const TIMEZONE = 'Africa/Casablanca';

    public function index(): View
    {
        $now = Carbon::now(self::TIMEZONE);
        $periodStart = $now->copy()->subDays(29)->startOfDay();
        $periodEnd = $now->copy();
        $startUtc = $periodStart->copy()->utc();
        $endUtc = $periodEnd->copy()->utc();

        $summary = $this->paidBookings($startUtc, $endUtc)
            ->selectRaw('COUNT(*) as reservation_count')
            ->selectRaw('COALESCE(SUM(reservations.nombre_places), 0) as ticket_count')
            ->selectRaw('COALESCE(SUM(paiements.montant), 0) as revenue')
            ->selectRaw('COUNT(DISTINCT reservations.user_id) as buyer_count')
            ->first();

        $hourlyPurchases = array_fill(0, 24, 0);
        $dailyPurchases = [];
        $dailyPurchaseIndexes = [];
        for ($dayOffset = 0; $dayOffset < 30; $dayOffset++) {
            $day = $periodStart->copy()->addDays($dayOffset);
            $dayKey = $day->format('Y-m-d');
            $dailyPurchaseIndexes[$dayKey] = count($dailyPurchases);
            $dailyPurchases[] = [
                'date' => $day->format('d/m'),
                'count' => 0,
            ];
        }
        $scatterPurchases = [];
        $this->paidBookings($startUtc, $endUtc)
            ->select('paiements.created_at', 'reservations.nombre_places')
            ->orderBy('paiements.created_at')
            ->cursor()
            ->each(function (object $purchase) use (&$hourlyPurchases, &$dailyPurchases, $dailyPurchaseIndexes, &$scatterPurchases): void {
                $localPurchaseTime = Carbon::parse($purchase->created_at, 'UTC')
                    ->timezone(self::TIMEZONE);
                $hour = (int) $localPurchaseTime->format('G');
                $hourlyPurchases[$hour]++;
                $dayKey = $localPurchaseTime->format('Y-m-d');
                $dailyPurchases[$dailyPurchaseIndexes[$dayKey]]['count']++;

                $places = (int) $purchase->nombre_places;
                $key = $hour.':'.$places;
                if (! isset($scatterPurchases[$key])) {
                    $scatterPurchases[$key] = [
                        'hour' => $hour,
                        'places' => $places,
                        'purchase_count' => 0,
                    ];
                }
                $scatterPurchases[$key]['purchase_count']++;
            });
        $scatterPurchases = array_values($scatterPurchases);
        usort($scatterPurchases, static fn (array $first, array $second): int => [$first['hour'], $first['places']] <=> [$second['hour'], $second['places']]);
        $maxScatterPlaces = max(1, max(array_column($scatterPurchases, 'places') ?: [1]));

        $busBookingDistribution = $this->paidBookings($startUtc, $endUtc)
            ->join('voyages', 'voyages.id', '=', 'reservations.voyage_id')
            ->join('bus', 'bus.id', '=', 'voyages.bus_id')
            ->select('bus.immatriculation')
            ->selectRaw('COUNT(*) as booking_count')
            ->groupBy('bus.id', 'bus.immatriculation')
            ->orderByDesc('booking_count')
            ->orderBy('bus.immatriculation')
            ->get();
        $topBuses = $busBookingDistribution->take(5);
        $busChartSegments = $busBookingDistribution
            ->take(5)
            ->map(static fn (object $bus): array => [
                'label' => $bus->immatriculation,
                'booking_count' => (int) $bus->booking_count,
            ])
            ->values()
            ->all();
        $otherBusBookings = (int) $busBookingDistribution->skip(5)->sum('booking_count');
        if ($otherBusBookings > 0) {
            $busChartSegments[] = [
                'label' => 'Autres',
                'booking_count' => $otherBusBookings,
            ];
        }
        $busChartTotal = (int) $busBookingDistribution->sum('booking_count');

        $departures = $this->paidBookings($startUtc, $endUtc)
            ->join('voyage_arrets as depart_arrets', 'depart_arrets.id', '=', 'reservations.depart_arret_id')
            ->select('depart_arrets.lieu as lieu')
            ->selectRaw('COUNT(*) as booking_count')
            ->groupBy('depart_arrets.lieu');
        $arrivals = $this->paidBookings($startUtc, $endUtc)
            ->join('voyage_arrets as arrivee_arrets', 'arrivee_arrets.id', '=', 'reservations.arrivee_arret_id')
            ->select('arrivee_arrets.lieu as lieu')
            ->selectRaw('COUNT(*) as booking_count')
            ->groupBy('arrivee_arrets.lieu');
        $topLocations = DB::query()
            ->fromSub($departures->unionAll($arrivals), 'reserved_locations')
            ->select('lieu')
            ->selectRaw('SUM(booking_count) as booking_count')
            ->groupBy('lieu')
            ->orderByDesc('booking_count')
            ->orderBy('lieu')
            ->limit(5)
            ->get();

        $maxBusBookings = max(1, (int) $topBuses->max('booking_count'));
        $topBuses->each(function (object $bus) use ($maxBusBookings): void {
            $bus->bar_width = (int) round($bus->booking_count / $maxBusBookings * 100);
        });
        $maxLocationBookings = max(1, (int) $topLocations->max('booking_count'));
        $topLocations->each(function (object $location) use ($maxLocationBookings): void {
            $location->bar_width = (int) round($location->booking_count / $maxLocationBookings * 100);
        });

        $recentPurchases = $this->paidBookings($startUtc, $endUtc)
            ->join('users', 'users.id', '=', 'reservations.user_id')
            ->join('voyages', 'voyages.id', '=', 'reservations.voyage_id')
            ->join('bus', 'bus.id', '=', 'voyages.bus_id')
            ->leftJoin('voyage_arrets as depart_arrets', 'depart_arrets.id', '=', 'reservations.depart_arret_id')
            ->leftJoin('voyage_arrets as arrivee_arrets', 'arrivee_arrets.id', '=', 'reservations.arrivee_arret_id')
            ->select([
                'users.name as customer',
                'bus.immatriculation as bus',
                'depart_arrets.lieu as departure',
                'arrivee_arrets.lieu as arrival',
                'reservations.nombre_places',
                'paiements.montant',
                'paiements.created_at',
            ])
            ->latest('paiements.created_at')
            ->limit(6)
            ->get();

        $maxHourlyPurchases = max($hourlyPurchases);
        $maxDailyPurchases = max(array_column($dailyPurchases, 'count'));
        $peakHour = $maxHourlyPurchases > 0
            ? sprintf('%02dh', array_search($maxHourlyPurchases, $hourlyPurchases, true))
            : null;

        return view('admin.dashboard', [
            'summary' => $summary,
            'hourlyPurchases' => $hourlyPurchases,
            'maxHourlyPurchases' => $maxHourlyPurchases,
            'dailyPurchases' => $dailyPurchases,
            'maxDailyPurchases' => $maxDailyPurchases,
            'scatterPurchases' => $scatterPurchases,
            'maxScatterPlaces' => $maxScatterPlaces,
            'busChartSegments' => $busChartSegments,
            'busChartTotal' => $busChartTotal,
            'peakHour' => $peakHour,
            'topBuses' => $topBuses,
            'topLocations' => $topLocations,
            'recentPurchases' => $recentPurchases,
            'periodLabel' => $periodStart->format('d/m/Y').' – '.$now->format('d/m/Y'),
        ]);
    }

    private function paidBookings(Carbon $startUtc, Carbon $endUtc): Builder
    {
        return DB::table('paiements')
            ->join('reservations', 'reservations.id', '=', 'paiements.reservation_id')
            ->where('paiements.statut', 'paye')
            ->where('reservations.statut', 'confirmee')
            ->whereBetween('paiements.created_at', [
                $startUtc->toDateTimeString(),
                $endUtc->toDateTimeString(),
            ]);
    }
}
