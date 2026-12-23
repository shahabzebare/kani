<?php

declare(strict_types=1);

namespace Modules\Users\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Modules\Core\Enums\Locale;
use Modules\Core\Enums\Queue;
use Modules\Users\Enums\AccountMessage;

/**
 * Encrypted on the queue, because the link lets its reader into the account.
 */
final class AccountMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly AccountMessage $kind,
        public readonly string $name,
        public readonly ?string $url,
    ) {
        $this->onQueue(Queue::Notifications->value);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->translate('subject'));
    }

    public function content(): Content
    {
        $locale = Locale::from(app()->getLocale());

        return new Content(
            html: 'users::mail.html',
            text: 'users::mail.text',
            with: [
                'lang' => $locale->htmlLang(),
                'dir' => $locale->direction(),
                'greeting' => __('users.mail.greeting', ['name' => $this->name]),
                'text' => $this->translate('text'),
                'button' => $this->url === null ? null : $this->translate('button'),
                'footer' => __('users.mail.footer'),
                'university' => config()->string('kani.university.name'),
            ],
        );
    }

    private function translate(string $part): string
    {
        return __("users.mail.{$this->kind->value}.{$part}", ['university' => config()->string('kani.university.name')]);
    }
}
