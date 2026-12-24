<?php

declare(strict_types=1);

namespace Modules\Questions\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Questions\Actions\ChooseImportEncoding;
use Modules\Questions\Actions\ChooseImportItems;
use Modules\Questions\Actions\ConfirmImport;
use Modules\Questions\Actions\MapImportCategory;
use Modules\Questions\Actions\UndoImport;
use Modules\Questions\Data\ImportChoiceData;
use Modules\Questions\Enums\TextEncoding;
use Modules\Questions\Services\BankVisits;
use Modules\Users\Contracts\CurrentUser;

/**
 * What a teacher decides about an import. Each of these does nothing when the import is at another step by now, and the
 * page then shows where it is.
 */
final readonly class ImportStepController
{
    public function __construct(
        private BankVisits $visits,
        private CurrentUser $user,
    ) {}

    public function encoding(int $import, Request $request, ChooseImportEncoding $chooseEncoding): RedirectResponse
    {
        [$batch] = $this->visits->import($import);
        $chooseEncoding->handle($batch->id, $request->enum('encoding', TextEncoding::class) ?? abort(422));

        return back();
    }

    public function items(int $import, ImportChoiceData $choice, ChooseImportItems $chooseItems): RedirectResponse
    {
        $chooseItems->handle($this->visits->import($import)[0], $choice);

        return back();
    }

    public function category(int $import, int $category, Request $request, MapImportCategory $mapCategory): RedirectResponse
    {
        $mapCategory->handle($this->visits->import($import)[0], $category, $request->integer('categoryId') ?: null);

        return back();
    }

    public function confirm(int $import, Request $request, ConfirmImport $confirmImport): RedirectResponse
    {
        [$batch] = $this->visits->import($import);
        $confirmImport->handle($batch->id, $request->boolean('asDrafts'), $this->user->id());

        return to_route('questions.imports.show', $batch->id);
    }

    public function undo(int $import, UndoImport $undoImport): RedirectResponse
    {
        [$batch] = $this->visits->import($import);
        $undoImport->handle($batch->id, $this->user->id());

        return to_route('questions.imports.show', $batch->id);
    }
}
