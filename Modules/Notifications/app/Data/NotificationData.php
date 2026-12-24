<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * One notification for one or many people. Texts are not in here: everyone reads it in their own language.
 */
final class NotificationData extends Data
{
    /**
     * @param  array<string, string|int|CarbonImmutable>  $params  the placeholders of the texts. A moment is shown in the
     *                                                             reader's time zone. They reach lock screens too, so
     *                                                             never put a mark or a private text here. The daily summary
     *                                                             groups by the one called "course"
     * @param  array<string, string|int>  $routeParams
     */
    public function __construct(
        /** The key of a type from ProvidesNotificationTypes. */
        public readonly string $type,
        /**
         * Names this one occurrence, such as "announcement:42". A person never gets the same type and key twice, so a
         * job that runs again does no harm. It must be the same on every try.
         */
        public readonly string $key,
        /** The page it opens, as the name of a route that takes a GET request. */
        public readonly string $route,
        public readonly array $routeParams = [],
        public readonly array $params = [],
        /** Who caused it. Null for Kani itself. */
        public readonly ?int $actorId = null,
        /** Lets people mute the course, and stops the message for somebody who has left it. */
        public readonly ?int $courseId = null,
        /** The activity it is about. Stops the message when the activity is hidden or deleted. */
        public readonly ?int $contentItemId = null,
        /** Handed back to stillApplies(), such as the announcement's id. */
        public readonly ?int $subjectId = null,
        /** Longer plain text for the app and email only, cut to 300 characters. Never on lock screens or WhatsApp. */
        public readonly ?string $excerpt = null,
    ) {}
}
