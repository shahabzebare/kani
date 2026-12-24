<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Models\AssignmentSubmission;

/**
 * The short code that proves a submission, such as "KN-7Q4F-29XD". Staff see the same code beside the work, and nobody
 * can make one up, because it is signed with the site's key.
 */
final readonly class ReceiptCode
{
    /** Without I, L, O and U, which are easy to misread. */
    private const string LETTERS = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public function of(AssignmentSubmission $submission): ?string
    {
        if (! $submission->isSubmitted()) {
            return null;
        }

        $hash = hash_hmac('sha256', "receipt|{$submission->id}|{$submission->submitted_at?->getTimestamp()}", config()->string('app.key'), true);
        $code = '';

        foreach (mb_str_split(mb_substr($hash, 0, 8, '8bit'), 1, '8bit') as $byte) {
            $code .= self::LETTERS[ord($byte) % 32];
        }

        return 'KN-'.mb_substr($code, 0, 4).'-'.mb_substr($code, 4);
    }
}
