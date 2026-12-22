-- One semester (:s) of quiz attempts: 300,000 attempts, 7.5 million question rows.
set session_replication_role = replica;
insert into quiz_attempts (id, quiz_id, user_id, started_at, deadline_at, submitted_at, submit_received_at, graded_at, layout_version, number, is_counted, state, submitted_by, total_mark, receipt_code)
  select :s*300000+(z-1)*100000+cm.id-:s*100000, q.id, cm.user_id, q.opens_at+interval '5 min', q.opens_at+interval '65 min', q.opens_at+interval '50 min', q.opens_at+interval '50 min',
         q.opens_at+interval '1 day', 1, 1, true, 'graded', 'student', cm.id%26, 'Q-'||(:s*300000+(z-1)*100000+cm.id-:s*100000)
  from generate_series(1,3) z join course_members cm on cm.id between :s*100000+1 and :s*100000+100000 join quizzes q on q.id=(cm.course_id-1)*30+27+z
  order by 1;
insert into quiz_attempt_questions (attempt_id, slot_id, question_version_id, updated_at, position, page, answered, max_mark, auto_mark, manual_mark, presentation, response)
  select a.id, (a.quiz_id/30)*75+((a.quiz_id-1)%30-27)*25+p, (a.quiz_id/30)*75+((a.quiz_id-1)%30-27)*25+p, a.submitted_at, p, p, true, 1,
         case when p<25 then (a.id+p)%2 end, case when p=25 then 0.5 end, '{"choice_order":["c3","c1","c4","c2"]}',
         case when p=25 then jsonb_build_object('text', repeat(md5(a.id::text),18)) else jsonb_build_object('choice','c'||1+(a.id+p)%4) end
  from quiz_attempts a, generate_series(1,25) p where a.id between :s*300000+1 and :s*300000+300000 order by a.id, p;
