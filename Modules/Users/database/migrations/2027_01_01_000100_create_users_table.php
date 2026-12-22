<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id()->generatedAs()->always();
            $table->rawColumn('username', 'citext')->unique();
            $table->text('password')->nullable();
            $table->text('given_name');
            $table->text('father_name')->nullable();
            $table->rememberToken();
            $table->timestampsTz();
        });
    }
};
