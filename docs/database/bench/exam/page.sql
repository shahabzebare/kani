\set a random(1800001, 1809000)
select id, state, deadline_at, current_page, flushed_seq from quiz_attempts where id=:a;
select position, page, slot_id, question_version_id, max_mark, presentation, response, flagged from quiz_attempt_questions where attempt_id=:a order by position;
