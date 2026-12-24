-- Tables of the not-yet-approved additions: item progress, a month of activity log, notifications.
-- Run with -v part=1..4 so the parts load in parallel.
set session_replication_role = replica;
\if :{?part}
\else
\quit
\endif
select :part = 1 as p1, :part = 2 as p2, :part = 3 as p3, :part = 4 as p4 \gset
\if :p1
insert into content_item_progress (course_id, user_id, content_item_id, first_viewed_at, last_viewed_at, completed_at, view_count, state)
  select cm.course_id, cm.user_id, (cm.course_id-1)*30+i, c.starts_at+make_interval(days=>i*3), c.starts_at+make_interval(days=>i*3+2), c.starts_at+make_interval(days=>i*3), 1+i%4, 'complete'
  from course_members cm join courses c on c.id=cm.course_id, generate_series(1,30) i where cm.role='student' order by 1, 2, 3;
\endif
\if :p2
insert into activity_log (occurred_at, actor_id, course_id, org_unit_id, subject_id, user_agent_id, request_id, origin, event, subject_type, ip)
  select timestamptz '2026-10-01 05:00Z'+make_interval(days=>d, secs=>n*0.06), 1001+(n*7919::bigint)%20000, 7500+1+(n*31::bigint)%1500, 12+n%60, 225000+(n*17::bigint)%45000, n%500,
         gen_random_uuid(), 'web', case when n%10<8 then 'content.viewed' else 'quiz.viewed' end, 'content', '10.1.2.3'
  from generate_series(0,21) d, generate_series(1,800000) n order by d, n;
\endif
\if :p3
insert into notification_types (key, category, priority) select 'demo.type'||chr(96+n), 'courses', 'normal' from generate_series(1,20) n;
insert into notifications (user_id, course_id, subject_id, created_at, read_at, priority, type_key, subject_type, link_route, dedupe_key, link_params, params)
  select 1001+(n*7919::bigint)%20000, 7501+n%1500, n%100000, timestamptz '2025-12-01'+make_interval(secs=>n*3.9), case when n%10>0 then timestamptz '2026-12-01' end, 'normal',
         'demo.type'||chr(97+n%20), 'assignment', 'assignments.show', 'k'||n, '{"assignment":12345}', '{"title":"Assignment 3","course":"Course title 12"}'
  from generate_series(1,8000000) n order by n;
\endif
\if :p4
insert into course_groups (id, course_id, name) select (c.id-1)*2+g, c.id, 'Group '||g from courses c, generate_series(1,2) g;
insert into course_group_members (group_id, course_member_id, course_id) select (course_id-1)*2+1+id%2, id, course_id from course_members where role='student';
insert into course_activity_daily (course_id, user_id, day, views, actions, last_seen_at)
  select cm.course_id, cm.user_id, d::date, 5, 1, d from course_members cm join courses c on c.id=cm.course_id, generate_series(0,99,2) k, lateral (select c.starts_at+make_interval(days=>k) d) x where cm.role='student' and cm.course_id>4500;
insert into assignment_overrides (assignment_id, student_id, kind, due_at, reason)
  select a.id, cm.user_id, 'extension', a.due_at+interval '2 days', 'Medical note' from assignments a join course_members cm on cm.course_id=a.course_id and cm.role='student' where cm.id%25=0;
insert into quiz_overrides (quiz_id, user_id, time_limit_seconds) select q.id, cm.user_id, 5400 from quizzes q join course_members cm on cm.course_id=q.course_id and cm.role='student' where cm.id%50=0;
\endif
