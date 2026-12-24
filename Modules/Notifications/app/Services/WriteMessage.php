<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Carbon\CarbonImmutable;
use Modules\Core\Enums\Locale;
use Modules\Notifications\Data\MessageData;
use Modules\Notifications\Models\Notification;

/**
 * Puts a notification into words. The language is always a parameter, because one worker writes for many people.
 */
final readonly class WriteMessage
{
    /** Where the excerpt is among the params. No placeholder can have this name. */
    public const string EXCERPT = '_excerpt';

    /** Day first, 24 hours and Western digits, in every language. */
    private const string MOMENT = 'd/m/Y H:i';

    /** Invisible marks that keep a Latin title or a date in order inside a right-to-left sentence, and the reverse. */
    private const string ISOLATE = "\u{2068}";

    private const string ISOLATE_LTR = "\u{2066}";

    private const string END_ISOLATE = "\u{2069}";

    public function __construct(private Catalogue $catalogue) {}

    public function of(Notification $notification, Locale $locale, string $timeZone): MessageData
    {
        $params = $notification->params;
        $excerpt = $params[self::EXCERPT] ?? null;
        $texts = $this->catalogue->find($notification->type_key)?->texts;

        // A type that was removed with its module. The line stays, without words of its own.
        if ($texts === null) {
            return new MessageData($this->text('notifications.unknown.title', [], $locale), '', null);
        }

        $words = $this->words($params, $locale, $timeZone);

        return new MessageData(
            title: $this->text("{$texts}.title", $words, $locale),
            text: $this->text("{$texts}.text", $words, $locale),
            excerpt: is_string($excerpt) ? $excerpt : null,
        );
    }

    /**
     * @param  array<string, string>  $words
     */
    public function text(string $key, array $words, Locale $locale): string
    {
        return trans($key, $words, $locale->value);
    }

    /**
     * @param  array<string, string|int|array{at: string}>  $params
     * @return array<string, string>
     */
    private function words(array $params, Locale $locale, string $timeZone): array
    {
        $words = [];

        foreach ($params as $name => $value) {
            $isMoment = is_array($value);
            $word = $isMoment ? CarbonImmutable::parse($value['at'])->setTimezone($timeZone)->format(self::MOMENT) : (string) $value;

            $words[$name] = $locale->direction() === 'rtl'
                ? ($isMoment ? self::ISOLATE_LTR : self::ISOLATE).$word.self::END_ISOLATE
                : $word;
        }

        return $words;
    }
}
