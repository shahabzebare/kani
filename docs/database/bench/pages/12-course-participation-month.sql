-- report: a course's activity by item over one month, from the raw log
\set c random(7501, 9000)
select subject_id, count(*) as views, count(distinct actor_id) as students from activity_log where course_id=:c and occurred_at >= '2026-10-01' and occurred_at < '2026-11-01' and event='content.viewed' group by subject_id;
