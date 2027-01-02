# FrameWalk demonstration guide

## What has been checked

The original Laravel and MySQL setup, design pack and existing Git history were supplied by the student. The FrameWalk implementation, tests and guides were produced with Codex assistance. The checks below were run by the assistant on 31 December 2026. They do not establish that the student performed a check or that the college approved assistance. Confirm permitted use and disclose assistance as required. Practise the tasks and explain the code in your own words.

The verified MySQL suite passed 55 tests with 549 assertions. Three JavaScript tests covered coordinate order, invalid coordinates and distances. Pint and the Vite production build passed. Laravel lists 47 application routes. Vite warns about MapLibre bundle size. The supplied 23-page design document and 77-frame index guided the layouts. See the [integration report](API_INTEGRATION_REPORT.md) for test scope and remaining checks.

| Requirement | Implementation | Demonstrate | Evidence, status and next step |
|---|---|---|---|
| 1. Laravel MVC | `routes/web.php`, `app/Http`, `resources/views/components` | Follow Explore to the result cards | Local pass, route list and DiscoveryTest. Explain the controller and view separately. |
| 2. MySQL | `database/migrations`, `database/seeders`, `app/Models` | Compare a package and its location | Local pass, repeat seeding left 7 packages and 28 slots. Verify host MySQL and real meeting points. |
| 3. CRUD | StudioController, StudioRecords, Reservations | Change a price, delete a spare category, request a time | Local pass, StudioTest, BookingTest and CalendarRaceTest. Repeat on the release. |
| 4. Authentication | AuthController, EmailCodes, `app/Policies` | Sign in and try a studio URL as a customer | AuthTest and AccessTest passed with fakes. Private settings were detected. Google and mail delivery were simulated during automated testing. |
| 5. APIs | Places, PlaceController, `places.js` | Search for a Nepal landmark, verify coordinates and open the package map | OpenFreeMap rendered live. Geoapify HTTP fakes passed. A private key is needed for live search. |
| 6. Fetch | `discovery.js`, `booking.js`, AccountController | Filter, page, save and change date | Local Chromium passed including history and no matches. Repeat under real host path. |
| 7. Responsive design | `app.css` and Blade | Compare Home, Explore, sign-in, studio | Local Chromium checked 360, 390, 430, 768, 1024 and 1440 px. Check real devices, keyboard and zoom. |
| 8. Browser APIs | `camera.js`, `places.js`, `discovery.js` | Capture and confirm, find nearby places, switch layout | Simulated capture, retake, denial and location timeout passed. Server-side image handling has separate tests. Physical hardware untested. |
| 9. GitHub | Local develop commits, lockfiles and `.gitignore` | Show genuine history and issues | Read-only check found 10 labels, zero issues and zero milestones. See drafts below. |
| 10. Reliability | Form Requests, policies, Portfolio, errors and tests | Reject a bad image and another user's booking | Local checks passed. Recheck production logs, access and TLS. |
| 11. College deployment | `DEPLOYMENT.md` and Vite relative assets | Open the deployed URL | Deployment pending. Simulated path passed. Verify the final archive and host. Authorise and verify the actual release. |

Extra features are group walks and moderated reviews. `ExtensionTest` covers capacity, withdrawal, calendar release, completion, edit ownership and moderation. No public reviews are seeded.

## Five milestones and ten tutor questions

### M1 — catalogue

Open Home, select Explore and search Kathmandu. `DiscoveryController` asks Eloquent for active packages with their related photos and places. MySQL returns the rows and Blade renders the cards. Expect four Kathmandu shoots and two after choosing Famous destinations.

1. **Why use a location table?** Packages can share a meeting point. One edit updates the current catalogue. Existing bookings keep their agreed meeting text.
2. **Why use migrations?** Each file describes a reproducible change. Laravel tracks applied files, so adding a new migration preserves existing tables.

### M2 — access and studio

Register, enter an incorrect code and then the correct one from your own inbox. Log out and sign in. Show a customer being refused at `/studio`. As the owner create a spare category, add a package with that category, edit its price, refresh its public page, then delete the spare package and category. The studio request passes through role middleware, StudioRequest, StudioPolicy and StudioRecords before the database changes. The saved detail page is rendered after a redirect.

3. **Can a registration request make someone a photographer?** The controller accepts only customer fields. Role is guarded, MySQL defaults it to customer and the terminal command claims the single owner.
4. **How does a code expire?** The service checks the account's session challenge, digest, attempts, consumption time and five-minute expiry. A successful check consumes the row while locked.

### M3 — discovery and browser features

Use browser Network tools. Search Kathmandu, filter Famous destinations and choose Lowest price. Boudha Morning appears before Kathmandu Heritage Walk. The search script cancels obsolete Fetch requests. The backend validates filters and returns JSON with HTML rendered by Blade. Show the empty state with a budget of 3000. Save a shoot and reload. Open the location page, activate the pin, compare it with the written instructions, then deny location access and search manually. In Studio → Locations, search for a Nepal landmark, review the address and adjust the pin. A blank key means you can demonstrate manual entry and the automated test only. Show the studio camera preview and standard file picker.

5. **Why can a customer still book during a map outage?** Studio saves approved coordinates and instructions in MySQL. Booking reads these values independently of geocoding and tile delivery. A booking keeps its own copy when the studio later edits the place.
6. **Where are visitor coordinates stored?** The browser calculates distances in memory. Only layout preference uses localStorage. Saved items are database relationships.

### M4 — booking and extensions

Choose a future date, omit the time, correct the error and add a note. Review, edit and submit. Record the actual pending reference privately. Approve in a separate studio window, refresh the customer view, cancel and show the slot again. Repeat with a decline. The review is in the session. The final POST locks the photographer, validates the slot and quote again, inserts a booking, and returns its detail URL. Publish a group walk away from other reservations and register a customer.

7. **Why lock the photographer?** Every calendar writer meets at the same row before checking intervals. A second writer waits, then sees the committed reservation. Adjacent times are allowed when one end equals the next start.
8. **Why can several bookings refer to one slot?** A decline or cancellation remains in history. Only pending and approved bookings hold the time. A unique token prevents duplicate submissions.

### M5 — release and evidence

Show the tested revision, real issue links and the deployed site once authorised. Visit a location under the assigned prefix. Show how Laravel generates a prefixed geocode URL, how Fetch uses it and how the MapLibre worker loads from the built assets. Repeat on the actual production host.

9. **How are keys kept private?** Laravel reads private configuration on the server. Geoapify is called there and only selected fields reach the browser. Private files and uploaded originals stay outside the public web root.
10. **What proves deployment?** A reachable college URL, the matching release commit and actual browser checks. A local screenshot or simulated path alone cannot establish this.

## GitHub issue drafts

Create these only with publication approval. Use the existing coursework repository. Assign the indicated milestone, use real issue numbers in follow-up commits and record observed results. Keep historical commits unchanged.

| Milestone | Label | Title and acceptance checks |
|---|---|---|
| Foundation | testing | Verify fresh MySQL setup. Migrations run once, seed twice, verify counts, no public admin password. |
| Discovery | feature | Verify live landmark search. Correct a Nepal candidate, reload, check attribution and missing-key fallback. |
| Discovery | enhancement | Check physical devices. Verify six widths, keyboard visibility, location, camera permission, retake and fallback. |
| Booking | testing | Confirm two-account calendar behaviour. One winner, conflict for the other, release on cancellation and no cross-account edits. |
| Deployment | documentation | Record release SHA, real host configuration checks, tested URLs and rollback readiness. |
| Deployment | bug | If a host-only problem appears, log its actual steps, expected and observed behaviour and a regression test. |

## Submission

- Check Canvas for changes and the RTE notice for the single demonstration slot. Before internal submission, push the tested code and verify access on the college server. Submit the three release files through Canvas by **31 January 2027 at 11:30 PM**. Internal submission is mandatory for demonstration eligibility.
- Attend the one scheduled RTE demonstration. Bring the deployed link, two separate browser sessions, working inbox access and the tested revision. Keep credentials private. Show a real CRUD change, a Fetch response, a parsed API response, device permissions, restricted access and the Git history.
- Incorporate actual feedback, retest, publish the approved revision, redeploy and regenerate all three files. Submit through the STAR Portal in Canvas by **15 February 2027 at 11:45 PM**. The assessment warns that missing deployment, the scheduled demonstration or final submission carries a 0 NS fail consequence. Only the student submits.
