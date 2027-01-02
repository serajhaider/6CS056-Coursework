# FrameWalk — Photography in Nepal

Visitors compare shoots and meeting points. A verified customer can save places, request a shoot and track the photographer’s decision. One photographer manages the studio, portfolio and calendar. No payment is taken. Group walks and moderated reviews are additional features.

[Map flow and API checks](API_INTEGRATION_REPORT.md) · [Route inventory](ROUTES.md) · [Demonstration and assessment](DEMO.md) · [Release and deployment](DEPLOYMENT.md)

## Local WSL setup

Developed on PHP 8.5.4, Composer 2.10.3, Laravel 13.50.0, MySQL 8.4.13, Node 24.21.0 and npm 11.19.0. Use MySQL 8.0.16 or newer with enforced checks and functional indexes. Enable PDO MySQL, fileinfo, GD with WebP, mbstring, XML, cURL and the extensions required by Composer. The existing project already has a database and app key.

```sh
cd ~/6CS056/6CS056-Coursework
git status -sb
composer install
composer check-platform-reqs
npm ci
npm run build
php artisan migrate:status
```

For a first installation only, copy `.env.example` if `.env` is absent. Configure a private MySQL database and run `php artisan key:generate` only if a new installation has no key. Keep the original key on updates. Avoid the skeleton's `composer setup` shortcut on an existing installation.

1. Confirm the database target privately. Back up important data and review pending migrations. Run `php artisan migrate`. The three FrameWalk migrations extend the existing users table and add related tables.
2. On a new demo database run `php artisan db:seed` once. This adds seven shoots, seven sample places and 14 days of open and blocked starts. Rerunning extends the calendar and can recreate deleted sample entries. It skips existing slugs. Never use the sample calendar as real availability without checking it.
3. Run `php artisan serve` and visit the local address it prints. No permanent Node server or queue worker is needed after the build.
4. Configure SMTP and run `php artisan studio:owner` once in a trusted interactive terminal. Enter the owner's real email before making any customer account with that address. This claims the random locked seed identity or creates the single owner. Sign in by email and verify the code. Guests cannot choose this role. Use a separate email for a customer. The password prompts hide all typing and preserve spaces. Enter 12–72 characters within bcrypt’s 72-byte limit. Correct invalid fields in place. The first sign-in code lasts five minutes and can be resent after one minute. Visit `/studio` after verification.

## Private settings

- Set `APP_URL` to the exact browser origin and path. Use `http://127.0.0.1:8000` for a local server on that address. Set `APP_DEBUG=false` outside local development. `php artisan config:clear` reloads private settings after a change.
- Configure `MAIL_MAILER=smtp`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME` using your mail provider's instructions. Use a verified sender. FrameWalk refuses log-based delivery outside tests. A failed registration email leaves an unverified account. Once the connection works, sign in with its password and request a new code.
- For Gmail use `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_SCHEME=smtp` and `MAIL_PORT=587` with STARTTLS, or `smtps` on 465. Use your full Gmail address and a Google app password with 2-Step Verification. With no mail URL override, FrameWalk normalizes the Gmail settings at runtime and removes the spaces between app password groups. Never share these values.
- Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` and `GOOGLE_REDIRECT_URI` privately. Register `http://127.0.0.1:8000/google/callback` and `https://advfullstack-student.heraldcollege.edu.np/~USERNAME/coursework/google/callback` separately, with the real username. Use the matching URI on each host. Restrict test users while the OAuth app is in testing. [Socialite](https://laravel.com/docs/13.x/socialite) checks state. The app verifies the Google email and looks up the provider subject. Existing users must sign in first and explicitly connect Google from Account.
- Create a free Geoapify project and set `GEOAPIFY_KEY` privately on the server. Run `php artisan config:clear` after editing. Never prefix a secret with `VITE_`. In Studio → Locations → Add location, search for at least three characters, choose a landmark, check the pin and supply meeting instructions. Manual coordinates work without a key. Assign the saved location in Studio → Packages. MapLibre and OpenFreeMap require no Geoapify key.
- If uploads fail, check `upload_max_filesize`, `post_max_size`, WebP support and storage permissions. The app accepts images up to 5 MB and 4200 × 4200 pixels. Original metadata is removed by decoding and writing a new WebP file. Images use a checked Laravel route, so a public storage symlink is unnecessary.

## Location discovery

Explore → Nearby places opens `/places`. Search by city, address or name. **Use my location** requests permission and sorts on the device. Packages, location pages and booking forms show the saved address and coordinates even when interactive tiles fail. Only the photographer can search the external catalogue. Favourites and saved meeting points belong to the signed-in customer in MySQL. Grid/list preference is the only localStorage value used by FrameWalk.

## How a request works

A named route in `routes/web.php` selects a controller. An Explore request goes through `ExploreRequest`, an Eloquent query and the results partial. Normal navigation returns a page. Fetch returns the same escaped cards plus a count and suggestions. All writes use session authentication where required and Laravel CSRF protection.

One availability row represents one possible start. Its end is the latest permitted finish. A shorter shoot uses the same start. There is no automatic second start in the remaining time. Enter adjacent slots for back-to-back shoots. Store UTC and display Asia/Kathmandu. At submission `Reservations` locks the owner first, rechecks the slot and compares the current quote with the server-side review. It rejects changes and overlaps. A token makes a repeated submission return its existing reference. Price, name, times, contact, edits and meeting details are copied into the booking.

```mermaid
erDiagram
    USERS ||--o{ PACKAGES : photographs
    CATEGORIES ||--o{ PACKAGES : classifies
    LOCATIONS ||--o{ PACKAGES : hosts
    PACKAGES ||--o{ PHOTOS : contains
    USERS ||--o{ AVAILABILITY_SLOTS : offers
    PACKAGES o|--o{ AVAILABILITY_SLOTS : limits
    AVAILABILITY_SLOTS ||--o{ BOOKINGS : history
    USERS ||--o{ BOOKINGS : requests
    PACKAGES ||--o{ BOOKINGS : quoted
    USERS ||--o{ EMAIL_CHALLENGES : verifies
    USERS ||--o{ FAVOURITES : saves
    PACKAGES ||--o{ FAVOURITES : shortlisted
    USERS ||--o{ SAVED_LOCATIONS : saves
    LOCATIONS ||--o{ SAVED_LOCATIONS : remembered
    BOOKINGS ||--o| REVIEWS : earns
    USERS ||--o{ PHOTO_WALKS : organises
    LOCATIONS ||--o{ PHOTO_WALKS : hosts
    USERS ||--o{ REGISTRATIONS : joins
    PHOTO_WALKS ||--o{ REGISTRATIONS : admits
```

## Tests

`php artisan test` uses the local MySQL database `framewalk_testing`. Use an empty test schema and an account restricted to it. If you need separate settings, configure `.env.testing` privately with `APP_ENV=testing`, a test-only key and test credentials. The explicit MySQL command is equivalent to the default. For a quick check without the MySQL race, use `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test`.

```sh
DB_CONNECTION=mysql DB_DATABASE=framewalk_testing DB_URL='' php artisan test
node --test --test-isolation=none tests/Unit/coordinates.test.js
vendor/bin/pint --test
php artisan route:list --except-vendor
npm run build
```

Tests apply pending migrations and roll back ordinary test transactions. The concurrency test removes its own committed fixtures. `tests/TestCase.php` checks the configured and connected MySQL database before migrations and refuses existing users, categories or locations, cached configuration, external mail and non-testing environments. The race needs CLI pcntl and two independent MySQL connections. Mail, HTTP, Google and file fakes are confined to tests. Use real provider credentials only in separately authorised checks.

## Data sources and credits

Reviewed 31 December 2026 for an educational, non-commercial project. Recheck terms before launch or commercial work.

- [Geoapify forward geocoding](https://apidocs.geoapify.com/docs/geocoding/forward-geocoding/), [free quota](https://www.geoapify.com/pricing/) and [storage and attribution](https://www.geoapify.com/geocoding-api/). The free plan lists 3,000 credits per day and up to five requests per second. Only the studio searches Nepal, five candidates at a time. Cache responses for an hour. Keep the displayed Geoapify and source credits with reused places.
- [MapLibre GL JS](https://maplibre.org/maplibre-gl-js/docs/) renders [OpenFreeMap Liberty](https://openfreemap.org/quick_start/). Keep OpenMapTiles and [OpenStreetMap contributors](https://www.openstreetmap.org/copyright) visible. [Public interactive maps](https://openfreemap.org/) require no key and list no view quota. The application does no bulk downloads or offline tile caching. MapLibre is a large lazy-loaded bundle with a separate worker.
- Fraunces and DM Sans are locally bundled with Fontsource under the SIL Open Font License. The six individually cropped images from the supplied AI-generated Nepal sample are illustrative, including the photographer portrait. No actual identity, testimonial or site permission is implied. Replace samples with licensed studio photography.
- Locations are examples. [Durbar Square](https://ntb.gov.np/kathmandu-durbar-square), [Sarangkot](https://ntb.gov.np/en/sarangkot) and [Patan](https://ntb.gov.np/en/patan) are destination references. Confirm the precise meeting entrance, access, fees and photography permission before use. Follow [Nepal Tourism Board etiquette](https://trade.ntb.gov.np/travel-essentials/cultural-etiquette) and local signs. Avoid restricted interiors and private rites.
