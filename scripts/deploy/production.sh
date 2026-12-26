#!/usr/bin/env bash
# Deploy a fast-forward update to the existing bind-mounted Workset installation.
set -euo pipefail

cd /var/www/workset
target=https://workset.kneebone.com.au
revision=${1:?Pass the full commit ID fetched from origin/main}
[[ "$revision" =~ ^[a-f0-9]{40}$ && "$revision" = "$(git rev-parse origin/main)" ]]
[[ "$(git branch --show-current)" = main ]]
git merge-base --is-ancestor HEAD "$revision"
git diff --quiet HEAD -- || { echo 'The server has local changes. Review them before deploying.' >&2; exit 1; }
git diff --quiet HEAD "$revision" -- composer.json composer.lock || {
    echo 'Composer dependencies changed. Prepare the server dependencies before using this update script.' >&2
    exit 1
}
[[ ! -e public/hot && ! -e storage/framework/down ]]

if docker compose version >/dev/null 2>&1; then
    compose=(docker compose)
else
    compose=(docker-compose)
fi

app() {
    "${compose[@]}" exec -T app "$@" </dev/null
}

# Check the configured application, not just the name of its SSH host.
app php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    if (rtrim(config("app.url"), "/") !== $argv[1] || ! extension_loaded("simplexml")) {
        fwrite(STDERR, "Wrong Workset URL or SimpleXML missing.\n");
        exit(1);
    }
    echo "Verified Workset target.\n";
' "$target"
app php artisan migrate:status >/dev/null

# Build before maintenance without writing into the live frontend or exposing .env.
release=$(mktemp -d)
maintenance=0
partial_backup=
cleanup() {
    if (( maintenance )); then
        app php artisan up || echo 'Run php artisan up on the server.' >&2
    fi
    if [[ -n "$partial_backup" ]]; then
        rm -f -- "$partial_backup"
    fi
    rm -rf -- "$release"
}
trap cleanup EXIT
git archive "$revision" package.json package-lock.json resources vite.config.js postcss.config.js tailwind.config.js |
    tar -xf - -C "$release"
docker run --rm --user "$(id -u):$(id -g)" -e HOME=/tmp -w /release \
    -v "$release:/release" -v "$PWD/vendor:/release/vendor:ro" node:22-bookworm-slim \
    sh -ec 'npm ci --include=dev --no-audit --no-fund && npm run build'
grep -q 'resources/js/logger.js' "$release/public/build/manifest.json"

# Ensure the backup pipeline really succeeded before changing code or schema.
backup_dir=/var/backups/workset/pre-deployment
mkdir -p "$backup_dir"
backup="$backup_dir/workset_$(date -u +%Y%m%dT%H%M%SZ)_${revision:0:8}.sql.gz"
partial_backup=$(mktemp "$backup_dir/.workset.XXXXXXXX.partial")
(
    umask 077
    "${compose[@]}" exec -T mysql sh -ec '
        export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"
        exec mysqldump --single-transaction --quick --no-tablespaces -u root "$MYSQL_DATABASE"
    ' </dev/null | gzip > "$partial_backup"
)
gzip -t "$partial_backup"
gzip -cd "$partial_backup" | grep 'CREATE TABLE .*training_sessions' >/dev/null
mv -- "$partial_backup" "$backup"
partial_backup=

app php artisan down --retry=60
maintenance=1
git merge --ff-only "$revision"
mkdir -p public/build/assets
cp -R "$release/public/build/assets/." public/build/assets/
cp "$release/public/build/manifest.json" public/build/manifest.json
app php artisan migrate --force
app php artisan config:cache
app php artisan route:cache
app php artisan view:cache
app php artisan event:cache
"${compose[@]}" restart app horizon reverb scheduler </dev/null
app php artisan up
maintenance=0
curl -fsS --retry 4 --retry-delay 3 --max-time 15 "$target/health" | grep -q '"status":"ok"'
curl -fsS --max-time 15 "$target/log-shell" | grep 'workoutLogger' >/dev/null
echo "Verified $target at $revision"
