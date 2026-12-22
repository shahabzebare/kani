<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Extensions and functions that the tables of every module may use. Runs before all other migrations.
 *
 * Functions are replaced, not created, because migrate:fresh drops tables only.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            create extension if not exists citext;   -- case-insensitive usernames, emails, codes
            create extension if not exists ltree;    -- org unit tree
            create extension if not exists pg_trgm;  -- name, title and question search

            -- Creates time partitions of `parent` covering [from_date, to_date), named parent_pYYYY[MM].
            -- unit is 'month' or 'academic_year' (1 September to 31 August).
            -- Idempotent. A scheduled Action calls it daily to stay three partitions ahead.
            create or replace function kani_ensure_time_partitions(parent text, unit text, from_date date, to_date date)
            returns integer language plpgsql as $$
            declare
              lo date; hi date; part text; made integer := 0;
            begin
              if unit = 'month' then
                lo := date_trunc('month', from_date);
              elsif unit = 'academic_year' then
                lo := make_date((extract(year from from_date) - case when extract(month from from_date) < 9 then 1 else 0 end)::int, 9, 1);
              else
                raise exception 'unknown partition unit %', unit;
              end if;
              while lo < to_date loop
                hi := lo + case when unit = 'month' then interval '1 month' else interval '1 year' end;
                part := parent || '_p' || to_char(lo, case when unit = 'month' then 'YYYYMM' else 'YYYY' end);
                if to_regclass(part) is null then
                  execute format('create table %I partition of %I for values from (%L) to (%L)', part, parent, lo, hi);
                  made := made + 1;
                end if;
                lo := hi;
              end loop;
              return made;
            end $$;

            -- Creates partitions of `step` ids each, up to at least `up_to_id`, named parent_pN.
            create or replace function kani_ensure_id_partitions(parent text, step bigint, up_to_id bigint)
            returns integer language plpgsql as $$
            declare
              n bigint; part text; made integer := 0;
            begin
              for n in 0 .. up_to_id / step loop
                part := parent || '_p' || n;
                if to_regclass(part) is null then
                  execute format('create table %I partition of %I for values from (%s) to (%s)', part, parent, n * step, (n + 1) * step);
                  made := made + 1;
                end if;
              end loop;
              return made;
            end $$;

            create or replace function kani_refuse_change() returns trigger language plpgsql as $$
            begin
              raise exception '% is append-only', tg_table_name using errcode = 'restrict_violation';
            end $$;
            SQL);
    }
};
