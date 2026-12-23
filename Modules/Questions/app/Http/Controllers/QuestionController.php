<?php

declare(strict_types=1);

namespace Modules\Questions\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Questions\Actions\DuplicateQuestion;
use Modules\Questions\Actions\SaveQuestion;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\AnswerData;
use Modules\Questions\Data\OptionData;
use Modules\Questions\Data\QuestionFormData;
use Modules\Questions\Data\VersionRowData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\Tag;
use Modules\Questions\Models\Version;
use Modules\Questions\Services\BankVisits;
use Modules\Questions\Services\QuestionBanks;
use Modules\Questions\Services\QuestionUses;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Enums\Ability;

final readonly class QuestionController
{
    public function __construct(
        private CurrentUser $user,
        private BankVisits $visits,
        private CourseHeader $header,
        private QuestionBank $bank,
        private QuestionEngine $engine,
    ) {}

    public function create(int $course, Request $request): Response
    {
        $access = $this->visits->change($course);

        return Inertia::render('Questions::QuestionForm', [
            'course' => $this->header->of($access),
            'categories' => $this->bank->categories($course),
            'kind' => $request->enum('kind', QuestionKind::class) ?? QuestionKind::SingleChoice,
            'categoryId' => $request->integer('category') ?: null,
            'question' => null,
            'uses' => [],
            'action' => route('questions.store', $course, false),
        ]);
    }

    public function store(int $course, Request $request, QuestionFormData $form, SaveQuestion $saveQuestion, QuestionBanks $banks): RedirectResponse
    {
        $this->visits->change($course);
        $kind = $request->enum('kind', QuestionKind::class) ?? abort(422);
        $saveQuestion->handle($banks->of($course)->id, $kind, $form, $this->user->id());

        return $this->backToBank($course, $form->categoryId);
    }

    /**
     * The question as a student gets it, with its answers, its history and where it is used.
     */
    public function show(int $question, Request $request, QuestionUses $uses, UserDirectory $users): Response
    {
        [$found, $access] = $this->visits->question($question, Ability::PreviewQuizzes);
        $versions = $found->versions;
        $shown = $versions->find($request->integer('version')) ?? $found->latest;
        $authors = $users->findMany(array_values(array_filter($versions->pluck('created_by')->all(), is_int(...))));

        return Inertia::render('Questions::Question', [
            'course' => $this->header->of($access),
            'id' => $found->id,
            'name' => $shown->name,
            'shownId' => $shown->id,
            'mark' => $shown->default_mark,
            'question' => $this->engine->forStudents([$shown->id])[$shown->id],
            'key' => $this->engine->answerKeys([$shown->id])[$shown->id],
            'versions' => $versions->map(fn (Version $version): VersionRowData => new VersionRowData(
                id: $version->id,
                version: $version->version,
                status: $version->status,
                name: $version->name,
                author: $version->created_by === null ? null : ($authors[$version->created_by]->name ?? null),
                isUsed: $version->first_used_at !== null,
                createdAt: $version->created_at,
            )),
            'uses' => $uses->of([$found->id])[$found->id],
            'canChange' => $access->can(Ability::ManageQuestionBank),
        ]);
    }

    public function edit(int $question, QuestionUses $uses): Response
    {
        [$found, $access] = $this->visits->question($question, Ability::ManageQuestionBank);

        return Inertia::render('Questions::QuestionForm', [
            'course' => $this->header->of($access),
            'categories' => $this->bank->categories($access->courseId),
            'kind' => $found->type,
            'categoryId' => $found->category_id,
            'question' => [
                'name' => $found->latest->name,
                'text' => $found->latest->text,
                'generalFeedback' => $found->latest->general_feedback,
                'defaultMark' => $found->latest->default_mark,
                'content' => $found->latest->content,
                'status' => $found->latest->status,
                'source' => $found->latest->source,
                'version' => $found->latest->version,
                'tags' => $found->tags->map(fn (Tag $tag): string => $tag->name),
            ],
            'uses' => $uses->of([$found->id])[$found->id],
            'action' => route('questions.update', $question, false),
        ]);
    }

    public function update(int $question, QuestionFormData $form, SaveQuestion $saveQuestion): RedirectResponse
    {
        [$found, $access] = $this->visits->question($question, Ability::ManageQuestionBank);
        $saveQuestion->handle($found->bank_id, $found->type, $form, $this->user->id(), $found->id);

        return $this->backToBank($access->courseId, $form->categoryId);
    }

    public function duplicate(int $question, DuplicateQuestion $duplicateQuestion): RedirectResponse
    {
        [$found] = $this->visits->question($question, Ability::ManageQuestionBank);
        $id = $duplicateQuestion->handle($found, $this->user->id());
        Inertia::flash('toast', __('questions.duplicated'));

        return to_route('questions.edit', $id);
    }

    /**
     * Marks an answer of the teacher exactly as an exam would. Nothing is stored.
     */
    public function try(int $question, int $version, Request $request): JsonResponse
    {
        [$found] = $this->visits->question($question, Ability::PreviewQuizzes);
        abort_unless(Version::query()->ofQuestions([$found->id])->whereKey($version)->exists(), 404);

        $options = array_map(fn (OptionData $option): string => $option->id, $this->engine->forStudents([$version])[$version]->options);
        $answer = $this->engine->clean($found->type, $options, $request->input('answer'));

        return response()->json($this->engine->mark([new AnswerData($version, $answer)])[0]);
    }

    private function backToBank(int $courseId, int $categoryId): RedirectResponse
    {
        Inertia::flash('toast', __('questions.saved'));

        return to_route('questions.index', ['course' => $courseId, 'category' => $categoryId]);
    }
}
