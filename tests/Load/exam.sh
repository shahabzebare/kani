#!/bin/bash
#
# Runs a whole exam against its own server, queue workers, databases and Redis, breaks something in the middle if you
# want, and checks afterwards that no confirmed answer is missing.
#
# Needs k6, frankenphp, redis-server, PostgreSQL with an empty database "kani_load", and built assets.
#
#   STUDENTS=3000 EVERY=5 STORM=10 FAULT=redis tests/Load/exam.sh
#
# STUDENTS  how many
# EVERY     seconds between two saves of one student: 20 is the expected load, 5 is more than three times that
# RAMP      seconds in which everybody signs in and starts
# STORM     seconds before the end in which everybody hands in
# LOST      share of students who never hand in, because their phone is gone
# MINUTES   until the quiz closes
# FAULT     redis: kill it and start it again. power: the same, and it also loses its last second. server, worker,
#           postgres: kill and start those
# FAULT_AT  seconds before the end when that happens
# FSYNC     appendfsync of Redis: always or everysec
set -euo pipefail
cd "$(dirname "$0")/../.."

export STUDENTS=${STUDENTS:-3000} EVERY=${EVERY:-20} RAMP=${RAMP:-60} STORM=${STORM:-60} LOST=${LOST:-0.05}
minutes=${MINUTES:-3} fault=${FAULT:-none} fault_at=${FAULT_AT:-60} fsync=${FSYNC:-always} port=${PORT:-8100}
out=$(mktemp -d "${TMPDIR:-/tmp}/exam-XXXX")

export APP_ENV=production APP_DEBUG=false APP_URL="http://127.0.0.1:$port" LOG_CHANNEL=single LOG_LEVEL=error
export DB_DATABASE=${DB_DATABASE:-kani_load} REDIS_PORT=6399 REDIS_EXAM_PORT=6399 REDIS_CACHE_PORT=6398 REDIS_PREFIX=kani_load:
export APP_CONFIG_CACHE="$out/config.php" APP_ROUTES_CACHE="$out/routes.php" APP_EVENTS_CACHE="$out/events.php"
export BASE_URL="http://127.0.0.1:$port" EXAM_FILE="$out/exam.json"

redis() {
    redis-server --port 6399 --dir "$out" --appendonly yes --appendfsync "$fsync" --save '' --maxmemory-policy noeviction > "$out/redis.log" 2>&1 &
    echo $! > "$out/redis.pid"
}
server() {
    setsid php artisan octane:frankenphp --port="$port" --admin-port=2119 --workers="${WORKERS:-16}" --max-requests=1000 > "$out/server.log" 2>&1 &
    echo $! > "$out/server.pid"
}
worker() {
    setsid php artisan horizon > "$out/horizon.log" 2>&1 &
    echo $! > "$out/worker.pid"
}
stop() {
    # From files, because what "FAULT" starts again belongs to another shell.
    for name in server worker schedule; do
        kill -9 -- "-$(cat "$out/$name.pid" 2> /dev/null || echo none)" 2> /dev/null || true
    done
    redis-cli -p 6399 shutdown nosave 2> /dev/null || true
    redis-cli -p 6398 shutdown nosave 2> /dev/null || true
}
trap stop EXIT

if curl -s "$BASE_URL/up" > /dev/null; then
    echo "Something already listens on port $port." >&2
    exit 1
fi

redis
redis-server --port 6398 --dir "$out" --save '' --maxmemory 256mb --maxmemory-policy allkeys-lru > /dev/null 2>&1 &
sleep 1

# In production this command is off.
APP_ENV=local php artisan migrate:fresh --quiet
php artisan optimize --quiet
php tests/Load/exam-prepare.php "$STUDENTS" "$minutes" > "$EXAM_FILE"
closes=$(php -r 'echo (int) floor(time() / 60 + '"$minutes"') * 60;')
server
worker
setsid php artisan schedule:work > "$out/schedule.log" 2>&1 &
echo $! > "$out/schedule.pid"
timeout 30 sh -c "until curl -sf $BASE_URL/up > /dev/null; do sleep 0.3; done"

if [ "$fault" != none ]; then
    (
        sleep $((closes - fault_at - $(date +%s)))
        echo "== breaks: $fault at $(date +%T)"
        case $fault in
            redis) kill -9 "$(cat "$out/redis.pid")"; sleep 3; redis ;;
            power)
                # What was on the disk a second ago.
                cp -r "$out/appendonlydir" "$out/before"; sleep 1; kill -9 "$(cat "$out/redis.pid")"
                rm -r "$out/appendonlydir"; mv "$out/before" "$out/appendonlydir"; sleep 3; redis ;;
            server) kill -9 -- "-$(cat "$out/server.pid")"; sleep 1; server ;;
            worker) kill -9 -- "-$(cat "$out/worker.pid")"; sleep 5; worker ;;
            postgres) eval "${RESTART_POSTGRES:?a command that restarts PostgreSQL at once}" ;;
        esac
        echo "== back at $(date +%T)"
        wait
    ) &
fi

top -b -d 5 > "$out/top.log" 2>&1 &
top=$!
k6 run --quiet --no-usage-report --log-format json --console-output "$out/answers.log" --log-output "file=$out/k6.log" tests/Load/exam.js || true
kill $top

# The students whose phone is gone, and the last marks.
sleep $((closes > $(date +%s) ? closes - $(date +%s) : 0))
sleep "${SETTLE:-45}"
echo "Files of this run: $out"
php tests/Load/exam-check.php "$out/answers.log"
