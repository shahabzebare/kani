-- One semester (:s) of submissions, grades and grade history.
set session_replication_role = replica;
create temp table m as select cm.id, cm.id-:s*100000 as m, cm.course_id, cm.user_id, c.starts_at from course_members cm join courses c on c.id=cm.course_id where cm.id between :s*100000+1 and :s*100000+100000;
insert into assignment_submissions (id, assignment_id, student_id, status, submitted_at, statement_accepted_at)
  select :s*400000+(a-1)*100000+m, (course_id-1)*30+23+a, user_id, 'submitted', starts_at+make_interval(days=>20*a), starts_at from m, generate_series(1,4) a;
insert into assignment_grades (submission_id, assignment_id, student_id, attempt, points, final_points, feedback_html, graded_by, graded_at, released_at)
  select :s*400000+(a-1)*100000+m, (course_id-1)*30+23+a, user_id, 1, (m+a)%11, (m+a)%11, 'Good work, see the notes on question two.', 1+course_id%1000, starts_at+make_interval(days=>20*a+5), starts_at+make_interval(days=>20*a+6)
  from m, generate_series(1,4) a;
insert into grade_entries (grade_item_id, user_id, activity_points, activity_status, activity_updated_at, activity_released_at, manual_points, out_of, updated_at)
  select (course_id-1)*8+g, user_id, case when g<8 then (m+g)%11 end, case when g<8 then 'final' end, starts_at+make_interval(days=>12*g), starts_at+make_interval(days=>12*g), case when g=8 then (m+g)%51 end, case when g=8 then 50 end, starts_at+make_interval(days=>12*g)
  from generate_series(1,8) g, m order by g, course_id;
insert into grade_results (course_id, user_id, category_id, audience, running_fraction, final_fraction, running_points, final_points, official_percent, is_pass, counted_items, total_items, rules_version, computed_version, breakdown)
  select course_id, user_id, (course_id-1)*3+k, a, 0.71234567, 0.71234567, 71.23456, 71.23456, 71, true, 7, 8, 1, 1,
         '[{"id":1,"status":"used","w":25,"c":17.5},{"id":2,"status":"used","w":25,"c":18.5},{"id":3,"status":"used","w":25,"c":15.5},{"id":4,"status":"used","w":25,"c":19.5}]'
  from m, generate_series(1,3) k, (values ('staff'),('student')) v(a);
insert into grade_events (occurred_at, course_id, grade_item_id, user_id, actor_id, actor_role, source, event_type, new_value)
  select starts_at+make_interval(days=>12*g, secs=>m%80000), course_id, (course_id-1)*8+g, user_id, 1+course_id%1000, 'teacher', case when g<=4 then 'assignment' when g<=7 then 'quiz' else 'gradebook' end, 'mark_set', jsonb_build_object('points',(m+g)%11)
  from generate_series(1,8) g, m;
