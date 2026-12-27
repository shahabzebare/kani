<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Modules\Users\Actions\RebuildSearchText;

/**
 * SearchText makes more letters equal than before, so the accounts that exist need their search text again.
 */
return new class extends Migration
{
    public function up(): void
    {
        resolve(RebuildSearchText::class)->handle();
    }
};
