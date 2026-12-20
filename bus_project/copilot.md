# EssaouiraBus handoff

## Recent bus schedule changes

- The homepage lists ten local demo buses and supports live search by stop, route, or bus number.
- DEMO-ESS-04 and DEMO-ESS-05 share the Centre-ville to Gare routiere route and depart together at 07:30. Both reach Ghazoua at 08:00. Their cards show a shared-departure badge so the duplicate service is visible.
- `bus_project/database/seeders/DemoTransportSeeder.php` alternates outbound and return runs. The outbound stop order is Centre-ville, Medina, Bab Doukkala, Ghazoua, Port, Gare routiere. Return runs use the reverse order.
- On the return schedule, Ghazoua to Bab Doukkala takes 30 minutes. For example, DEMO-ESS-04 reaches Ghazoua at 10:00 and Bab Doukkala at 10:30 on its 09:30 return.
- The seeder preserves trips that already have reservations. If seeded data looks old, run `php artisan db:seed --class=DemoTransportSeeder --no-interaction`; booked trips are not overwritten.

## Homepage image

- The hero uses the original illustration at `bus_project/public/images/essaouira-city-bus.svg`, not the brand logo.
- The hero image has rounded corners. Its surrounding white card was removed in `bus_project/public/css/app.css`.

## Relevant files

- `bus_project/resources/views/home.blade.php`: homepage hero, search, and bus list.
- `bus_project/resources/views/voyages/_departure-list.blade.php`: separate bus cards and shared-departure badge.
- `bus_project/database/seeders/DemoTransportSeeder.php`: demo buses and alternating timetables.
- `bus_project/tests/Feature/VoyageOrderingTest.php`: search, paired arrivals, and 30-minute return-leg coverage.

## Verification

- Run the full suite with `php artisan test --compact`.
- Latest verification: all 21 tests passed.
