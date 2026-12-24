-- everyday pages by everyone else while the exam runs
\set u random(1001, 21000)
\set k random(0, 4)
\set c 7501 + (:u - 1001 + :k * 300) % 1500
select c.id, c.title, m.last_accessed_at from course_members m join courses c on c.id=m.course_id where m.user_id=:u and m.status='active' and c.term_id=6;
select content_item_id, state, last_viewed_at from content_item_progress where course_id=:c and user_id=:u;
select id, type_key, params, created_at, read_at from notifications where user_id=:u order by id desc limit 21;
select r.course_id, r.official_percent from grade_results r where r.user_id=:u and r.audience='student';
