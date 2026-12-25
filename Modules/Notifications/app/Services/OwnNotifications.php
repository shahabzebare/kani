<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Modules\Notifications\Contracts\ProvidesNotificationTypes;
use Modules\Notifications\Data\NotificationTypeData;
use Modules\Notifications\Enums\Category;
use Modules\Notifications\Enums\ChannelRule;
use Modules\Notifications\Enums\Priority;
use Modules\Notifications\ReadModels\HandedInWork;

/**
 * The notifications about what the modules below this one announce. The university can change every rule.
 */
final readonly class OwnNotifications implements ProvidesNotificationTypes
{
    public function __construct(private HandedInWork $work) {}

    public function types(): array
    {
        $required = ChannelRule::Required;
        $on = ChannelRule::DefaultOn;
        $off = ChannelRule::DefaultOff;

        return [
            // Users sends an email about this itself, which nobody can turn off.
            $this->type('account.password_changed', Category::Account, null, $on, $on, Priority::Critical, tellsActor: true),
            $this->type('enrolment.added', Category::Courses, $off, $on, inSummary: true),

            $this->type('assignment.submission_receipt', Category::Assignments, $on, $off, tellsActor: true),
            $this->type('assignment.returned', Category::Assignments, $on, $on, $off),
            $this->type('assignment.submitted_for_grader', Category::Assignments, $off, $off, priority: Priority::Low, inSummary: true),
            $this->type('assignment.late_submitted_for_grader', Category::Assignments, $on, $off, inSummary: true),

            $this->type('assignment.due_soon', Category::Deadlines, $on, $on, $off),
            $this->type('assignment.overdue', Category::Deadlines, $on, $on, $off),
            $this->type('assignment.deadline_changed_earlier', Category::Deadlines, $required, $on, $on, Priority::Critical),
            $this->type('assignment.extension_granted', Category::Deadlines, $on, $on, $off),

            $this->type('quiz.time_changed', Category::Exams, $required, $required, $on, Priority::Critical),
            $this->type('quiz.submission_confirmation', Category::Exams, $on, $off, tellsActor: true),

            $this->type('assignment.graded', Category::Grades, $on, $on, $off, inSummary: true),
            $this->type('grades.released', Category::Grades, $on, $on, $off, inSummary: true),
            $this->type('grades.changed_after_release', Category::Grades, $on, $on, $off),

            $this->type('system.whatsapp_unavailable', Category::Administration, $required, $on),
        ];
    }

    public function stillApplies(string $type, ?int $subjectId, int $userId): bool
    {
        return match ($type) {
            'assignment.due_soon', 'assignment.overdue', 'assignment.deadline_changed_earlier' => $subjectId === null || ! $this->work->isIn($subjectId, $userId),
            default => true,
        };
    }

    private function type(
        string $key,
        Category $category,
        ?ChannelRule $email,
        ?ChannelRule $push,
        ?ChannelRule $whatsApp = null,
        Priority $priority = Priority::Normal,
        bool $inSummary = false,
        bool $tellsActor = false,
    ): NotificationTypeData {
        return new NotificationTypeData($key, "notifications.types.{$key}", $category, $email, $push, $whatsApp, $priority, $inSummary, $tellsActor);
    }
}
