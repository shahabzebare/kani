<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Data\ActivationSlipData;
use Modules\Users\Data\PrintedSheetData;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\ActivationPerson;
use Modules\Users\Models\ActivationSheet;
use Modules\Users\Models\User;
use Modules\Users\Services\ActivationCode;
use Modules\Users\Services\FormatUserName;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Makes the codes of one sheet and returns them, the only time anybody can read them.
 *
 * Printing again, after a paper jam or a lost answer, makes new codes for those who haven't used theirs. The old slips
 * stop working. People who have activated their account meanwhile are left out, so nobody loses a password.
 */
final readonly class PrintActivationSheet
{
    public function __construct(
        private CurrentUser $me,
        private ActivationCode $codes,
        private FormatUserName $formatName,
    ) {}

    /**
     * @param  int  $prints  how often the sheet had been printed when the person saw it. If somebody printed it since,
     *                       a new print would make their slips useless, so it is refused.
     */
    public function handle(int $sheetId, int $prints): PrintedSheetData
    {
        $this->me->authorize(Ability::ResetPasswords);

        return DB::transaction(function () use ($sheetId, $prints): PrintedSheetData {
            $sheet = ActivationSheet::query()->with('run')->lockForUpdate()->findOrFail($sheetId);
            throw_if($sheet->prints !== $prints, ConflictHttpException::class);

            $listed = ActivationPerson::query()->where('sheet_id', $sheet->id)->orderBy('position')->userIds();
            $waiting = User::query()->selectSummary()->whereKey($listed)->awaitingActivation();

            // On the first print, leave out those who got a code or link in another way since the run was prepared.
            if ($prints === 0 && ! $sheet->run->replaces_codes) {
                $waiting->withoutUsableActivation();
            }

            $people = $waiting->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $expiresAt = now()->addDays($sheet->run->valid_days);
            $slips = [];
            $tokens = [];

            foreach ($listed as $userId) {
                $user = $people->get($userId);

                if (! $user instanceof User) {
                    continue;
                }

                $code = $this->codes->generate();
                $slips[] = new ActivationSlipData($this->formatName->full($user), $user->username, $this->codes->format($code));
                $tokens[] = [
                    'user_id' => $userId,
                    'purpose' => TokenPurpose::Activation->value,
                    'token_hash' => $this->codes->hash($code),
                    'created_by' => $this->me->id(),
                    'expires_at' => $expiresAt,
                ];
            }

            AccountToken::query()->open()->where('purpose', TokenPurpose::Activation)->whereIn('user_id', array_column($tokens, 'user_id'))->delete();
            AccountToken::query()->insert($tokens);

            $sheet->update(['prints' => $prints + 1, 'printed_at' => now(), 'printed_by' => $this->me->id()]);

            return new PrintedSheetData($slips, count($listed) - count($slips), $expiresAt->toIso8601String(), $prints + 1);
        });
    }
}
