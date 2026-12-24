\set u random(1, 1000000)
with n as (select 1800001 + nextval('bench_start') % 9000 as id)
, a as (update quiz_attempts q set state='in_progress', started_at=now(), deadline_at=now()+interval '90 minutes', session_token_hash='\x00', updated_at=now()
  from n where q.id=n.id and q.state='not_started' returning q.id, q.quiz_id, q.user_id)
insert into quiz_attempt_events (attempt_id, quiz_id, user_id, kind, ip) select id, quiz_id, user_id, 'start', '10.0.0.1' from a;
