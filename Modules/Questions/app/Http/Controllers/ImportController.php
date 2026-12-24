<?php

declare(strict_types=1);

namespace Modules\Questions\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\PageLinksData;
use Modules\Files\Contracts\FileLibrary;
use Modules\Questions\Actions\DeleteImport;
use Modules\Questions\Actions\StartImport;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Data\ImportData;
use Modules\Questions\Data\ImportFormData;
use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportItem;
use Modules\Questions\Services\BankVisits;
use Modules\Questions\Services\ImportPreview;
use Modules\Questions\Services\ImportReport;
use Modules\Questions\Services\QuestionBanks;
use Modules\Users\Contracts\CurrentUser;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bringing question files from Moodle into a bank.
 */
final readonly class ImportController
{
    private const int RECENT = 10;

    public function __construct(
        private BankVisits $visits,
        private CourseHeader $header,
        private QuestionBank $bank,
        private QuestionBanks $banks,
    ) {}

    public function create(int $course, Request $request, FileLibrary $files): Response
    {
        $access = $this->visits->change($course);
        $recent = ImportBatch::query()->inBank($this->banks->of($course)->id)->latest()->orderByDesc('id')->limit(self::RECENT)->get();

        return Inertia::render('Questions::Import', [
            'course' => $this->header->of($access),
            'categories' => $this->bank->categories($course),
            'categoryId' => $request->integer('category') ?: null,
            'maxBytes' => min(StartImport::MOST_BYTES, $files->maxBytes()),
            'recent' => $recent->map(fn (ImportBatch $batch): ImportData => ImportData::of($batch)),
        ]);
    }

    public function store(int $course, ImportFormData $form, StartImport $startImport, CurrentUser $user): RedirectResponse
    {
        $this->visits->change($course);

        return to_route('questions.imports.show', $startImport->handle($this->banks->of($course)->id, $form, $user->id()));
    }

    public function show(int $import, Request $request, ImportPreview $preview): Response
    {
        [$batch, $access] = $this->visits->import($import);
        $status = $request->enum('status', ImportItemStatus::class);
        $page = max(1, $request->integer('page', 1));
        $items = $preview->page($batch, $status, $page);

        return Inertia::render('Questions::ImportPreview', [
            'course' => $this->header->of($access),
            'import' => ImportData::of($batch),
            'items' => $items['rows'],
            'pages' => new PageLinksData($page, ImportPreview::PER_PAGE, $items['total']),
            'status' => $status,
            'wanted' => ImportItem::query()->ofBatch($batch->id)->wanted()->count(),
            'unsupported' => ImportItem::query()->ofBatch($batch->id)->unsupportedTypes(),
            'fileCategories' => $preview->categories($batch),
            'categories' => $this->bank->categories($access->courseId),
            'targetId' => $batch->target_category_id,
        ]);
    }

    public function report(int $import, ImportReport $report): StreamedResponse
    {
        return $report->download($this->visits->import($import)[0]);
    }

    public function destroy(int $import, DeleteImport $deleteImport): RedirectResponse
    {
        [$batch, $access] = $this->visits->import($import);
        $deleteImport->handle($batch->id);
        Inertia::flash('toast', __('questions.import.dropped'));

        return to_route('questions.imports.create', $access->courseId);
    }
}
