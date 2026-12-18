#!/usr/bin/env bash
# Run from the repository root as an unprivileged user. No existing DB or uploads are backed up.
set -euo pipefail
umask 077
export PATH="/usr/lib/postgresql/18/bin:$PATH"
test -f bin/console
test "$(id -u)" != 0
unset PGSERVICE PGHOSTADDR PGDATABASE PGUSER PGOPTIONS DATABASE_URL
work=$(mktemp -d /tmp/livelms-dr.XXXXXXXX)
cleanup() {
    if test -f "$work/data/postmaster.pid"; then
        pg_ctl -D "$work/data" -m fast stop || return 1
    fi
    rm -rf -- "$work"
}
trap cleanup EXIT
export PGHOST="$work" PGPORT=55452
export APP_ENV=test APP_DEBUG=1 APP_SECRET=isolated-rehearsal TEST_TOKEN=''
export DATABASE_HOST="$work" DATABASE_PORT="$PGPORT" DATABASE_SERVER_VERSION=18
export DATABASE_USER=dr_app DATABASE_PASSWORD=isolated DATABASE_NAME=dr_source
initdb -D "$work/data" --locale=C --encoding=UTF8 -A trust >/dev/null
pg_ctl -D "$work/data" -l "$work/server.log" -o "-k $work -p $PGPORT -c listen_addresses=''" start
psql -X -v ON_ERROR_STOP=1 -d postgres -c 'CREATE ROLE dr_app LOGIN' \
    -c 'CREATE DATABASE dr_source_test OWNER dr_app' -c 'CREATE DATABASE dr_restored_test OWNER dr_app'
psql -X -v ON_ERROR_STOP=1 -d dr_source_test -c 'CREATE EXTENSION citext'
verify_connection() {
    local expected="${DATABASE_NAME}_test|dr_app|$PGPORT|socket"
    php bin/console doctrine:query:sql "SELECT concat_ws('|',current_database(),current_user,current_setting('port'),coalesce(inet_server_addr()::text,'socket')) AS target" --env=test | grep -F "$expected"
}
verify_connection
php bin/console doctrine:schema:create --env=test -n
php bin/console doctrine:migrations:migrate --env=test -n >"$work/migrate.log" 2>&1 || { tail "$work/migrate.log"; exit 1; }
php bin/console doctrine:fixtures:load --env=test --no-debug -n >"$work/fixtures.log" 2>&1 || { tail "$work/fixtures.log"; exit 1; }
mkdir "$work/source" "$work/recovered"
printf '%s\n' 'تمرین بازیابی دورهٔ فارسی' > "$work/source/course.txt"
tar -C "$work/source" -cf "$work/files.tar" course.txt
snapshot() {
    psql -X -qAt -U dr_app -v ON_ERROR_STOP=1 -d "$1" <<'SQL'
SELECT format('SELECT %L, count(*), md5(coalesce(string_agg(h, '''' ORDER BY h), '''')) FROM (SELECT md5(row_to_json(t)::text) h FROM %I.%I t) r', tablename, schemaname, tablename)
FROM pg_tables WHERE schemaname='public' ORDER BY tablename
\gexec
SELECT sequencename, last_value FROM pg_sequences WHERE schemaname='public' ORDER BY sequencename;
SQL
}
snapshot dr_source_test > "$work/before"
grep -E '^(user|course)\|[1-9]' "$work/before"
pg_dump -U dr_app -Fc -f "$work/database.dump" dr_source_test
(cd "$work"; sha256sum database.dump files.tar > SHA256SUMS; sha256sum -c SHA256SUMS)
SECONDS=0
pg_restore --exit-on-error --single-transaction -U dr_app -d dr_restored_test "$work/database.dump"
tar -C "$work/recovered" -xf "$work/files.tar"
cmp "$work/source/course.txt" "$work/recovered/course.txt"
echo "Restore seconds $SECONDS"
export DATABASE_NAME=dr_restored
verify_connection
snapshot dr_restored_test > "$work/after"
diff -u "$work/before" "$work/after" | head -30
awk -F'|' 'NF==3 {tables++; rows+=$2} NF==2 {seq++} END {print tables,"tables", rows,"rows", seq,"sequences"}' "$work/after"
php bin/console doctrine:schema:validate --env=test -n
echo "Restore rehearsal passed"
