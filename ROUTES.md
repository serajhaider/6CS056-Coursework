# FrameWalk route inventory

Run `php artisan route:list --except-vendor -v` to see the middleware on each route. The table groups routes with the same access rules. All paths start below the current Laravel installation. Every POST, PATCH, PUT and DELETE expects a CSRF token. JSON clients send `Accept: application/json`. Validation returns 422 JSON or returns to the form with errors. Anonymous protected requests redirect to login or return 401 JSON.

| Method and path | Name | Access and validation | Response |
|---|---|---|---|
| GET / | home | Public | Styles and featured shoot |
| GET /explore | explore | Public, ExploreRequest validates query, IDs, budget, local date, page and sort | Page or JSON with cards and suggestions |
| GET /shoots/{slug} | package | Public, active package | Gallery, next opening and published reviews |
| GET /photos/{photo} | photo | Active shoot or studio, safe local path | WebP or 404 |
| GET /shoots/{slug}/slots | slots | Public, active package, date, throttled | Available times as JSON |
| GET /places | places.index | Public, search text up to 100 characters | Place list |
| GET /places/{location} | places.show | Public, bound location | Saved coordinates, meeting instructions, interactive OpenFreeMap map and associated shoot |
| GET /login | login | Guest, optional active shoot ID | Google or email choices |
| GET and POST /email/{mode} | email, authenticate | Guest, signin, code or register, email, password and confirmation as applicable | Form, verified sign-in or code screen |
| GET and POST /verify | verification.notice, verify | Guest, session challenge and six digits, throttled | Form or intended destination |
| POST /resend | resend | Guest, challenge, cooldown and throttles | New challenge or error |
| GET and POST /forgot | password.request, password.email | Guest, email and throttle | Form or reset notice |
| GET /reset/{token}, POST /reset | password.reset, password.update | Guest, reset token, email and confirmed password | Form or sign-in |
| POST /google, GET /google/callback | google, google.callback | Guest or signed-in link, state, verified identity | OAuth redirect or safe email alternative |
| GET and PATCH /account | account, profile | Verified user, own name and optional phone | Account or redirect |
| GET /sign-out, POST /logout | signout, logout | Verified user | Confirmation or invalidated session |
| GET /saved | saved | Verified customer | Own shoots and locations |
| POST /saved/{kind}/{id} | save | Verified customer, shoots or places, existing accessible record | Redirect or JSON saved flag |
| GET /shoots/{slug}/book | book | Verified customer, active shoot | Request form |
| POST /shoots/{slug}/book/review | book.review | Verified customer, BookingRequest, valid date and slot | Server-side review |
| POST /shoots/{slug}/book | book.store | Verified customer, UUID, matching draft and locked availability | Redirect, 201 JSON, 200 retry or 409 |
| POST /shoots/{slug}/book/discard | book.discard | Verified customer, own draft | Package page |
| GET /bookings | bookings | Verified customer or studio | Own history or dashboard |
| GET and PATCH /bookings/{booking} | bookings.show, bookings.decide | Owner or photographer, BookingPolicy and BookingState | Detail, changed status or 409 |
| GET /studio | studio | Verified photographer | Dashboard and moderation |
| GET /studio/geocode | geocode | Verified photographer, query of 3–120 characters, throttled | Up to five Nepal candidates. 12 requests/minute. Invalid input returns 422, throttling 429 and unavailable lookup 503. Manual entry stays available. |
| GET /studio/{section}/records | records.index | Verified photographer, section allowlist | Paginated list |
| GET .../records/create and .../records/{record}/edit | records.create, records.edit | Verified photographer, StudioPolicy | Add or edit form |
| GET .../records/{record} | records.show | Verified photographer, StudioPolicy | Details and delete confirmation |
| POST .../records, PUT or PATCH .../records/{record} | records.store, records.update | Verified photographer, StudioRequest, ownership and calendar checks | Saved detail or errors |
| DELETE .../records/{record} | records.destroy | Verified photographer, dependencies checked | List or explanation |
| POST and DELETE /walks/{walk} | walks.register, walks.withdraw | Verified customer, future time, capacity, unique attendee | Redirect to My bookings, JSON message and next URL, or 409 conflict |
| POST /bookings/{booking}/reviews | reviews.store | Verified attendee, completed booking, 1–5, comment up to 500 characters | Pending moderation |
| PUT or PATCH and DELETE /reviews/{review} | reviews.update, reviews.destroy | Review owner only, same rating and comment validation on edits | Updated or removed |
| POST /reviews/{review}/moderate | reviews.moderate | Verified photographer, boolean visibility | Dashboard |

Studio sections are categories, locations, packages, photos, slots and walks. Each section uses all seven resource actions. Times are entered in Nepal time and validated before storage. The routing prefix keeps studio forms separate from public package and place URLs.
