<?php

declare(strict_types=1);

namespace Modules\Reports\Services;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Keeps reports over many courses out of the way of everybody else. In the whole installation one of them reads at a
 * time, on one processor core of the database, and gives up after some seconds. So a busy morning of deans can't slow
 * down an exam.
 */
final readonly class OneAtATime
{
    /** Short, because a waiting request keeps a worker from answering students. */
    private const int WAIT_SECONDS = 2;

    private const int READ_SECONDS = 15;

    /** PostgreSQL's code for a query that took too long. */
    private const string CANCELLED = '57014';

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $read
     * @return TResult
     *
     * @throws ReportsBusy
     */
    public function run(Closure $read): mixed
    {
        $lock = Cache::lock('reports:reading', self::READ_SECONDS * 2);

        try {
            $lock->block(self::WAIT_SECONDS);
        } catch (LockTimeoutException) {
            throw new ReportsBusy;
        }

        try {
            return DB::transaction(function () use ($read): mixed {
                DB::statement('SET LOCAL max_parallel_workers_per_gather = 0');
                // PostgreSQL would spend longer on compiling these queries than on running them.
                DB::statement('SET LOCAL jit = off');
                DB::statement("SET LOCAL statement_timeout = '".self::READ_SECONDS."s'");

                return $read();
            });
        } catch (QueryException $queryException) {
            throw $queryException->getCode() === self::CANCELLED ? new ReportsBusy : $queryException;
        } finally {
            $lock->release();
        }
    }
}
