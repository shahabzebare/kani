-- NOT APPROVED. Needs A03, A04 and A11. Group extensions and "only for group" access.
alter table assignment_overrides
  add column course_id bigint,
  add column group_id bigint,
  add column priority smallint,
  drop constraint assignment_overrides_target,
  add constraint assignment_overrides_target check (num_nonnulls(student_id, group_id) = 1),
  add check ((group_id is null) = (priority is null) and (group_id is null) = (course_id is null)),
  add foreign key (assignment_id, course_id) references assignments (id, course_id) on delete cascade,
  add foreign key (group_id, course_id) references course_groups (id, course_id) on delete cascade,
  add unique (assignment_id, group_id),
  add unique (assignment_id, priority);
create index assignment_overrides_group on assignment_overrides (group_id) where group_id is not null;
alter table quiz_overrides
  add column course_id bigint,
  add column group_id bigint,
  drop constraint quiz_overrides_target,
  add constraint quiz_overrides_target check (num_nonnulls(user_id, group_id) = 1),
  add check ((group_id is null) = (course_id is null)),
  add foreign key (quiz_id, course_id) references quizzes (id, course_id) on delete cascade,
  add foreign key (group_id, course_id) references course_groups (id, course_id) on delete cascade,
  add unique (quiz_id, group_id);
create index quiz_overrides_group on quiz_overrides (group_id) where group_id is not null;

create table content_item_groups (
  content_item_id bigint not null,
  group_id        bigint not null,
  course_id       bigint not null,
  primary key (content_item_id, group_id),
  foreign key (content_item_id, course_id) references content_items (id, course_id) on delete cascade,
  foreign key (group_id, course_id) references course_groups (id, course_id) on delete cascade
);
create index content_item_groups_group on content_item_groups (group_id);
create table course_section_groups (
  section_id bigint not null,
  group_id   bigint not null,
  course_id  bigint not null,
  primary key (section_id, group_id),
  foreign key (section_id, course_id) references course_sections (id, course_id) on delete cascade,
  foreign key (group_id, course_id) references course_groups (id, course_id) on delete cascade
);
create index course_section_groups_group on course_section_groups (group_id);
