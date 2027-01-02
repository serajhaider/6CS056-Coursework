# Deployment pending

No college connection, push, merge, deployment or submission has been made by the assistant. The following steps are for an authorised release. Do not run server commands in the development checkout.

## Private account steps

Register with your college email at [the registration portal](https://advfullstack.heraldcollege.edu.np/). Verify the first email and collect the assigned username and credentials privately from the second. Use the college network or approved VPN. Replace USERNAME throughout with the assigned Linux username. Check the SSH fingerprint with the college before accepting it. Do not infer the username or paste credentials into issues, commands or chat.

```sh
ssh USERNAME@10.80.0.251
mysql -u USERNAME -p
```

At the MySQL prompt run `SHOW DATABASES;` and `SELECT VERSION();` then `exit;`. Verify `USERNAME_coursework` exists. Check `php -v`, `php -m`, `composer -V`, `node -v` and `npm -v`. Confirm the host supports the lockfile, GD/WebP and MySQL 8 functional indexes. Resolve compatibility problems with the college before migrating.

## WSL release sequence

Review changes, run the full dedicated MySQL suite in README and check the diff. Fetch and reconcile before pushing. Stop if the checkout is dirty, the remote differs unexpectedly or a fast-forward fails. Run publication, main branch and server steps only after explicit authorisation.

```sh
git status -sb
git remote -v
git fetch origin
git log --oneline --left-right develop...origin/develop
git switch develop
git pull --ff-only origin develop
vendor/bin/pint --test
DB_CONNECTION=mysql DB_DATABASE=framewalk_testing DB_URL='' php artisan test
npm ci
npm run build
git push origin develop
git switch main
git pull --ff-only origin main
git merge develop
DB_CONNECTION=mysql DB_DATABASE=framewalk_testing DB_URL='' php artisan test
npm run build
git fetch origin
git log --oneline --left-right main...origin/main
git push origin main
git rev-parse HEAD
```

Record the tested SHA. Keep the same source for asset transfer and deployment. Return to `develop` after verification using `git switch develop`.

## College shell

```sh
cd ~/apps/coursework
pwd
ls -la
```

Only in an empty coursework directory on the server, run `git clone --branch main https://github.com/serajhaider/6CS056-Coursework.git ./`. If already a checkout, verify `git remote -v`, `git status -sb` and a clean main branch before `git pull --ff-only origin main`. For other files stop and check with support. Verify `artisan` and `composer.json` are directly in this directory. Compare `git rev-parse HEAD` with the tested revision.

```sh
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
test -f .env || cp .env.example .env
nano .env
```

Set production fields privately. Retain any existing APP_KEY. Generate one with `php artisan key:generate` only when the first installation has no key. Use the actual private database password and configure the mail, Google and Geoapify fields described in README. No private value belongs in this document.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://advfullstack-student.heraldcollege.edu.np/~USERNAME/coursework
ASSET_URL=https://advfullstack-student.heraldcollege.edu.np/~USERNAME/coursework
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=USERNAME_coursework
DB_USERNAME=USERNAME
SESSION_COOKIE=framewalk_USERNAME_coursework
SESSION_PATH=/~USERNAME/coursework
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
QUEUE_CONNECTION=sync
GOOGLE_REDIRECT_URI=https://advfullstack-student.heraldcollege.edu.np/~USERNAME/coursework/google/callback
```

Use `npm ci` and `npm run build`. If the server lacks Node, build in WSL from the identical tested commit and transfer `public/build`, including the manifest, fonts and map worker, with `scp -r public/build USERNAME@10.80.0.251:apps/coursework/public/`. Vite emits relative asset references. Remove stale dev-server configuration if present. Verify that the host serves only `public/` and denies web access to private project files. Check write access to `storage` and `bootstrap/cache` without world-writable permissions.

Back up the database and private uploads securely before applying changes. Confirm the target, then review all pending migrations.

```sh
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan migrate:status
php artisan migrate --pretend
```

Only on the verified database after authorisation, run `php artisan migrate --force`. On a new demonstration site, review the seeder before optionally running `php artisan db:seed --force`. Use `php artisan studio:owner` once. Do not run test factories, database resets or automatic reseeding on the host.

```sh
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate:status
```

## Check the mapping services

Keep `GEOAPIFY_KEY` in the private server environment. Allow outbound HTTPS from Laravel to `api.geoapify.com` and from browsers to `tiles.openfreemap.org`. Confirm the host serves the JavaScript worker and lazy chunks under the same release prefix as the manifest. Keep all map credits visible. Check `GET /studio/geocode` as a photographer, a denied customer request and a manual edit. Do not put a key in a frontend URL. Exercise location permission and the camera from the actual HTTPS origin. See [integration checks](API_INTEGRATION_REPORT.md).

## Verify and recover

Visit `https://advfullstack-student.heraldcollege.edu.np/~USERNAME/coursework/` after substituting the real username. This pattern is not evidence of deployment. Record the date, exact URL, SHA, browser, width and actual result privately. Test the home page, images, CSS, JS, OTP delivery, Google callback, reset link, session cookie, CSRF, Fetch, MapLibre worker, OpenFreeMap tiles, Geoapify search, manual coordinates, uploads and booking persistence after refresh. Repeat with a second customer and the photographer. Verify camera and location permissions over HTTPS. Check server logs privately for failures.

For stale assets compare the manifest and revision, then rebuild. For a 419 check HTTPS, cookie path and session persistence. For missing email check the verified sender and host SMTP restrictions. For a failed release stop writes, retain a backup, identify the last working SHA and check schema compatibility. Revert the faulty change in a **new** reviewed commit, retest and release via the same process. Restore data only from a verified backup with explicit approval when necessary. Avoid destructive rollback migrations and history rewrites.

## Build the three submission files in WSL

After the verified main revision is pushed and deployed, run `bash package-release.sh FULL_VERIFIED_MAIN_SHA REAL_ASSIGNED_USERNAME`. It compares local and remote main, checks that the URL serves FrameWalk, exports tracked source, checks the archive and tests a clean installation outside the repository. Inspect the files and verify the deployed SHA manually. The script cannot establish that the server is running the matching commit. It includes build instructions instead of runtime dependencies. Keep the output private. Repeat after feedback for the final submission.
