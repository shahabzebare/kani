-- the grading job after a submit; the gradebook counter is bumped last so its row lock is short
select 1800001 + nextval('bench_grade') % 9000 as a \gset
begin;
update quiz_attempt_questions q set auto_mark=p%2, grading_revision=1 from generate_series(1,40) p where q.attempt_id=:a and q.position=p;
update quiz_attempts set state='graded', is_counted=true, total_mark=20, graded_at=now() where id=:a and state='submitted';
insert into grade_entries (grade_item_id, user_id, activity_points, activity_status, activity_updated_at) values (72001, :a-1799000, 50, 'final', now())
  on conflict (grade_item_id, user_id) do update set activity_points=excluded.activity_points, activity_status='final', activity_updated_at=now(), version=grade_entries.version+1;
insert into grade_events (course_id, grade_item_id, user_id, actor_role, source, event_type, new_value) values (9001, 72001, :a-1799000, 'system', 'quiz', 'mark_set', '{"points":50}');
update gradebooks set input_version=input_version+1 where course_id=9001;
end;
