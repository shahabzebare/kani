\set c random(1, 9000)
\set a (:c - 1) * 30 + 24 + :c % 4
select s.id, s.student_id, u.given_name, u.father_name, s.status, s.submitted_at, coalesce(o.due_at, a.due_at) as due, g.points, g.released_at,
       (select count(*) from assignment_submission_files f where f.submission_id=s.id and f.detached_at is null) as files
from course_members m join users u on u.id=m.user_id join assignments a on a.id=:a
left join assignment_submissions s on s.assignment_id=a.id and s.student_id=m.user_id and s.is_latest
left join assignment_grades g on g.submission_id=s.id and g.student_id=m.user_id
left join assignment_overrides o on o.assignment_id=a.id and o.student_id=m.user_id
where m.course_id=:c and m.role='student' and m.status='active' order by u.given_name, u.id limit 50;
