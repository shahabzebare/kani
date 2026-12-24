#!/usr/bin/env bash
# Each page query on its own, 3 s, 2 clients, random users and courses. Args: optional name filter.
cd "$(dirname "$0")/pages"
for f in *"${1:-}"*.sql; do
  rm -f /tmp/pg-*; pgbench -n -M prepared -f "$f" -c 2 -T 3 --log --log-prefix=/tmp/pg- >/tmp/page.txt 2>&1 || cat /tmp/page.txt
  cat /tmp/pg-* | awk '{print $3/1000}' | sort -n | awk -v n="${f%.sql}" '{a[NR]=$1} END {printf "%-34s runs=%-6d p50=%.2f ms  p95=%.2f ms  p99=%.2f ms\n", n, NR, a[int(NR*.5)+1], a[int(NR*.95)+1], a[int(NR*.99)+1]}'
done
