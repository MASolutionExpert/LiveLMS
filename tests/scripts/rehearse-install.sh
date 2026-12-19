#!/usr/bin/env bash
# Run only from the development checkout. The installer writes to a private overlay.
set -euo pipefail
umask 077
export PATH="/usr/lib/postgresql/18/bin:$PATH"
test -f public/build/manifest.json
test "$(id -u)" != 0
unset PGSERVICE PGHOSTADDR PGDATABASE PGUSER PGOPTIONS DATABASE_URL
export d=$(mktemp -d /tmp/lms-wizard.XXXXXXXX)
cleanup() {
    if test -f "$d/data/postmaster.pid"; then
        pg_ctl -D "$d/data" -m fast stop || return 1
    fi
    rm -rf -- "$d"
}
trap cleanup EXIT
export PGHOST=$d PGPORT=55453
initdb -D "$d/data" -A trust --locale=C --encoding=UTF8 >/dev/null
pg_ctl -D "$d/data" -l "$d/pg.log" -o "-k $d -p 55453 -c listen_addresses=''" start
psql -X -v ON_ERROR_STOP=1 -d postgres -c 'CREATE ROLE wizard_app LOGIN' -c 'CREATE DATABASE wizard_test OWNER wizard_app'
psql -X -U wizard_app -d wizard_test -Atc "select current_database(),current_user,current_setting('port')" | grep -Fx 'wizard_test|wizard_app|55453'
mkdir -p "$d"/{upper/config/jwt,upper/var/{upload,cache,log},work,mount}
touch "$d/upper/.env" "$d/upper/.env.local"
unshare -Urnm bash -euo pipefail <<'INNER'
ip link set lo up
mount -t overlay overlay -o lowerdir="$PWD",upperdir="$d/upper",workdir="$d/work" "$d/mount"
cd "$d/mount"
test "$(findmnt -n -o FSTYPE -T .)" = overlay
test ! -s .env
test ! -s .env.local
for path in config/jwt var/upload var/cache var/log /run/postgresql; do
    mount -t tmpfs -o size=350m tmpfs "$path"
done
# A previous release may have left a read-only compiled container behind.
mkdir -p var/cache/prod
echo "<?php throw new RuntimeException('Stale installer container loaded');" > var/cache/prod/LiveLMS_KernelProdContainer.php
chmod 0555 var/cache/prod
export HOME=$d TMPDIR=$d
php -d memory_limit=1G -d max_execution_time=240 -d session.save_path="$d" -S 127.0.0.1:18523 -t public > "$d/web.log" 2>&1 &
server=$!
trap 'kill "$server"' EXIT
node tests/scripts/wizardSmoke.mjs
grep -q 'PostgreSQL installation finished' "$d/web.log"
export APP_ENV=test APP_DEBUG=1 APP_SECRET=wizard-test-only TEST_TOKEN=""
export DATABASE_HOST="$d" DATABASE_PORT="$PGPORT" DATABASE_SERVER_VERSION=18
export DATABASE_USER=wizard_app DATABASE_PASSWORD=dummy DATABASE_NAME=wizard
php bin/console doctrine:query:sql "SELECT concat_ws('|',current_database(),current_user,current_setting('port')) AS target" --env=test | grep -F 'wizard_test|wizard_app|55453'
vendor/bin/phpunit -c phpunit.ci.xml.dist --colors=never --no-coverage \
    tests/CoreBundle/Installer \
    tests/CoreBundle/Controller/LoginJsonRedirectTest.php \
    tests/CoreBundle/Controller/Admin/{CourseEnrollmentController,SessionEnrollmentController,UserCreationEnrollment}Test.php \
    tests/CoreBundle/Api/CourseUserActionSelfEnrollmentSecurityTest.php
INNER
