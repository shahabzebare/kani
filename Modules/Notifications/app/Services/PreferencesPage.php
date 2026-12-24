<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\CourseAccessData;
use Modules\Notifications\Data\NotificationTypeData;
use Modules\Notifications\Enums\Category;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\ChannelRule;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Models\PushSubscription;
use Modules\Users\Contracts\UserContacts;

/**
 * What the preferences page shows one person.
 */
final readonly class PreferencesPage
{
    public function __construct(
        private Catalogue $catalogue,
        private ChannelRules $rules,
        private UserContacts $contacts,
        private CourseAccess $access,
        private PushKeys $pushKeys,
        private WhatsAppStatus $whatsApp,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function of(int $userId, bool $isAdmin): array
    {
        $settings = NotificationSettings::query()->of($userId);
        $contact = $this->contacts->findMany([$userId])[$userId] ?? null;
        $hasWhatsApp = $this->whatsApp->isConfigured();

        return [
            'categories' => $this->categories($userId, $isAdmin),
            'email' => $contact?->email,
            'timing' => [
                'dailySummary' => $settings->wantsSummary(),
                'summaryHour' => $settings->digest_hour,
                'quietHours' => $settings->quiet_hours_enabled,
                'quietFrom' => mb_substr($settings->quiet_from ?? '23:00', 0, 5),
                'quietTo' => mb_substr($settings->quiet_to ?? '07:00', 0, 5),
            ],
            'pausedUntil' => $settings->isPaused() ? $settings->paused_until?->toIso8601String() : null,
            'pushKey' => $this->pushKeys->areSet() ? $this->pushKeys->public() : null,
            'devices' => PushSubscription::query()->of($userId)->orderBy('id')->get()->map(fn (PushSubscription $device): array => [
                'id' => $device->id,
                'label' => $device->device_label,
                'endpoint' => $device->endpoint,
                'addedAt' => $device->created_at->toIso8601String(),
            ]),
            'whatsApp' => $hasWhatsApp ? ['phone' => $settings->wantsWhatsApp() ? $contact?->phone : null] : null,
            'mutedCourses' => $this->mutedCourses($userId),
        ];
    }

    /**
     * @return list<array{key: string, types: list<array{key: string, name: string, channels: array<string, array{isOn: bool, isLocked: bool}>}>}>
     */
    private function categories(int $userId, bool $isAdmin): array
    {
        $rules = $this->rules->all();
        $choices = [];

        /** @var object{type_key: string, channel: string, enabled: bool} $row */
        foreach (DB::table('notification_preferences')->where('user_id', $userId)->get(['type_key', 'channel', 'enabled']) as $row) {
            $choices[$row->type_key][$row->channel] = $row->enabled;
        }

        $categories = [];

        foreach ($this->catalogue->all() as $type) {
            $channels = $this->channels($type, $rules[$type->key] ?? [], $choices[$type->key] ?? []);

            if ($channels !== [] && ($isAdmin || $type->category !== Category::Administration)) {
                $categories[$type->category->value][] = ['key' => $type->key, 'name' => __("{$type->texts}.name"), 'channels' => $channels];
            }
        }

        return array_map(fn (string $key, array $types): array => ['key' => $key, 'types' => $types], array_keys($categories), $categories);
    }

    /**
     * @param  array<string, ChannelRule>  $rules
     * @param  array<string, bool>  $choices
     * @return array<string, array{isOn: bool, isLocked: bool}> keyed by channel, without those that are not offered
     */
    private function channels(NotificationTypeData $type, array $rules, array $choices): array
    {
        $channels = [];

        foreach (array_keys($this->rules->defaults($type)) as $channel) {
            $rule = $rules[$channel] ?? ChannelRule::Off;

            if ($rule !== ChannelRule::Off && ($channel !== Channel::WhatsApp->value || $this->whatsApp->isConfigured())) {
                $channels[$channel] = [
                    'isOn' => $rule === ChannelRule::Required || ($choices[$channel] ?? $rule === ChannelRule::DefaultOn),
                    'isLocked' => $rule === ChannelRule::Required,
                ];
            }
        }

        return $channels;
    }

    /**
     * @return list<array{title: string, url: string}>
     */
    private function mutedCourses(int $userId): array
    {
        $courses = [];

        foreach (DB::table('course_notification_mutes')->where('user_id', $userId)->pluck('course_id') as $courseId) {
            $course = is_int($courseId) ? $this->access->course($courseId, $userId) : null;

            if ($course instanceof CourseAccessData) {
                $courses[] = ['title' => $course->title, 'url' => route('notifications.courses.update', $course->courseId, false)];
            }
        }

        return $courses;
    }
}
