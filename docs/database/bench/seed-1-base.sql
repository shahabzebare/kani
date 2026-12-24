-- A 20,000-student university with 3 academic years (6 semesters) of history.
-- Ids are computed, not random, so later files can derive related rows.
--   staff 1..1000, students 1001..21000, courses (s*1500)+1..1500, 30 items per course
--   (1-23 content, 24-27 assignments, 28-30 quizzes), 75 questions per course.
set session_replication_role = replica;   -- skip per-row FK checks while bulk loading; check.sql looks for orphans
insert into org_units (id, parent_id, type, code, name, path)
  select 1, null, 'university', 'U', '{"en":"University"}', 'u'
  union all select 1+c, 1, 'college', 'C'||c, jsonb_build_object('en','College '||c), ('u.c'||c)::ltree from generate_series(1,10) c
  union all select 11+d, 2+(d-1)%10, 'department', 'D'||d, jsonb_build_object('en','Department '||d), ('u.c'||(1+(d-1)%10)||'.d'||d)::ltree from generate_series(1,60) d;
insert into users (id, username, given_name, father_name, grandfather_name, name_search, student_number, staff_number, home_org_unit_id)
  select n, case when n<=1000 then 'staff'||n else 's'||n end, 'Given'||n%700, 'Father'||n%900, 'Grand'||n%800,
         'given'||n%700||' father'||n%900||' grand'||n%800, case when n>1000 then 'S'||n end, case when n<=1000 then 'T'||n end, 12+n%60
  from generate_series(1,21000) n;
insert into academic_terms (id, name, starts_on, ends_on)
  select s+1, jsonb_build_object('en','Semester '||s+1), d, d+120
  from generate_series(0,5) s, lateral (select (date '2024-02-01' + make_interval(months => s*6))::date d) x;
insert into courses (id, org_unit_id, term_id, code, title, starts_at, is_visible)
  select s*1500+c, 12+c%60, s+1, 'C'||s||'-'||c, 'Course title '||c, t.starts_on, true
  from generate_series(0,5) s join academic_terms t on t.id=s+1, generate_series(1,1500) c;
insert into course_role_settings (course_id) select id from courses;
insert into course_sections (id, course_id, position, title) select (c.id-1)*10+j, c.id, j-1, 'Week '||j from courses c, generate_series(1,10) j;
insert into content_items (id, course_id, section_id, position, type, title, created_at, updated_at, content_updated_at)
  select (c.id-1)*30+i, c.id, (c.id-1)*10+1+(i-1)/3, (i-1)%3,
         case when i<=15 then 'page' when i<=23 then 'file' when i<=27 then 'assignment' else 'quiz' end, 'Item '||i, c.starts_at, c.starts_at, c.starts_at
  from courses c, generate_series(1,30) i;
insert into content_pages (id, body) select id, repeat('Lorem ipsum dolor sit amet. ',60) from content_items where type='page';
insert into assignments (id, course_id, opens_at, due_at, cutoff_at)
  select i.id, i.course_id, c.starts_at, c.starts_at+make_interval(days=>20*((i.id-1)%30-22)::int), c.starts_at+make_interval(days=>20*((i.id-1)%30-22)::int+3)
  from content_items i join courses c on c.id=i.course_id where i.type='assignment';
insert into quizzes (id, course_id, opens_at, closes_at, time_limit_seconds, sum_marks)
  select i.id, i.course_id, o, o+interval '2 hours', 3600, 25
  from content_items i join courses c on c.id=i.course_id, lateral (select c.starts_at+make_interval(days=>35*((i.id-1)%30-26)::int, hours=>9) o) x where i.type='quiz';
insert into quiz_sections (id, quiz_id, position) select id, id, 0 from quizzes;
insert into question_banks (id, course_id, name) select id, id, 'Bank' from courses;
insert into question_categories (id, bank_id, name, name_key, depth) select id, id, 'Top', 'top', 1 from courses;
insert into questions (id, bank_id, category_id, latest_version_id, usable_version_id, type)
  select (c.id-1)*75+q, c.id, c.id, (c.id-1)*75+q, (c.id-1)*75+q, case when q%25=0 then 'essay' else 'single_choice' end from courses c, generate_series(1,75) q;
insert into question_versions (id, question_id, version, status, name, text, default_mark, content, search_text, source)
  select id, id, 1, 'ready', 'Question '||id, 'What is the value of item '||id||' in the table below, given the usual assumptions?', 1,
         '{"choices":[{"key":"c1","text":"First answer","fraction":1},{"key":"c2","text":"Second answer","fraction":0},{"key":"c3","text":"Third answer","fraction":0},{"key":"c4","text":"Fourth answer","fraction":0}]}',
         'question '||id||' value of item '||id, 'manual' from questions;
insert into quiz_slots (id, quiz_id, section_id, question_id, position, page, max_mark)
  select (c.id-1)*75+q, (c.id-1)*30+28+(q-1)/25, (c.id-1)*30+28+(q-1)/25, (c.id-1)*75+q, 1+(q-1)%25, 1+(q-1)%25, 1 from courses c, generate_series(1,75) q;
-- Five courses per student per semester; member number m = 1..100000 inside a semester.
insert into course_members (id, course_id, user_id, role)
  select s*100000+m, s*1500+1+((m-1)/5+((m-1)%5)*300)%1500, 1001+(m-1)/5, 'student' from generate_series(0,5) s, generate_series(1,100000) m;
insert into course_members (id, course_id, user_id, role) select 600000+id, id, 1+id%1000, 'teacher' from courses;
insert into letter_schemes (id, name, is_default) values (1,'{"en":"Default"}',true);
insert into letter_bands (letter_scheme_id, min_percent, code, label, is_pass) select 1, p, l, '{}', p>=50 from (values (0,'F'),(50,'ACC'),(60,'M'),(70,'G'),(80,'VG'),(90,'EXC')) v(p,l);
insert into gradebooks (course_id) select id from courses;
insert into grade_categories (id, course_id, parent_id, name, aggregation, weight)
  select (c.id-1)*3+k, c.id, case when k>1 then (c.id-1)*3+1 end, '{"en":"Category"}', case when k=1 then 'weighted' else 'points' end, case when k>1 then 50 end from courses c, generate_series(1,3) k;
-- grade items: 1-4 assignments, 5-7 quizzes, 8 manual
insert into grade_items (id, course_id, category_id, content_item_id, name, max_points, pass_points, release_state, position)
  select (c.id-1)*8+g, c.id, (c.id-1)*3+case when g<=4 then 2 else 3 end, case when g<=7 then (c.id-1)*30+23+g end, case when g=8 then '{"en":"Final exam"}'::jsonb end,
         case when g<=4 then 10 when g<=7 then 25 else 50 end, 5, 'released', g from courses c, generate_series(1,8) g;
