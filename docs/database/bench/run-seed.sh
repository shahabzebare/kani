#!/usr/bin/env bash
# Usage: PGHOST=... PGPORT=... PGUSER=... ./run-seed.sh dbname     (creates the database; needs about 30 GB)
set -euo pipefail
cd "$(dirname "$0")"; export PGDATABASE=$1 PGOPTIONS='-c synchronous_commit=off'
q() { psql -v ON_ERROR_STOP=1 -q "$@"; }
createdb "$1"
for f in ../schema/[01]*.sql; do q -1 -f "$f"; done
q -c "select kani_ensure_id_partitions('quiz_attempt_questions', 500000, 1999999)" \
  -c "select kani_ensure_time_partitions(t, 'academic_year', '2023-09-01', '2027-09-01') from unnest(array['grade_events','quiz_attempt_events','sis_sync_changes']) t"
q -f seed-1-base.sql -c analyze
seq 0 5 | xargs -P 3 -I{} psql -v ON_ERROR_STOP=1 -q -v s={} -f seed-2-attempts.sql
seq 0 5 | xargs -P 3 -I{} psql -v ON_ERROR_STOP=1 -q -v s={} -f seed-3-work.sql
