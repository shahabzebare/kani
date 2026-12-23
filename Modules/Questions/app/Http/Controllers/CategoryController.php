<?php

declare(strict_types=1);

namespace Modules\Questions\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Questions\Actions\DeleteCategory;
use Modules\Questions\Actions\SaveCategory;
use Modules\Questions\Data\CategoryFormData;
use Modules\Questions\Models\Bank;
use Modules\Questions\Models\Category;
use Modules\Questions\Services\BankVisits;
use Modules\Questions\Services\QuestionBanks;

final readonly class CategoryController
{
    public function __construct(private BankVisits $visits) {}

    public function store(int $course, CategoryFormData $form, SaveCategory $saveCategory, QuestionBanks $banks): RedirectResponse
    {
        $this->visits->change($course);
        $saveCategory->handle($banks->of($course)->id, $form);

        return $this->done(__('questions.saved'));
    }

    public function update(int $category, CategoryFormData $form, SaveCategory $saveCategory): RedirectResponse
    {
        $found = $this->find($category);
        $saveCategory->handle($found->bank_id, $form, $found->id);

        return $this->done(__('questions.saved'));
    }

    public function destroy(int $category, Request $request, DeleteCategory $deleteCategory): RedirectResponse
    {
        $deleteCategory->handle($this->find($category), $request->integer('moveTo') ?: null);

        return $this->done(__('questions.deleted'));
    }

    private function find(int $id): Category
    {
        $category = Category::query()->findOrFail($id);
        $this->visits->change((int) Bank::query()->findOrFail($category->bank_id)->course_id);

        return $category;
    }

    private function done(string $toast): RedirectResponse
    {
        Inertia::flash('toast', $toast);

        return back();
    }
}
