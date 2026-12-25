<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Actions\RebuildCourseSearchText;

/**
 * One column for the code and both titles, so that a search uses one index and finds every spelling.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE courses ADD COLUMN search_text text NOT NULL DEFAULT '';
            DROP INDEX courses_title;
        SQL);

        resolve(RebuildCourseSearchText::class)->handle();

        DB::unprepared('CREATE INDEX courses_search ON courses USING gin (search_text gin_trgm_ops)');
    }
};
