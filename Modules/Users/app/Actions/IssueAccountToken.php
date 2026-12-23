<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\User;
use Modules\Users\Queries\AccountTokenQuery;

/**
 * Makes the secret for a link. The database keeps only its hash. An earlier link for the same purpose stops working.
 */
final readonly class IssueAccountToken
{
    public function handle(User $user, TokenPurpose $purpose, ?string $payload = null, ?int $actorId = null): string
    {
        $token = Str::random(43);

        DB::transaction(function () use ($user, $purpose, $payload, $actorId, $token): void {
            // Two requests at the same moment take turns here.
            User::query()->whereKey($user->id)->lockForUpdate()->value('id');

            AccountToken::query()->open()->where('user_id', $user->id)->where('purpose', $purpose)->delete();
            AccountToken::query()->create([
                'user_id' => $user->id,
                'purpose' => $purpose,
                'token_hash' => AccountTokenQuery::hash($token),
                'payload' => $payload,
                'created_by' => $actorId,
                'expires_at' => now()->addMinutes($purpose->lifetimeInMinutes()),
            ]);
        });

        return $token;
    }
}
