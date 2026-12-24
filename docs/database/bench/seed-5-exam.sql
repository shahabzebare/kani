-- Exam day at three times the target: 9,000 students, 40 questions, attempts prepared but not started.
-- The first 3,000 are timed on their own.
insert into courses (id, org_unit_id, term_id, code, title, starts_at, is_visible) values (9001, 12, 6, 'BIG', 'First-year course', '2026-10-01', true);
insert into course_role_settings values (9001);
insert into gradebooks (course_id) values (9001);
insert into grade_categories (id, course_id, name, aggregation) values (27001, 9001, '{"en":"Total"}', 'weighted');
insert into course_sections (id, course_id, position) values (90001, 9001, 0);
insert into content_items (id, course_id, section_id, position, type, title) values (270001, 9001, 90001, 0, 'quiz', 'Final exam');
insert into quizzes (id, course_id, opens_at, closes_at, time_limit_seconds, sum_marks) values (270001, 9001, now(), now()+interval '1 day', 5400, 40);
insert into grade_items (id, course_id, category_id, content_item_id, max_points) values (72001, 9001, 27001, 270001, 100);
insert into quiz_sections (id, quiz_id, position) values (270001, 270001, 0);
insert into question_banks (id, course_id, name) values (9001, 9001, 'Bank');
insert into question_categories (id, bank_id, name, name_key, depth) values (9001, 9001, 'Top', 'top', 1);
begin;
insert into questions (id, bank_id, category_id, latest_version_id, usable_version_id, type) select 675000+q, 9001, 9001, 675000+q, 675000+q, 'single_choice' from generate_series(1,40) q;
insert into question_versions (id, question_id, version, status, name, text, default_mark, content, search_text, source) select 675000+q, 675000+q, 1, 'ready', 'Q'||q, 'Text', 1, '{}', 'text', 'manual' from generate_series(1,40) q;
commit;
insert into quiz_slots (id, quiz_id, section_id, question_id, position, page, max_mark) select 675000+q, 270001, 270001, 675000+q, q, q, 1 from generate_series(1,40) q;
insert into course_members (id, course_id, user_id, role) select 700000+n, 9001, 1000+n, 'student' from generate_series(1,9000) n;
\timing on
\echo prepare 3000 attempts with 120000 question rows, foreign keys checked
begin;
insert into quiz_attempts (id, quiz_id, user_id, layout_version, number, state) select 1800000+n, 270001, 1000+n, 1, 1, 'not_started' from generate_series(1,3000) n;
insert into quiz_attempt_questions (attempt_id, slot_id, question_version_id, position, page, max_mark, presentation) select 1800000+n, 675000+q, 675000+q, q, q, 1, '{"choice_order":["c3","c1","c4","c2"]}' from generate_series(1,3000) n, generate_series(1,40) q;
commit;
\echo the other 6000
begin;
insert into quiz_attempts (id, quiz_id, user_id, layout_version, number, state) select 1800000+n, 270001, 1000+n, 1, 1, 'not_started' from generate_series(3001,9000) n;
insert into quiz_attempt_questions (attempt_id, slot_id, question_version_id, position, page, max_mark, presentation) select 1800000+n, 675000+q, 675000+q, q, q, 1, '{"choice_order":["c3","c1","c4","c2"]}' from generate_series(3001,9000) n, generate_series(1,40) q;
commit;
