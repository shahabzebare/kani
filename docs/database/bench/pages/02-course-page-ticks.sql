\set u random(1001, 21000)
\set c 7501 + (:u - 1001) % 1500
select content_item_id, state, override_state, first_viewed_at from content_item_progress where course_id=:c and user_id=:u;
