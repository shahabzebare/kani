\set a random(1, 1800000)
select q.position, q.response, q.auto_mark, q.manual_mark, q.max_mark, v.name, v.text, v.content from quiz_attempt_questions q join question_versions v on v.id=q.question_version_id where q.attempt_id=:a order by q.position;
