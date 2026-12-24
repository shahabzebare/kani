<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Contracts\Mail\Factory;
use Modules\Core\Enums\Locale;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Mail\AccountMail;
use Modules\Users\Models\User;

/**
 * Sends a security email in the person's own language.
 */
final readonly class MailAccount
{
    public function __construct(
        private Factory $mail,
        private FormatUserName $formatName,
    ) {}

    /**
     * To the confirmed address. Does nothing when there is none.
     */
    public function verified(User $user, AccountMessage $message, ?string $url = null): void
    {
        if ($user->email !== null && $user->email_verified_at !== null) {
            $this->to($user->email, $user, $message, $url);
        }
    }

    /**
     * To an address the person has yet to confirm.
     */
    public function to(string $address, User $user, AccountMessage $message, ?string $url = null): void
    {
        $this->mail->mailer()->to($address)->queue($this->message($user, $message, $url));
    }

    /**
     * Like to(), for a job that sends many. Throws when the mail server refuses it.
     */
    public function now(string $address, User $user, AccountMessage $message, ?string $url = null): void
    {
        $this->mail->mailer()->to($address)->sendNow($this->message($user, $message, $url));
    }

    private function message(User $user, AccountMessage $message, ?string $url): AccountMail
    {
        $locale = $user->locale ?? Locale::from(config()->string('app.locale'));

        return new AccountMail($message, $this->formatName->full($user, $locale), $url)->locale($locale->value);
    }
}
