#!/usr/bin/env bash
# The plain table against the partitioned copy, from a restarted server in a Docker container named pg18. "cold": random keys over all history.
# "warm": the same 2,000 keys again and again. Each table goes first once.
T=$(mktemp -d); cd "$T"
echo '\set a random(1, 1800000)
select position, response, auto_mark from T where attempt_id=:a order by position;' > attempt-cold
echo '\set a 1500000 + random(1, 2000)
select position, response, auto_mark from T where attempt_id=:a order by position;' > attempt-warm
echo '\set q random(1, 675000)
select count(*), count(*) filter (where auto_mark=max_mark) from T where slot_id=:q;' > slot-cold
echo '\set q 600000 + random(1, 2000)
select count(*), count(*) filter (where auto_mark=max_mark) from T where slot_id=:q;' > slot-warm
for order in "quiz_attempt_questions quiz_attempt_questions_parts" "quiz_attempt_questions_parts quiz_attempt_questions"; do
  docker restart pg18 >/dev/null; until psql -qc 'select 1' >/dev/null 2>&1; do sleep 1; done
  sync; echo 3 > /proc/sys/vm/drop_caches
  for q in attempt-cold slot-cold attempt-warm slot-warm; do for t in $order; do
    sed "s/ T where/ $t where/" $q > q.sql
    [[ $q == *warm ]] && pgbench -n -M prepared -c 2 -T 3 -f q.sql >/dev/null 2>&1
    echo "$q $t $(pgbench -n -M prepared -c 2 -T 4 -f q.sql 2>/dev/null | grep 'latency average')"
  done; done
done | sort
