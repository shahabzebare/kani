-- 3,000 marks released at once: a hash chain per course written row by row, against one seal per day.
\timing on
begin;
create temp table heads (course_id bigint primary key, hash bytea); insert into heads values (9001, '');
create table chained (like grade_events including defaults including identity); alter table chained add prev_hash bytea, add row_hash bytea;
create index on chained (course_id, occurred_at); create index on chained (grade_item_id, user_id, occurred_at); create index on chained (actor_id, occurred_at);
create function pg_temp.chain() returns trigger language plpgsql as $$ begin
  select hash into new.prev_hash from heads where course_id=new.course_id for update;
  new.row_hash := sha256(new.prev_hash || convert_to(new::text,'UTF8'));
  update heads set hash=new.row_hash where course_id=new.course_id; return new; end $$;
create trigger c before insert on chained for each row execute function pg_temp.chain();
\echo chained row by row
insert into chained (course_id, grade_item_id, user_id, actor_role, source, event_type, new_value) select 9001, 72001, n, 'teacher', 'quiz', 'mark_set', '{"points":5}' from generate_series(1,3000) n;
\echo no chain
insert into grade_events (course_id, grade_item_id, user_id, actor_role, source, event_type, new_value) select 9001, 72001, n, 'teacher', 'quiz', 'mark_set', '{"points":5}' from generate_series(1,3000) n;
\echo seal of the busiest day
select occurred_at::date as busy from grade_events group by 1 order by count(*) desc limit 1 \gset
select :'busy' as day, event_count, encode(hash,'hex') from kani_grade_events_hash(:'busy', null);
rollback;
