\set q random(1, 675000)
select count(*), count(*) filter (where auto_mark=max_mark) from quiz_attempt_questions where slot_id=:q;
