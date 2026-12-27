<?php

declare(strict_types=1);

namespace Modules\Sis\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Enums\TextEncoding;
use Modules\Courses\Data\PageLinksData;
use Modules\Files\Contracts\FileLibrary;
use Modules\Sis\Actions\ChooseUploadColumns;
use Modules\Sis\Actions\ChooseUploadEncoding;
use Modules\Sis\Actions\ConfirmUpload;
use Modules\Sis\Actions\DeleteUpload;
use Modules\Sis\Actions\StartUpload;
use Modules\Sis\Data\UploadColumnsData;
use Modules\Sis\Data\UploadConfirmData;
use Modules\Sis\Data\UploadFormData;
use Modules\Sis\Enums\RowStatus;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Models\Upload;
use Modules\Sis\Models\UploadRow;
use Modules\Sis\Queries\UploadRowQuery;
use Modules\Sis\Services\PresentUploads;
use Modules\Sis\Services\UploadAccess;
use Modules\Sis\Services\UploadCsv;
use Modules\Sis\Services\UploadedAccountGroup;
use Modules\Sis\Services\UploadUnit;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bringing students and staff in from a CSV file. Each step does nothing when the upload is at another step by now, and
 * the page then shows where it is.
 */
final readonly class UploadController
{
    private const int RECENT = 20;

    private const int PER_PAGE = 50;

    /** The filter for rows that count but have a note. */
    private const string WARNINGS = 'warnings';

    public function __construct(
        private UploadAccess $access,
        private CurrentUser $me,
        private UploadUnit $units,
        private PresentUploads $present,
    ) {}

    public function index(FileLibrary $files): Response
    {
        $uploads = $this->access->visible()->newestFirst()->limit(self::RECENT)->get();

        return Inertia::render('Sis::Uploads', [
            'units' => $this->units->options($this->me->id()),
            'maxBytes' => min(StartUpload::MOST_BYTES, $files->maxBytes()),
            'uploads' => $this->present->list(array_values($uploads->all())),
        ]);
    }

    public function template(UploadCsv $csv): StreamedResponse
    {
        $this->access->authorize();

        return $csv->template();
    }

    public function store(UploadFormData $form, StartUpload $start): RedirectResponse
    {
        $this->access->authorize();

        return to_route('sis.uploads.show', $start->handle($form, $this->me->id()));
    }

    public function show(int $upload, Request $request): Response
    {
        $found = $this->access->find($upload);
        $isChecked = in_array($found->status, [UploadStatus::Ready, UploadStatus::Saving, UploadStatus::Done], true);
        $show = $request->string('show')->toString();
        $page = max(1, $request->integer('page', 1));
        $rows = $this->rows($found, $show);
        $counts = $isChecked ? UploadRow::query()->of($found->id)->countsByStatus() : [];

        return Inertia::render('Sis::Upload', [
            'upload' => $this->present->list([$found])[0],
            'isOwn' => $this->access->isOwn($found),
            'columns' => $this->present->columns($found),
            'options' => [
                'unitId' => $found->default_unit_id,
                'studentDigits' => $found->student_digits,
                'staffDigits' => $found->staff_digits,
            ],
            'likelyDigits' => ['studentDigits' => $found->likely_digits['student_number'] ?? null, 'staffDigits' => $found->likely_digits['staff_number'] ?? null],
            'units' => $this->access->isOwn($found) ? $this->units->options($this->me->id()) : [],
            'counts' => $counts,
            'warnings' => $isChecked ? UploadRow::query()->of($found->id)->withWarnings()->count() : 0,
            'show' => $show === '' ? null : $show,
            'rows' => $isChecked ? $this->present->rows($found, array_values($rows->clone()->inOrder()->forPage($page, self::PER_PAGE)->get()->all())) : [],
            'pages' => new PageLinksData($page, self::PER_PAGE, $isChecked ? $rows->count() : 0),
            'activateUrl' => isset($counts[RowStatus::Created->value]) && $this->me->can(Ability::ResetPasswords)
                ? route('admin.activations.create', ['group' => UploadedAccountGroup::KEY, 'groupId' => $found->id], false)
                : null,
        ]);
    }

    public function encoding(int $upload, Request $request, ChooseUploadEncoding $choose): RedirectResponse
    {
        $choose->handle($this->access->own($upload)->id, $request->enum('encoding', TextEncoding::class) ?? abort(422));

        return to_route('sis.uploads.show', $upload);
    }

    public function columns(int $upload, UploadColumnsData $form, ChooseUploadColumns $choose): RedirectResponse
    {
        $choose->handle($this->access->own($upload)->id, $form, $this->me->id());

        return to_route('sis.uploads.show', $upload);
    }

    public function confirm(int $upload, UploadConfirmData $form, ConfirmUpload $confirm): RedirectResponse
    {
        $confirm->handle($this->access->own($upload)->id, $form);

        return to_route('sis.uploads.show', $upload);
    }

    public function problems(int $upload, UploadCsv $csv): StreamedResponse
    {
        return $csv->problems($this->access->find($upload));
    }

    public function destroy(int $upload, DeleteUpload $delete): RedirectResponse
    {
        $delete->handle($this->access->own($upload)->id);
        Inertia::flash('toast', __('sis.upload.deleted'));

        return to_route('sis.uploads.index');
    }

    private function rows(Upload $upload, string $show): UploadRowQuery
    {
        $rows = UploadRow::query()->of($upload->id);
        $status = RowStatus::tryFrom($show);

        return match (true) {
            $show === self::WARNINGS => $rows->withWarnings(),
            $status !== null => $rows->where('status', $status),
            default => $rows,
        };
    }
}
