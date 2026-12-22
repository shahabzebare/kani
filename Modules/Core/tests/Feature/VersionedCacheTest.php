<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Modules\Core\Contracts\VersionedCache;

it('computes a value once until it is forgotten', function (): void {
    $cache = resolve(VersionedCache::class);

    expect($cache->remember('facts', fn (): array => ['a']))->toBe(['a'])
        ->and($cache->remember('facts', fn (): array => ['b']))->toBe(['a']);

    $cache->forget('facts');

    expect($cache->remember('facts', fn (): array => ['b']))->toBe(['b']);
});

it('never keeps a value that was computed before a change', function (): void {
    $cache = resolve(VersionedCache::class);

    $cache->remember('facts', function () use ($cache): array {
        $cache->forget('facts');

        return ['old'];
    });

    expect($cache->remember('facts', fn (): array => ['new']))->toBe(['new']);
});

it('forgets only after the transaction has committed', function (): void {
    $cache = resolve(VersionedCache::class);
    $cache->remember('facts', fn (): array => ['old']);

    DB::transaction(function () use ($cache): void {
        $cache->forget('facts');

        expect($cache->remember('facts', fn (): array => ['too early']))->toBe(['old']);
    });

    expect($cache->remember('facts', fn (): array => ['new']))->toBe(['new']);
});
