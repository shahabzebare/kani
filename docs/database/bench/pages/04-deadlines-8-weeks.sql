-- every deadline of one student in the next 60 days, with personal extensions and quiz overrides
\set u random(1001, 21000)
with mine as (select course_id from course_members where user_id=:u and status='active' and role='student')
select i.id, i.course_id, i.type, i.title, coalesce(o.due_at, a.due_at) as at
from mine join assignments a on a.course_id=mine.course_id join content_items i on i.id=a.id and i.is_visible and i.deleted_at is null
left join assignment_overrides o on o.assignment_id=a.id and o.student_id=:u
where coalesce(o.due_at, a.due_at) between timestamptz '2026-10-01' and timestamptz '2026-12-01'
  and not exists (select 1 from assignment_submissions s where s.assignment_id=a.id and s.student_id=:u and s.is_latest and s.status='submitted')
union all
select i.id, i.course_id, i.type, i.title, case when o.no_close then null else coalesce(o.closes_at, q.closes_at) end
from mine join quizzes q on q.course_id=mine.course_id join content_items i on i.id=q.id and i.is_visible and i.deleted_at is null
left join quiz_overrides o on o.quiz_id=q.id and o.user_id=:u
where coalesce(o.closes_at, q.closes_at) between timestamptz '2026-10-01' and timestamptz '2026-12-01'
order by at limit 50;
