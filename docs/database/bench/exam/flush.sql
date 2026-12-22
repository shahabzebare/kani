-- what one flush job does: 500 attempts, 2 changed answers each, two statements
\set base random(0, 17)
\set p random(1, 39)
begin;
update quiz_attempt_questions q set response=jsonb_build_object('choice','c'||(1+v.a%4)), answered=true, updated_at=now()
  from (select 1800001+:base*500+n as a, (:p+d)::smallint as p from generate_series(0,499) n, generate_series(0,1) d) v where q.attempt_id=v.a and q.position=v.p;
update quiz_attempts q set flushed_seq=flushed_seq+1, last_saved_at=now(), current_page=:p from (select 1800001+:base*500+n as a from generate_series(0,499) n) v where q.id=v.a and q.state='in_progress';
end;
