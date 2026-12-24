-- results of a whole class with a mark per question
\set c random(1, 9000)
\set z (:c - 1) * 30 + 28 + :c % 3
select a.id, a.user_id, a.submitted_at, a.total_mark, x.marks from quiz_attempts a
cross join lateral (select jsonb_object_agg(q.slot_id, coalesce(q.manual_mark, q.auto_mark)) as marks from quiz_attempt_questions q where q.attempt_id=a.id) x
where a.quiz_id=:z and not a.is_preview order by a.user_id limit 100;
