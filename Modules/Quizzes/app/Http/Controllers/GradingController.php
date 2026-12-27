<?php

declare(strict_types=1);

namespace Modules\Quizzes\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\PageLinksData;
use Modules\Quizzes\Data\GradingAnswerData;
use Modules\Quizzes\Data\ReviewOptionsData;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Services\AttemptReview;
use Modules\Quizzes\Services\GradingQueue;
use Modules\Quizzes\Services\QuizVisits;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Enums\Ability;

/**
 * Marks one question for all students, then the next.
 */
final readonly class GradingController
{
    private const int PER_PAGE = 10;

    public function __invoke(int $quiz, Request $request, QuizVisits $visits, CourseHeader $header, GradingQueue $queue, AttemptReview $review, UserDirectory $users, CourseGroups $groups, CurrentUser $user): Response
    {
        $access = $visits->open($quiz, Ability::GradeQuizzes);
        $found = Quiz::query()->findOrFail($quiz);
        $choice = $groups->choose($access->course, $user->id(), $request->filled('group') ? $request->integer('group') : null);
        $slots = $queue->slots($found, $choice->userIds);
        $slotId = $request->integer('slot') ?: ($slots[0]->slotId ?? 0);
        $isAll = $request->boolean('all');
        $page = max(1, $request->integer('page', 1));
        ['rows' => $rows, 'total' => $total] = $queue->answers($quiz, $slotId, $isAll, $page, self::PER_PAGE, $choice->userIds);
        $names = $found->anonymous_grading ? [] : $users->findMany(array_map(fn (AttemptQuestion $row): int => $row->attempt->user_id, $rows));
        $reviewed = $review->of($quiz, $rows, ReviewOptionsData::everything(), isGrader: true);

        return Inertia::render('Quizzes::Grading', [
            'course' => $header->of($access->course),
            'item' => $access->item,
            'slots' => $slots,
            'slotId' => $slotId,
            'isAll' => $isAll,
            'groups' => $choice->picker,
            'answers' => array_map(fn (int $index): GradingAnswerData => new GradingAnswerData(
                attemptId: $rows[$index]->attempt_id,
                name: $names[$rows[$index]->attempt->user_id]->name ?? null,
                code: $queue->code($rows[$index]),
                answer: $reviewed[$index],
            ), array_keys($rows)),
            'pages' => new PageLinksData($page, self::PER_PAGE, $total),
        ]);
    }
}
