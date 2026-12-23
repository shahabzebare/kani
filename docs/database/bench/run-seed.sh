#!/usr/bin/env bash
# Usage: PGHOST=... PGPORT=... PGUSER=... ./run-seed.sh dbname     (creates the database; needs about 45 GB while loading, 32 GB after; about 15 minutes)
set -euo pipefail
cd "$(dirname "$0")"; export PGDATABASE=$1 PGOPTIONS='-c synchronous_commit=off'
q() { psql -v ON_ERROR_STOP=1 -q "$@"; }
createdb "$1"
for f in ../schema/[01]*.sql; do q -1 -f "$f"; done
q -c "select kani_ensure_time_partitions('quiz_attempt_events', 'academic_year', '2023-09-01', '2027-09-01')"
q -f seed-1-base.sql -c analyze
seq 0 5 | xargs -P 3 -I{} psql -v ON_ERROR_STOP=1 -q -v s={} -f seed-2-attempts.sql
seq 0 5 | xargs -P 3 -I{} psql -v ON_ERROR_STOP=1 -q -v s={} -f seed-3-work.sql
for f in ../schema/additions/*.sql; do q -1 -f "$f"; done
q -c "select kani_ensure_time_partitions('activity_log', 'month', '2026-10-01', '2027-02-01'),
             kani_ensure_time_partitions('audit_log', 'academic_year', '2026-10-01', '2027-09-01'),
             kani_ensure_time_partitions('course_activity_daily', 'academic_year', '2024-01-01', '2027-09-01')"
seq 1 4 | xargs -P 4 -I{} psql -v ON_ERROR_STOP=1 -q -v part={} -f seed-4-additions.sql
unset PGOPTIONS
q -f seed-5-exam.sql
q -c 'vacuum analyze'
