# EssaouiraBus - Copilot handoff

## Project context

- Laravel application using PHP 8.5.12, Blade views, and a local MySQL database.
- This is a shared group project. Read `bus_project/CLAUDE.md` before making more changes; the team uses feature branches, local databases, new migrations for schema changes, and area-specific route files.
- The worktree was already substantially modified before this session. Preserve unrelated edits and do not reset or clean the worktree.
- User's product requirements: Essaouira city routes only, 5 DH fares, departures for tomorrow, searchable bus/stop/route cards, full-day schedules, and booking a selected bus run between two stops.

## Local administrator account

- Created an administrator in this machine's local MySQL database with display name `Admin` and login email `admin@essaouirabus.local`.
- Login uses email, not a username. The account's email is marked verified so it can access verified routes without an email delivery service.
- A strong random password is stored only in the ignored `bus_project/.env` file under `ADMIN_PASSWORD`; the other local settings are `ADMIN_NAME` and `ADMIN_EMAIL`. The password was not printed in chat or stored in source control.
- The stored password hash and `admin` role were verified. This user is local to this database; teammates use their own local databases and need their own admin setup.

## Decisions confirmed with the user

- Outbound route: Centre-ville -> Medina -> Bab Doukkala -> Ghazoua -> Port -> Gare routiere.
- Return runs use the reverse stop order.
- Ghazoua -> Bab Doukkala takes about 30 minutes.
- Two buses should run the same route at the same time.
- DEMO-ESS-04 and DEMO-ESS-05 are the paired buses.
- The hero should not reuse the logo or have a white card around it. The user accepted the illustration and requested rounded corners.

## Demo buses and schedules

- `bus_project/database/seeders/DemoTransportSeeder.php` creates ten demo buses, DEMO-ESS-01 through DEMO-ESS-10, with repeated runs every two hours through 20:00.
- Each bus alternates outbound and return direction. The outbound stop offsets from departure are 0, 15, 25, 30, 45, and 60 minutes. The return offsets are 0, 15, 30, 60, 70, and 85 minutes.
- DEMO-ESS-04 and DEMO-ESS-05 both depart Centre-ville at 07:30 and reach Ghazoua at 08:00. Their homepage cards are separate and have a `2 bus partent ensemble à 07:30` badge.
- Example return for DEMO-ESS-04: it leaves Gare routiere at 09:30, reaches Ghazoua at 10:00, and Bab Doukkala at 10:30. This is the 30-minute leg the user specified.
- The seeder updates the next-day demo schedules, but skips a voyage with existing reservations to preserve those bookings. It also cancels unbooked next-day demo voyages for old demo buses 11-15.
- This session ran `php artisan db:seed --class=DemoTransportSeeder --no-interaction` against the local MySQL database. If another developer's local data is stale, they can run the same command themselves.

## Homepage search and paired bus display

- `bus_project/app/Http/Controllers/homeController.php` validates the `lieu` search input, limits public results to local Essaouira routes, and lists at most one representative departure per bus.
- `bus_project/resources/views/home.blade.php` places the search below the hero and above the bus list. Live filtering is accent-insensitive and searches the card's stop names, route, and bus number; it updates the next matching stop/time, result count, and no-results state.
- `bus_project/resources/views/voyages/_departure-list.blade.php` renders each bus card with its bus number, route, next arrival, and fare. The homepage groups departures by route and exact departure timestamp to label the two simultaneous buses. The label is passed from the homepage; the paginated availability page includes the same partial without that grouping data.
- The homepage search has been browser-checked with `Ghazoua`; DEMO-ESS-04 and DEMO-ESS-05 both appear at 08:00.

## Schedules and booking

- `bus_project/app/Http/Controllers/VoyageOrderController.php` loads the selected bus's programmed voyages and stops for the service day and determines the next upcoming stop.
- `bus_project/resources/views/voyages/show.blade.php` displays every scheduled run and its ordered stops. Users can select a particular run and, when authenticated, choose boarding and arrival stops.
- The booking form submits stop IDs and seat count with CSRF protection. The controller validates the stop order, next-day eligibility, and capacity in a database transaction; reservations store the selected voyage and route segment.
- The browser's duration estimate is calculated from the selected stops' scheduled datetimes. For the return schedule, Ghazoua -> Bab Doukkala is now 30 minutes.
- The detail page links to public Google Maps directions for the first and last stops. It is a directions link, not an embedded/live Maps API estimate.

## Hero and footer

- The hero uses the original project illustration `bus_project/public/images/essaouira-city-bus.svg`; the brand logo remains in the navigation and bus cards.
- `bus_project/public/css/app.css` removes the hero image container's white background, shadow, and padding, and rounds the image corners with an 18px radius.
- `bus_project/resources/views/layouts/app.blade.php` contains the branded footer and navigation links.

## Important files

- `bus_project/database/seeders/DemoTransportSeeder.php`: demo fleet and timetable data.
- `bus_project/app/Http/Controllers/homeController.php`: homepage and availability search.
- `bus_project/resources/views/home.blade.php`: homepage layout and live search.
- `bus_project/resources/views/voyages/_departure-list.blade.php`: bus cards and shared-departure badge.
- `bus_project/app/Http/Controllers/VoyageOrderController.php`: daily schedules and booking validation.
- `bus_project/resources/views/voyages/show.blade.php`: timetable, Maps link, and booking UI.
- `bus_project/public/css/app.css`: homepage, card, timetable, and footer styling.
- `bus_project/tests/Feature/VoyageOrderingTest.php`: search, full-day schedules, paired arrivals, booking, and the 30-minute return leg.

## Verification from this session

- `vendor/bin/pint --dirty --format agent` passed.
- `php artisan test --compact` passed: 21 tests, 105 assertions.
- `git diff --check` passed.
- Browser verification confirmed the paired 07:30 buses, both Ghazoua arrivals at 08:00, the 10:00 -> 10:30 return segment, the hero image, and live search.
