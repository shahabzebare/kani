<?php

declare(strict_types=1);

namespace Modules\Notifications\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Modules\Core\Enums\Locale;
use Modules\Notifications\Data\MessageData;
use Modules\Notifications\Data\SummaryGroupData;

/**
 * One notification, or a day's worth of them under $groups.
 */
final class NotificationMail extends Mailable
{
    /**
     * @param  list<SummaryGroupData>  $groups
     */
    public function __construct(
        private readonly string $messageId,
        Locale $locale,
        /** Not "message", because Laravel gives its own object that name in the views. */
        public readonly MessageData $written,
        public readonly string $url,
        private readonly ?string $unsubscribeUrl = null,
        public readonly array $groups = [],
    ) {
        $this->locale($locale->value);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->written->title);
    }

    public function headers(): Headers
    {
        $host = parse_url(config()->string('app.url'), PHP_URL_HOST);

        return new Headers(
            messageId: $this->messageId.'@'.(is_string($host) ? $host : 'kani'),
            text: $this->unsubscribeUrl === null ? [] : [
                'List-Unsubscribe' => "<{$this->unsubscribeUrl}>",
                'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            ],
        );
    }

    public function content(): Content
    {
        $locale = Locale::from(app()->getLocale());

        return new Content(
            html: 'notifications::mail.html',
            text: 'notifications::mail.text',
            with: [
                'lang' => $locale->htmlLang(),
                'dir' => $locale->direction(),
                'university' => config()->string('kani.university.name'),
                'button' => __('notifications.mail.button'),
                'settings' => __('notifications.mail.settings'),
                'settingsUrl' => route('notifications.settings'),
            ],
        );
    }
}
