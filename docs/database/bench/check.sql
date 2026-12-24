-- Schema lint. Every query must return no rows.

-- 1. Foreign keys with no index that starts with their columns, leaving out "who did it"
--    columns that point to users (accounts are archived, so users rows are almost never
--    deleted) and the reviewed exceptions below. Deleting a parent row scans the child table.
with reviewed(child, cols) as (values
  -- parents that are only ever added by a migration, never deleted
  ('content_items','type'), ('questions','type'), ('question_import_items','kani_type'),
  ('notifications','type_key'), ('notification_preferences','type_key'),
  -- child tables that stay small (hundreds or a few thousand rows)
  ('gradebooks','letter_scheme_id'), ('question_import_batches','target_category_id'),
  ('question_import_category_maps','created_category_id'), ('question_import_category_maps','existing_category_id'),
  ('question_import_category_maps','parent_map_id'), ('question_import_items','target_category_map_id'),
  ('sis_sync_conflicts','first_seen_run_id'), ('sis_sync_conflicts','last_seen_run_id'),
  ('quiz_regrade_runs','based_on_run_id'), ('grading_policies','export_template_id'),
  ('exam_committees','term_id'), ('grade_submissions','superseded_by_id'),
  -- users parent, scanned only by the rare queued "delete permanently" job
  ('announcements','author_id'), ('user_import_rows','user_id'),
  ('grade_submission_approvals','user_id'), ('content_item_progress','user_id')
)
select c.conrelid::regclass as child, a.cols, c.confrelid::regclass as parent, c.confdeltype
from pg_constraint c
join lateral (select string_agg(att.attname, ',' order by k.ord) cols, array_agg(k.attnum order by k.attnum) nums
              from unnest(c.conkey) with ordinality k(attnum, ord) join pg_attribute att on att.attrelid=c.conrelid and att.attnum=k.attnum) a on true
where c.contype = 'f' and c.conparentid = 0
  and not exists (select 1 from pg_index i where i.indrelid = c.conrelid
                  and (i.indkey::int2[])[0] = any(c.conkey)
                  and (i.indpred is null or pg_get_expr(i.indpred, i.indrelid) ~ 'IS NOT NULL'))
  and (c.conrelid::regclass::text, a.cols) not in (select * from reviewed)
  and not (c.confrelid = 'users'::regclass and a.cols ~ '(_by|actor_id|impersonator_id|reporter_id|last_post_user_id)$')
order by 1, 2;

-- 2. Timestamps without a time zone.
select table_name, column_name from information_schema.columns
where table_schema = 'public' and data_type = 'timestamp without time zone';

-- 3. Columns that would mean a shared multi-university table.
select table_name, column_name from information_schema.columns
where table_schema = 'public' and column_name in ('tenant_id','university_id');

-- 4. Indexes that repeat another index's leading columns with the same predicate.
select a.indexrelid::regclass as redundant, b.indexrelid::regclass as covered_by
from pg_index a join pg_index b on a.indrelid = b.indrelid and a.indexrelid <> b.indexrelid
join pg_class t on t.oid = a.indrelid and not t.relispartition
join pg_class ia on ia.oid = a.indexrelid join pg_class ib on ib.oid = b.indexrelid
where not a.indisunique and ia.relam = ib.relam and a.indexprs is null and b.indexprs is null
  and coalesce(pg_get_expr(a.indpred, a.indrelid), '') = coalesce(pg_get_expr(b.indpred, b.indrelid), '')
  and (b.indkey::text || ' ') like (a.indkey::text || ' %')
  and (a.indkey::text <> b.indkey::text or a.indexrelid > b.indexrelid);
