#!/usr/bin/env bash
# Exam-day load at three times the target rates, 40 s per phase. Run once after the seeds.
set -euo pipefail
cd "$(dirname "$0")/exam"
psql -q -c "create sequence if not exists bench_start minvalue 0" -c "create sequence if not exists bench_submit minvalue 0" -c "create sequence if not exists bench_grade minvalue 0" -c "vacuum analyze quiz_attempts, quiz_attempt_questions"
run() { # name rate clients seconds [transactions]
  pgbench -n -M prepared -f "$1.sql" -R "$2" -c "$3" -j 1 -T "$4" --log --log-prefix="/tmp/bench-$1-$5" > "/tmp/bench-$1-$5.txt" 2>&1; }
rm -f /tmp/bench-*
echo "phase A: 225 starts/s, 225 attempt pages/s, flush, 400 page views/s"
run start 225 8 40 A & run page 225 4 40 A & run flush 1 1 40 A & run browse 400 6 40 A & wait
echo "phase B: 150 submits/s, 150 gradings/s, flush, 400 page views/s"
run submit 150 8 40 B & (sleep 2; run grade 150 8 36 B) & run flush 1 1 40 B & run browse 400 6 40 B & wait
for p in A-start A-page A-flush A-browse B-submit B-grade B-flush B-browse; do
  # column 3 is the time from the scheduled start in microseconds, so queueing is included
  cat /tmp/bench-${p#*-}-${p%%-*}.[0-9]* | awk -v n="$p" '{print $3/1000}' | sort -n | awk -v n="$p" '{a[NR]=$1} END {printf "%-10s n=%-6d p50=%.1f ms  p95=%.1f ms  p99=%.1f ms  max=%.1f ms\n", n, NR, a[int(NR*.5)+1], a[int(NR*.95)+1], a[int(NR*.99)+1], a[NR]}'
done
