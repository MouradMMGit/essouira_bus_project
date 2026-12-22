@extends('layouts.admin')

@section('title', 'Tableau de bord | EssaouiraBus')

@section('content')
<div class="admin-page-heading">
    <div>
        <span class="admin-kicker">VUE D'ENSEMBLE</span>
        <h1>Tableau de bord</h1>
        <p>Suivez les ventes confirmées sur les 30 derniers jours.</p>
    </div>
    <span class="admin-period">
        <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
        {{ $periodLabel }}
    </span>
</div>

<div class="admin-stat-grid">
    <article class="admin-stat-card">
        <div class="admin-stat-heading"><span>Réservations payées</span><span class="admin-stat-icon">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg>
        </span></div>
        <strong>{{ number_format((int) $summary->reservation_count, 0, ',', ' ') }}</strong>
        <span class="admin-stat-caption">achats confirmés</span>
    </article>
    <article class="admin-stat-card">
        <div class="admin-stat-heading"><span>Places vendues</span><span class="admin-stat-icon">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M16 5.5a3 3 0 0 1 0 5.8M18 14a5 5 0 0 1 3 4.5V20"/></svg>
        </span></div>
        <strong>{{ number_format((int) $summary->ticket_count, 0, ',', ' ') }}</strong>
        <span class="admin-stat-caption">places dans les réservations</span>
    </article>
    <article class="admin-stat-card">
        <div class="admin-stat-heading"><span>Ventes de billets</span><span class="admin-stat-icon">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/></svg>
        </span></div>
        <strong>{{ number_format((float) $summary->revenue, 2, ',', ' ') }} <small>DH</small></strong>
        <span class="admin-stat-caption">paiements réussis</span>
    </article>
    <article class="admin-stat-card">
        <div class="admin-stat-heading"><span>Voyageurs</span><span class="admin-stat-icon">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
        </span></div>
        <strong>{{ number_format((int) $summary->buyer_count, 0, ',', ' ') }}</strong>
        <span class="admin-stat-caption">acheteurs uniques</span>
    </article>
</div>

<div class="admin-dashboard-grid">
<section class="admin-panel admin-hourly-panel admin-dashboard-hourly">
    <div class="admin-panel-heading">
        <div>
            <h2>Réservations payées par jour</h2>
            <p>Achats confirmés chaque jour sur les 30 derniers jours.</p>
        </div>
        @if ($peakHour)
            <span class="admin-highlight">Pic horaire à {{ $peakHour }}</span>
        @endif
    </div>
    @php
        $lineChartLeft = 34;
        $lineChartRight = 356;
        $lineChartTop = 14;
        $lineChartBottom = 132;
        $lineChartMax = max(1, $maxDailyPurchases);
        $lineChartPoints = [];
        $lineChartDots = [];
        $lineChartDateLabels = [];
        $dailyPurchaseCount = count($dailyPurchases);
        foreach ($dailyPurchases as $index => $day) {
            $x = $lineChartLeft + ($index / max(1, $dailyPurchaseCount - 1)) * ($lineChartRight - $lineChartLeft);
            $y = $lineChartBottom - ($day['count'] / $lineChartMax) * ($lineChartBottom - $lineChartTop);
            $lineChartPoints[] = sprintf('%.2f,%.2f', $x, $y);
            $lineChartDots[] = [
                'date' => $day['date'],
                'purchases' => $day['count'],
                'x' => $x,
                'y' => $y,
            ];
            if ($index % 5 === 0 || $index === $dailyPurchaseCount - 1) {
                $lineChartDateLabels[] = [
                    'label' => $day['date'],
                    'x' => $x,
                ];
            }
        }
        $lineChartTicks = array_values(array_unique([0, (int) ceil($lineChartMax / 2), $lineChartMax]));
        $lineChartGrid = [];
        foreach ($lineChartTicks as $tick) {
            $lineChartGrid[] = [
                'value' => $tick,
                'y' => $lineChartBottom - ($tick / $lineChartMax) * ($lineChartBottom - $lineChartTop),
            ];
        }
    @endphp
    <div class="admin-chart-scroll">
        <svg class="admin-data-chart" viewBox="0 0 370 180" role="img" aria-labelledby="daily-chart-title daily-chart-description">
            <title id="daily-chart-title">Réservations payées par jour</title>
            <desc id="daily-chart-description">Nombre de réservations confirmées pour chacun des 30 derniers jours.</desc>
            @foreach ($lineChartGrid as $tick)
                <line class="admin-chart-grid" x1="{{ $lineChartLeft }}" y1="{{ $tick['y'] }}" x2="{{ $lineChartRight }}" y2="{{ $tick['y'] }}" />
                <text class="admin-chart-label" x="{{ $lineChartLeft - 12 }}" y="{{ $tick['y'] + 4 }}" text-anchor="end">{{ $tick['value'] }}</text>
            @endforeach
            <polyline class="admin-chart-line" points="{{ implode(' ', $lineChartPoints) }}" />
            @foreach ($lineChartDots as $point)
                <circle class="admin-chart-point" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="2.5">
                    <title>{{ $point['purchases'] }} réservation(s) le {{ $point['date'] }}</title>
                </circle>
            @endforeach
            @foreach ($lineChartDateLabels as $day)
                <text class="admin-chart-label" x="{{ $day['x'] }}" y="160" text-anchor="middle">{{ $day['label'] }}</text>
            @endforeach
        </svg>
    </div>
    @if ($maxDailyPurchases === 0)
        <p class="admin-empty">Aucun achat payé sur cette période.</p>
    @endif
</section>

    <section class="admin-panel admin-dashboard-ranking-buses">
        <div class="admin-panel-heading">
            <div>
                <h2>Bus les plus réservés</h2>
                <p>Classement selon les réservations payées.</p>
            </div>
        </div>
        @forelse ($topBuses as $bus)
            <div class="admin-ranking">
                <div class="admin-ranking-label"><span>{{ $bus->immatriculation }}</span><strong>{{ $bus->booking_count }} réserv.</strong></div>
                <div class="admin-ranking-track"><span style="width: {{ $bus->bar_width }}%"></span></div>
            </div>
        @empty
            <p class="admin-empty">Aucune réservation payée sur cette période.</p>
        @endforelse
    </section>

    <section class="admin-panel admin-dashboard-ranking-stops">
        <div class="admin-panel-heading">
            <div>
                <h2>Arrêts les plus demandés</h2>
                <p>Départs et arrivées des réservations payées.</p>
            </div>
        </div>
        @forelse ($topLocations as $location)
            <div class="admin-ranking">
                <div class="admin-ranking-label"><span>{{ $location->lieu }}</span><strong>{{ $location->booking_count }} réserv.</strong></div>
                <div class="admin-ranking-track"><span style="width: {{ $location->bar_width }}%"></span></div>
            </div>
        @empty
            <p class="admin-empty">Aucun arrêt réservé sur cette période.</p>
        @endforelse
    </section>

    <section class="admin-panel admin-dashboard-scatter">
        <div class="admin-panel-heading">
            <div>
                <h2>Heure d'achat et places réservées</h2>
                <p>Chaque point regroupe les réservations payées de même heure et de même nombre de places.</p>
            </div>
        </div>
        @php
            $scatterLeft = 34;
            $scatterRight = 356;
            $scatterTop = 14;
            $scatterBottom = 132;
            $scatterYTicks = array_values(array_unique([0, (int) ceil($maxScatterPlaces / 2), $maxScatterPlaces]));
            $scatterGrid = [];
            foreach ($scatterYTicks as $tick) {
                $scatterGrid[] = [
                    'value' => $tick,
                    'y' => $scatterBottom - ($tick / $maxScatterPlaces) * ($scatterBottom - $scatterTop),
                ];
            }
            $scatterHours = [];
            foreach ([0, 6, 12, 18, 23] as $hour) {
                $scatterHours[] = [
                    'label' => sprintf('%02d', $hour).' h',
                    'x' => $scatterLeft + ($hour / 23) * ($scatterRight - $scatterLeft),
                ];
            }
            $scatterPoints = [];
            foreach ($scatterPurchases as $point) {
                $scatterPoints[] = [
                    'hour' => $point['hour'],
                    'places' => $point['places'],
                    'purchase_count' => $point['purchase_count'],
                    'x' => $scatterLeft + ($point['hour'] / 23) * ($scatterRight - $scatterLeft),
                    'y' => $scatterBottom - ($point['places'] / $maxScatterPlaces) * ($scatterBottom - $scatterTop),
                    'radius' => min(6, 3 + sqrt($point['purchase_count'])),
                ];
            }
        @endphp
        <div class="admin-chart-scroll">
            <svg class="admin-data-chart" viewBox="0 0 370 180" role="img" aria-labelledby="scatter-chart-title scatter-chart-description">
                <title id="scatter-chart-title">Achats par heure et nombre de places</title>
                <desc id="scatter-chart-description">Nuage de points des heures locales d'achat et du nombre de places par réservation payée.</desc>
                @foreach ($scatterGrid as $tick)
                    <line class="admin-chart-grid" x1="{{ $scatterLeft }}" y1="{{ $tick['y'] }}" x2="{{ $scatterRight }}" y2="{{ $tick['y'] }}" />
                    <text class="admin-chart-label" x="{{ $scatterLeft - 12 }}" y="{{ $tick['y'] + 4 }}" text-anchor="end">{{ $tick['value'] }}</text>
                @endforeach
                @foreach ($scatterHours as $hour)
                    <text class="admin-chart-label" x="{{ $hour['x'] }}" y="246" text-anchor="middle">{{ $hour['label'] }}</text>
                @endforeach
                @forelse ($scatterPoints as $point)
                    <circle class="admin-scatter-point" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="{{ $point['radius'] }}">
                        <title>{{ $point['purchase_count'] }} réservation(s) à {{ sprintf('%02d', $point['hour']) }} h, {{ $point['places'] }} place(s) par réservation</title>
                    </circle>
                @empty
                    <text class="admin-chart-empty" x="195" y="80" text-anchor="middle">Aucun achat payé sur cette période.</text>
                @endforelse
            </svg>
        </div>
    </section>

    <section class="admin-panel admin-dashboard-doughnut">
        <div class="admin-panel-heading">
            <div>
                <h2>Réservations par bus</h2>
                <p>Répartition des achats confirmés, avec les bus moins réservés regroupés dans « Autres ».</p>
            </div>
        </div>
        @php
            $busChartCircumference = 2 * pi() * 78;
            $busChartOffset = 0;
            $busChartColors = ['#2563eb', '#0f766e', '#f59e0b', '#8b5cf6', '#ef4444', '#94a3b8'];
            $busChartSvgSegments = [];
            foreach ($busChartSegments as $index => $segment) {
                $segmentLength = $busChartTotal > 0
                    ? $segment['booking_count'] / $busChartTotal * $busChartCircumference
                    : 0;
                $busChartSvgSegments[] = [
                    'label' => $segment['label'],
                    'booking_count' => $segment['booking_count'],
                    'percentage' => $busChartTotal > 0
                        ? (int) round($segment['booking_count'] / $busChartTotal * 100)
                        : 0,
                    'color' => $busChartColors[$index % count($busChartColors)],
                    'dasharray' => sprintf('%.2f %.2f', $segmentLength, $busChartCircumference - $segmentLength),
                    'dashoffset' => -$busChartOffset,
                ];
                $busChartOffset += $segmentLength;
            }
        @endphp
        <div class="admin-doughnut-layout">
            <svg class="admin-doughnut-chart" viewBox="0 0 240 240" role="img" aria-labelledby="bus-chart-title bus-chart-description">
                <title id="bus-chart-title">Réservations payées par bus</title>
                <desc id="bus-chart-description">Répartition des réservations payées entre les bus sur les 30 derniers jours.</desc>
                <circle class="admin-doughnut-track" cx="120" cy="120" r="78" />
                @foreach ($busChartSvgSegments as $segment)
                    <circle class="admin-doughnut-segment" cx="120" cy="120" r="78"
                            stroke="{{ $segment['color'] }}"
                            stroke-dasharray="{{ $segment['dasharray'] }}"
                            stroke-dashoffset="{{ $segment['dashoffset'] }}"
                            transform="rotate(-90 120 120)">
                        <title>{{ $segment['label'] }} : {{ $segment['booking_count'] }} réservation(s), {{ $segment['percentage'] }} %</title>
                    </circle>
                @endforeach
                <text class="admin-doughnut-total" x="120" y="116" text-anchor="middle">{{ $busChartTotal }}</text>
                <text class="admin-doughnut-caption" x="120" y="139" text-anchor="middle">réservations</text>
            </svg>
            <ul class="admin-doughnut-legend">
                @forelse ($busChartSvgSegments as $segment)
                    <li>
                        <span class="admin-doughnut-swatch" style="--chart-color: {{ $segment['color'] }}"></span>
                        <span class="admin-doughnut-label">{{ $segment['label'] }}</span>
                        <strong>{{ $segment['booking_count'] }} · {{ $segment['percentage'] }}%</strong>
                    </li>
                @empty
                    <li class="admin-doughnut-empty">Aucune réservation payée.</li>
                @endforelse
            </ul>
        </div>
    </section>
</div>

<section class="admin-panel admin-recent-panel">
    <div class="admin-panel-heading">
        <div>
            <h2>Achats récents</h2>
            <p>Les dernières réservations confirmées et payées.</p>
        </div>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Voyageur</th>
                    <th scope="col">Bus</th>
                    <th scope="col">Trajet réservé</th>
                    <th scope="col">Places</th>
                    <th scope="col">Montant</th>
                    <th scope="col">Achat · Maroc</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentPurchases as $purchase)
                    <tr>
                        <td>{{ $purchase->customer }}</td>
                        <td>{{ $purchase->bus }}</td>
                        <td>{{ $purchase->departure ?? '—' }} → {{ $purchase->arrival ?? '—' }}</td>
                        <td>{{ $purchase->nombre_places }}</td>
                        <td>{{ number_format((float) $purchase->montant, 2, ',', ' ') }} DH</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($purchase->created_at, 'UTC')->timezone('Africa/Casablanca')->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="admin-empty">Aucun achat payé sur cette période.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
