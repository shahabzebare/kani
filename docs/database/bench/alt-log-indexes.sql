-- One day of activity log (800,000 rows): the two indexes chosen here against the six in spec 060.
\timing on
begin;
create temp table src as select * from activity_log_p202610 where occurred_at < '2026-10-02 05:00Z' limit 800000;
create table log2 (like activity_log including defaults); create index on log2 (course_id, occurred_at); create index on log2 (actor_id, occurred_at);
create table log6 (like activity_log including defaults); alter table log6 add primary key (id, occurred_at);
create index on log6 (course_id, occurred_at desc); create index on log6 (actor_id, occurred_at desc); create index on log6 (related_user_id, occurred_at desc);
create index on log6 (subject_type, subject_id, occurred_at desc); create index on log6 (org_unit_id, occurred_at desc); create index on log6 using brin (occurred_at);
\echo two indexes
insert into log2 select * from src;
\echo six indexes and a primary key
insert into log6 select * from src;
select pg_size_pretty(pg_total_relation_size('log2')) as two, pg_size_pretty(pg_total_relation_size('log6')) as six;
rollback;
