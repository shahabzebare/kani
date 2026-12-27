<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Users\Models\User;
use Modules\Users\Services\BuildSearchText;

/**
 * Writes users.name_search of every account again. A migration runs it when the rules of SearchText change.
 */
final readonly class RebuildSearchText
{
    private const int BATCH = 1000;

    public function __construct(private BuildSearchText $searchText) {}

    public function handle(): void
    {
        User::query()->chunkById(self::BATCH, function (Collection $users): void {
            $texts = $users->map(fn (User $user): array => ['id' => $user->id, 'folded' => $this->searchText->of($user)]);

            DB::update(<<<'SQL'
                update users set name_search = fresh.folded
                from json_to_recordset(?) as fresh (id bigint, folded text)
                where users.id = fresh.id and users.name_search <> fresh.folded
                SQL, [$texts->toJson()]);
        });
    }
}
