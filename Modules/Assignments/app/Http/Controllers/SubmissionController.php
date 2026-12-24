<?php

declare(strict_types=1);

namespace Modules\Assignments\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Modules\Assignments\Actions\DiscardDraft;
use Modules\Assignments\Actions\SaveSubmission;
use Modules\Assignments\Data\SubmissionFormData;
use Modules\Assignments\Services\OpenAssignments;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * A student's own work.
 */
final readonly class SubmissionController
{
    public function __construct(
        private CurrentUser $user,
        private OpenAssignments $assignments,
    ) {}

    public function update(int $item, SubmissionFormData $form, SaveSubmission $saveSubmission): RedirectResponse
    {
        $open = $this->assignments->openFor(Ability::SubmitAssignments, $item);
        $submission = $saveSubmission->handle($open->assignment, $this->user->id(), $form);
        Inertia::flash('toast', __($submission->isSubmitted() ? 'assignments.work.submitted' : 'assignments.work.draft_saved'));

        return to_route('assignments.show', $item);
    }

    public function destroy(int $item, DiscardDraft $discardDraft): RedirectResponse
    {
        $open = $this->assignments->openFor(Ability::SubmitAssignments, $item);
        $discardDraft->handle($open->assignment, $this->user->id());
        Inertia::flash('toast', __('assignments.work.discarded'));

        return to_route('assignments.show', $item);
    }
}
