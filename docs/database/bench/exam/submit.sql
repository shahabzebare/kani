select 1800001 + nextval('bench_submit') % 9000 as a \gset
begin;
update quiz_attempt_questions q set response=jsonb_build_object('choice','c'||(1+p%4)), answered=true, updated_at=now() from generate_series(1,40) p where q.attempt_id=:a and q.position=p;
update quiz_attempts set state='submitted', submitted_at=now(), submit_received_at=now(), submitted_by='student', receipt_code='R'||:a, final_seq=99, updated_at=now() where id=:a and state='in_progress';
insert into quiz_attempt_events (attempt_id, quiz_id, user_id, kind, ip) values (:a, 270001, :a-1799000, 'submit', '10.0.0.1');
end;
