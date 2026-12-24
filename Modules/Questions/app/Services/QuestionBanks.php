<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Illuminate\Support\Facades\DB;
use Modules\Questions\Models\Bank;
use Modules\Questions\Models\Category;

/**
 * Finds the bank of a course, and makes it when somebody first needs it.
 */
final readonly class QuestionBanks
{
    public function __construct(private AnswerText $text) {}

    public function of(int $courseId): Bank
    {
        return Bank::query()->ofCourse($courseId)->first() ?? $this->create($courseId);
    }

    /**
     * What two names are compared by, so that "Chapter 1" can't exist twice in one place.
     */
    public function key(string $name): string
    {
        return $this->text->forSearch($name);
    }

    private function create(int $courseId): Bank
    {
        return DB::transaction(function () use ($courseId): Bank {
            // Two people may open a new bank at the same time.
            $bank = Bank::query()->createOrFirst(['course_id' => $courseId], ['name' => '']);

            if ($bank->wasRecentlyCreated) {
                $name = __('questions.first_category');
                Category::query()->create(['bank_id' => $bank->id, 'name' => $name, 'name_key' => $this->key($name), 'depth' => 1]);
            }

            return $bank;
        });
    }
}
