# Kani database

The reference schema for Kani v1 on PostgreSQL 16 or newer. It is plain SQL, so it can be read, loaded and measured without the application. Module migrations are written from it.

## Loading it

```bash
createdb kani_ref
for f in schema/[01]*.sql; do psql -d kani_ref -v ON_ERROR_STOP=1 -1 -f "$f"; done
for f in schema/additions/*.sql; do psql -d kani_ref -v ON_ERROR_STOP=1 -1 -f "$f"; done   # optional
psql -d kani_ref -f bench/check.sql     # every query must return no rows
```

## Status

- `00` to `04` (setup, Users, Files, Settings, Courses): stable. Build migrations from them.
- `05` to `11` (Grades, Assignments, Questions, Quizzes, Notifications, Communication, Sis): complete, being load tested. Indexes may still change.
- `additions/`: features that are not approved for v1 yet. Each file only adds to the base, so leaving one out needs no rewrite. Build one only after it is approved. `A12` needs `A03`, `A04` and `A11`; the others are independent.
