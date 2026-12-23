<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\Auth;
use Modules\Questions\Actions\SaveCategory;
use Modules\Questions\Actions\SaveQuestion;
use Modules\Questions\Data\CategoryFormData;
use Modules\Questions\Data\QuestionFormData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\Question;
use Modules\Questions\Services\QuestionBanks;
use Modules\Users\Models\User;

/**
 * Questions for tests of any module, made by the same action that teachers use.
 */
final class Exam
{
    /**
     * @param  array<string, mixed>  $content  what differs from a small working question of this kind
     * @param  array<string, mixed>  $form
     */
    public static function question(int $courseId, QuestionKind $kind = QuestionKind::SingleChoice, array $content = [], array $form = [], ?Question $change = null): Question
    {
        $bank = resolve(QuestionBanks::class)->of($courseId);

        $id = resolve(SaveQuestion::class)->handle($bank->id, $kind, QuestionFormData::from([
            'categoryId' => $change->category_id ?? Category::query()->inBank($bank->id)->orderBy('id')->firstOrFail()->id,
            'text' => '<p>What is the value of g?</p>',
            'content' => [...self::content($kind), ...$content],
            'status' => VersionStatus::Ready,
            ...$form,
        ]), self::anyone(), $change?->id);

        return Question::query()->with(['latest', 'usable'])->findOrFail($id);
    }

    public static function category(int $courseId, string $name, ?int $parentId = null): int
    {
        return resolve(SaveCategory::class)->handle(resolve(QuestionBanks::class)->of($courseId)->id, new CategoryFormData($name, $parentId));
    }

    /**
     * @return array<string, mixed>
     */
    public static function content(QuestionKind $kind): array
    {
        return match ($kind) {
            QuestionKind::SingleChoice => ['shuffle' => false, 'choices' => [
                ['id' => 'right000', 'text' => '<p>9.81</p>', 'fraction' => 1, 'feedback' => '<p>Yes.</p>'],
                ['id' => 'half0000', 'text' => '<p>9.8</p>', 'fraction' => 0.5],
                ['id' => 'wrong000', 'text' => '<p>8.9</p>', 'fraction' => -0.25, 'feedback' => '<p>Not on Earth.</p>'],
            ]],
            QuestionKind::MultiChoice => ['shuffle' => false, 'scoring' => 'partial', 'choices' => [
                ['id' => 'right001', 'text' => '<p>A</p>', 'fraction' => 0.5],
                ['id' => 'right002', 'text' => '<p>B</p>', 'fraction' => 0.5],
                ['id' => 'wrong001', 'text' => '<p>C</p>', 'fraction' => -0.5],
                ['id' => 'wrong002', 'text' => '<p>D</p>', 'fraction' => 0],
            ]],
            QuestionKind::TrueFalse => ['correct' => true],
            QuestionKind::ShortAnswer => ['answers' => [['text' => 'أربيل', 'fraction' => 1], ['text' => 'Erbil*', 'fraction' => 0.5]]],
            QuestionKind::Numerical => ['answers' => [['value' => '9.81', 'tolerance' => '0.05', 'fraction' => 1]], 'units' => []],
            QuestionKind::Essay => ['maxWords' => 300, 'lines' => 10, 'template' => 'Dear reader', 'graderInfo' => '<p>Look for both laws.</p>'],
        };
    }

    private static function anyone(): int
    {
        return Auth::id() ?? User::factory()->createOne()->id;
    }
}
