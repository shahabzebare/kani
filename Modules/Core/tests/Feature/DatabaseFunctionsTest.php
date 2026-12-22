<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * @return list<string>
 */
function partitionsOf(string $table): array
{
    return DB::table('pg_inherits')->whereRaw('inhparent = ?::regclass', [$table])
        ->selectRaw('inhrelid::regclass::text as name')->orderBy('name')->pluck('name')->all();
}

it('creates missing time partitions and nothing twice', function (string $unit, string $from, string $to, array $partitions): void {
    DB::statement('create table probes (at timestamptz not null) partition by range (at)');

    $create = fn (): mixed => DB::scalar('select kani_ensure_time_partitions(?, ?, ?, ?)', ['probes', $unit, $from, $to]);

    expect($create())->toBe(count($partitions))
        ->and($create())->toBe(0)
        ->and(partitionsOf('probes'))->toBe($partitions);
})->with([
    'months across a year end' => ['month', '2026-12-15', '2027-02-01', ['probes_p202612', 'probes_p202701']],
    'academic years start in September' => ['academic_year', '2027-08-31', '2027-09-02', ['probes_p2026', 'probes_p2027']],
]);

it('creates missing id partitions and nothing twice', function (): void {
    DB::statement('create table probes (id bigint not null) partition by range (id)');

    $create = fn (int $upTo): mixed => DB::scalar('select kani_ensure_id_partitions(?, ?, ?)', ['probes', 100, $upTo]);

    expect($create(150))->toBe(2)
        ->and($create(200))->toBe(1)
        ->and(partitionsOf('probes'))->toBe(['probes_p0', 'probes_p1', 'probes_p2']);
});

it('refuses to change append-only tables', function (): void {
    DB::statement('create table probes (id bigint)');
    DB::statement('create trigger probes_append_only before update or delete on probes for each row execute function kani_refuse_change()');
    DB::table('probes')->insert(['id' => 1]);

    expect(fn (): int => DB::table('probes')->delete())->toThrow(QueryException::class, 'append-only');
});
