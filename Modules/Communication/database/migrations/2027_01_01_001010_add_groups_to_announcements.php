<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            alter table announcements
              add column group_id bigint,
              -- The audience stays 'group' without a group, so that what was meant for a few never reaches the whole course.
              add foreign key (group_id, course_id) references course_groups (id, course_id) on delete set null (group_id),
              drop constraint announcements_audience_check,
              add constraint announcements_audience_check check (audience in ('everyone','students','staff','group')),
              add check (audience <> 'group' or course_id is not null),
              add check (group_id is null or audience = 'group');
            create index announcements_group on announcements (group_id) where group_id is not null;
        SQL);
    }
};
