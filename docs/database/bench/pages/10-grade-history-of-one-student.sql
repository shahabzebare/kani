\set u random(1001, 21000)
\set c 1 + (:u - 1001) % 1500 + 1500 * (:u % 6)
select e.id, e.occurred_at, e.event_type, e.old_value, e.new_value, e.actor_id from grade_items g join grade_events e on e.grade_item_id=g.id and e.user_id=:u where g.course_id=:c order by e.occurred_at desc limit 50;
