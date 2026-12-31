#!/usr/bin/env bash
set -euo pipefail
umask 077
cd "$(git rev-parse --show-toplevel)"
release=${1:-}
account=${2:-}
if [[ ! "$release" =~ ^[0-9a-f]{40}$ || ! "$account" =~ ^[a-zA-Z0-9_][a-zA-Z0-9_.-]*$ || "${account,,}" =~ ^(username|your_username|example|real_assigned_username)$ ]]; then
    echo 'Supply the full verified main SHA and actual assigned Linux username.' >&2
    exit 1
fi
repo=https://github.com/serajhaider/6CS056-Coursework
site="https://advfullstack-student.heraldcollege.edu.np/~$account/coursework/"
test "$(git remote get-url origin)" = "$repo.git"
test "$(git rev-parse main)" = "$release"
test "$(git ls-remote --heads origin main | cut -f1)" = "$release"
work=$(mktemp -d)
curl --silent --show-error --fail --max-time 20 "$site" > "$work/home"
grep -q '<title>.*FrameWalk' "$work/home" || { echo 'FrameWalk homepage unavailable.' >&2; exit 1; }
zip="$work/FrameWalk_6CS056.zip"
git archive --format=zip -o "$zip" "$release"
unzip -tq "$zip"
unzip -Z1 "$zip" > "$work/files"
if grep -vFx '.env.example' "$work/files" | grep -E '(^|/)(\.env($|\.)|\.git/|vendor/|node_modules/|follow-this/|FrameWalk_References/|public/storage/|auth\.json|GitLog\.txt|ProjectURLs\.txt)|\.(log|zip|key|pem|sql|sqlite3?|p12|crt)$'; then
    echo 'Unexpected private or generated files. Review the source.' >&2
    exit 1
fi
if grep -E '^(storage/|bootstrap/cache/)' "$work/files" | grep -Ev '(/$|/\.gitignore$)'; then
    echo 'Review unexpected runtime files.' >&2
    exit 1
fi
for item in artisan .env.example composer.lock package-lock.json README.md public/images/heritage.webp; do
    grep -Fxq "$item" "$work/files"
done
unzip -q "$zip" -d "$work/clean"
(
    cd "$work/clean"
    composer install --no-dev --no-interaction --optimize-autoloader
    php artisan route:cache
    php artisan view:cache
    npm ci
    npm run build
    test -s public/build/manifest.json
)
out=$(mktemp -d "../FrameWalk-submission-${release:0:8}.XXXXXXXX")
git log "$release" --date=iso-strict --pretty=format:"%h | %ad | %an | %s" > "$out/GitLog.txt"
grep -Fq "$(git rev-parse --short "$release") |" "$out/GitLog.txt"
printf '%s\n%s\n' "$repo" "$site" > "$out/ProjectURLs.txt"
cp "$zip" "$out/FrameWalk_6CS056.zip"
printf 'Inspect the three files in %s and verify the deployed revision before submission.\n' "$out"
