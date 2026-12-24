-- The quiz answers split into partitions of 500,000 attempts, to compare with the plain table.
-- Needs 11 GB. Then run compare-tables.sh.
create table quiz_attempt_questions_parts (like quiz_attempt_questions including defaults including constraints) partition by range (attempt_id);
create unlogged table quiz_attempt_questions_parts_0 partition of quiz_attempt_questions_parts for values from (0) to (500000);
create unlogged table quiz_attempt_questions_parts_1 partition of quiz_attempt_questions_parts for values from (500000) to (1000000);
create unlogged table quiz_attempt_questions_parts_2 partition of quiz_attempt_questions_parts for values from (1000000) to (1500000);
create unlogged table quiz_attempt_questions_parts_3 partition of quiz_attempt_questions_parts for values from (1500000) to (2000000);
insert into quiz_attempt_questions_parts select * from quiz_attempt_questions;
alter table quiz_attempt_questions_parts add primary key (attempt_id, position);
create index on quiz_attempt_questions_parts (slot_id);
create index on quiz_attempt_questions_parts (question_version_id);
vacuum analyze quiz_attempt_questions_parts;
