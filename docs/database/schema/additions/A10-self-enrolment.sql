-- NOT APPROVED. Kani-mapping item 10, spec 003. Module: Courses.
create table course_enrolment_options (
  course_id       bigint not null references courses(id) on delete cascade,
  type            text not null default 'self' check (type in ('self')),
  enabled         boolean not null default false,
  key             text,                          -- encrypted cast
  key_hash        bytea,
  use_group_keys  boolean not null default false,
  opens_at        timestamptz,
  closes_at       timestamptz check (closes_at > opens_at),
  max_members     integer check (max_members between 1 and 10000),
  duration_days   smallint check (duration_days between 1 and 730),
  welcome_message text check (char_length(welcome_message) <= 2000),
  updated_by      bigint references users(id) on delete set null,
  created_at      timestamptz not null default now(),
  updated_at      timestamptz not null default now(),
  primary key (course_id, type)
);
