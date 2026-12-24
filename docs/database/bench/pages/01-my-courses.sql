\set u random(1001, 21000)
select c.id, c.title, c.code, m.role, m.last_accessed_at from course_members m join courses c on c.id=m.course_id where m.user_id=:u and m.status='active' and c.deleted_at is null order by c.starts_at desc;
