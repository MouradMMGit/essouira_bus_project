# EssaouiraBus: Code-Level Explanation

This is a technical walkthrough of the bus search, timetable, booking, admin, and security code. It is intended as a guide for presenting and maintaining the project.

## 1. Stack and database model

The application uses Laravel, PHP 8.5, Blade templates, Eloquent ORM, and MySQL. The transport data is represented by these models:

- `Bus` (`app/Models/Bus.php`) has many `Voyage` records.
- `Trajet` stores the route's `ville_depart`, `destination`, and distance.
- `Voyage` belongs to a bus and route, and has ordered `VoyageArret` records and `Reservation` records.
- `VoyageArret` represents one stop in one specific voyage. Its `position` determines its order; `date_heure` is the scheduled time.
- `Reservation` belongs to a user and voyage and points to its boarding and arrival `VoyageArret` rows.

The migration `database/migrations/2026_12_20_172317_create_voyage_arrets_and_reservation_segments.php` creates `voyage_arrets`, adds `depart_arret_id` and `arrivee_arret_id` to reservations, and backfills the old voyage endpoints. It has a unique constraint on `(voyage_id, position)`, so a voyage cannot contain two stops with the same position.

## 2. Route and request flow

Routes are split by area and loaded from the app's route setup:

- `routes/home.php`: `GET /`, named `home`.
- `routes/order.php`: `GET /voyages`, `GET /bus/{voyage}`, authenticated order creation/submission, reservation display, and cancellation.
- `routes/auth.php`: authenticated `/home` redirect.

The main trip route uses implicit route-model binding: `{voyage}` is resolved to a `Voyage` model before `VoyageOrderController` runs. The Blade views generate links and form actions using named routes such as `buses.show` and `orders.store`.

## 3. Demo schedule algorithm

`database/seeders/DemoTransportSeeder.php`:

1. Finds or creates the Essaouira Centre-ville -> Gare routiere `Trajet`.
2. Uses `Carbon::tomorrow('Africa/Casablanca')` for the service date and converts stored timestamps to UTC.
3. Creates or finds ten demo `Bus` rows.
4. Gives each bus its own first departure. DEMO-ESS-04 and DEMO-ESS-05 both start at 07:30.
5. Creates later runs in two-hour increments until 20:00. `$aller` starts as `true` per bus and flips each loop, so each bus alternates outbound and return direction.
6. Replaces the stops for an unbooked run with the selected direction's ordered stop array and offsets.

Outbound stop offsets from the departure are 0, 15, 25, 30, 45, and 60 minutes for Centre-ville, Medina, Bab Doukkala, Ghazoua, Port, and Gare routiere. Return offsets are 0, 15, 30, 60, 70, and 85 minutes for Gare routiere, Port, Ghazoua, Bab Doukkala, Medina, and Centre-ville. Thus Ghazoua -> Bab Doukkala is 60 - 30 = 30 minutes on the return run.

DEMO-ESS-04 and DEMO-ESS-05 both leave Centre-ville at 07:30 and reach Ghazoua at 08:00. The test seeder is repeatable: it finds voyages by bus and departure timestamp. It skips any voyage with reservations so booked data is not overwritten. It also cancels unbooked next-day demo voyages for old demo buses 11-15.

To apply the sample schedule to a local database:

```sh
php artisan db:seed --class=DemoTransportSeeder --no-interaction
```

Each developer has a separate local database, so this command only affects the database configured on the machine where it is run.

## 4. Homepage query and live search

### Controller query

`app/Http/Controllers/homeController.php` has two public actions:

- `index()` validates optional `lieu`, gets local tomorrow voyages, keeps the first result for each `bus_id`, and limits the homepage to ten buses.
- `voyagesDisponibles()` applies the submitted search and passes distinct-bus results to a `LengthAwarePaginator`.

Both use `voyagesLocaux()`. It starts with `Voyage::pourDemain()`, then uses Eloquent relationship constraints (`whereHas` / `whereDoesntHave`) to require a programmed voyage with stops, valid stop times, and an Essaouira route. When a search term exists, it adds alternatives matching a stop name, route start/end, or bus registration number. `Voyage::pourDemain()` in `app/Models/Voyage.php` defines the Casablanca day boundaries, converts them to UTC, eager-loads `trajet`, `bus`, and `arrets`, and orders by departure time and ID.

`paginateDistinctBusVoyages()` currently loads the matching collection, calls `unique('bus_id')`, and then builds the paginator. This keeps the list to one representative voyage per bus.

### Blade card data

`resources/views/home.blade.php` passes the result collection and search term to `voyages/_departure-list.blade.php`. It also counts cards by `trajet_id` plus the exact `date_depart` ISO timestamp. The partial displays the shared-departure badge when that count is greater than one; this is why both paired buses get the same badge.

Each card includes:

- `data-search`: bus number, route start/end, and stop names.
- `data-stop-times`: JSON containing each stop name, display time, and ISO timestamp. `JSON_HEX_*` flags protect the JSON when it is embedded in an HTML attribute.
- `data-next-arrival-time` and `data-next-arrival-stop`: elements the browser updates while searching.

### JavaScript filtering

The inline script in `home.blade.php` normalizes input by lowercasing it, applying Unicode NFD normalization, removing combining accent marks, and trimming whitespace. On every `input` event it:

1. Compares normalized search text with each card's `data-search`.
2. Sets the card's `hidden` property for non-matches.
3. Finds the first matching stop in that card's `data-stop-times` and updates the next-stop name/time. With an empty search it uses the first stop.
4. Updates the visible result count and the accessible no-results message.

This live filtering runs against the ten cards already rendered on the homepage. Submitting the form performs a normal GET request to `voyages.disponibles` for server-side filtering.

## 5. Daily timetable and selected run

The public detail route is `GET /bus/{voyage}`. `VoyageOrderController::show()` loads the selected `Voyage` and calls the private `detail()` method.

`detail()` eager-loads the voyage's bus, route, and stops; rejects voyages that are not valid for tomorrow; then loads all programmed runs for that bus on the same Casablanca service day. It excludes runs with missing stop times and orders runs by departure. It flattens those stops to find the first stop whose `date_heure` is not earlier than now, which the Blade page marks as the next stop.

`resources/views/voyages/show.blade.php` renders one section per run, with an ordered list of stops. Each run links to its own `buses.show` page and booking anchor, so booking stays attached to the selected `Voyage`, rather than merely to the bus. The Maps URL is built from the first and last stops with `http_build_query`; it opens public Google Maps directions and does not call a live Directions API.

The booking form's JavaScript reads ISO timestamps from the stop options and calculates:

```text
durationMinutes = arrivalTimestamp - boardingTimestamp
```

It also hides arrival options whose `position` is not after the selected boarding position. The server repeats this ordering validation; client-side JavaScript is only for convenience, not security.

## 6. Booking validation and seat availability

`VoyageOrderController::store()` validates these request fields:

- `depart_arret_id`: required integer referencing `voyage_arrets`.
- `arrivee_arret_id`: required integer referencing `voyage_arrets`.
- `nombre_places`: required positive integer.

Inside `DB::transaction()`, it locks the bus and voyage rows, reloads the route and stops, checks that the voyage is bookable tomorrow, and verifies both selected stop IDs belong to that voyage. It rejects an arrival stop whose `position` is less than or equal to the boarding stop's position. It then asks `Voyage::placesDisponibles()` for remaining seats and creates a pending reservation with a UUID reference and `prix * nombre_places` total.

`Voyage::placesDisponibles()` only counts active reservations (`en_attente` and `confirmee`). It checks every segment between the requested stop positions. A reservation occupies a segment when:

```text
reservation.depart.position <= segment.position
and reservation.arrivee.position > segment.position
```

It finds the highest number of occupied seats across the selected segments and subtracts that from the bus capacity. This allows two passengers to share the same bus if their travel segments do not overlap.

`cancel()` also uses a transaction and row locks. It only allows the reservation owner to cancel a pending reservation; cancelling changes its status to `annulee`, releasing its seats.

The POST route is behind `auth`, and the Blade form includes `@csrf`. The controller validates all important values again on the server.

## 7. Authentication and brute-force throttling

Fortify is registered in `app/Providers/FortifyServiceProvider.php`. The `login` limiter uses:

```php
Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request))
```

`config/fortify.php` maps the login limiter name to `login`, and the active `POST /login` route has `throttle:login` middleware. It limits requests per account/email and IP key, then responds with HTTP 429 while the one-minute window is active. The active cache store is the database. Two-factor support is configured but is optional unless users enable it.

The local admin uses email to sign in. Its setup values are kept in `.env` for this local environment; normal login checks the database account, not the environment variables. Laravel stores the password as a hash through the `User` model's `password` cast. Never put the actual password in this explanation or commit `.env`. The role middleware checks the user's stored `role` before granting access to admin pages.

## 8. Homepage visuals and styles

`resources/views/home.blade.php` uses `public/images/essaouira-city-bus.svg` for the hero. `public/css/app.css` styles the image to be rounded and leaves its surrounding hero container transparent with no white card or shadow. The brand logo remains in the navigation and bus cards. The shared layout in `resources/views/layouts/app.blade.php` provides the header and footer.

## 9. Tests and verification

`tests/Feature/VoyageOrderingTest.php` uses `RefreshDatabase` and freezes Carbon time so “tomorrow” tests are deterministic. It covers:

- search by stop, route, and bus number;
- a repeatable seeder with ten buses and the expected number of daily runs;
- full-day schedules and booking a selected departure;
- DEMO-ESS-04 and DEMO-ESS-05 arriving at Ghazoua together at 08:00;
- the 30-minute Ghazoua -> Bab Doukkala return leg;
- segment capacity, invalid routes, and reservation cancellation.

Run the complete suite with:

```sh
php artisan test --compact
```

The latest full run passed 21 tests and 105 assertions. Demo times are illustrative; confirm real stop times with the local bus operator before using them as official schedules.
