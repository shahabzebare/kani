<?php

declare(strict_types=1);

namespace Tests\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;
use Modules\Courses\Models\Course;
use Modules\Questions\Actions\SaveCategory;
use Modules\Questions\Actions\SaveQuestion;
use Modules\Questions\Data\CategoryFormData;
use Modules\Questions\Data\QuestionFormData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\Question;
use Modules\Questions\Services\QuestionBanks;
use Modules\Quizzes\Actions\ArrangeQuiz;
use Modules\Quizzes\Actions\SaveQuiz;
use Modules\Quizzes\Data\LayoutFormData;
use Modules\Quizzes\Data\QuizFormData;
use Modules\Quizzes\Data\SlotFormData;
use Modules\Quizzes\Models\Quiz;
use Modules\Users\Models\User;

/**
 * Questions for tests of any module, made by the same action that teachers use.
 */
final class Exam
{
    /**
     * Gives this test its own keys in the exam Redis. Tests run side by side, and their attempts have the same ids.
     */
    public static function freshRedis(): void
    {
        $prefix = 'kani_testing_'.getenv('TEST_TOKEN').':';
        config(['database.redis.options.prefix' => $prefix]);
        app()->forgetInstance('redis');
        Redis::clearResolvedInstances();
        $redis = Redis::connection('exam');

        foreach ($redis->command('keys', ['*']) as $key) {
            $redis->command('del', [mb_substr((string) $key, mb_strlen($prefix))]);
        }
    }

    /**
     * An open quiz of an hour with these questions.
     *
     * @param  array<string, mixed>  $form
     * @param  list<Question>|null  $questions
     */
    public static function quiz(Course $course, array $form = [], ?array $questions = null): Quiz
    {
        $user = self::anyone();
        $id = resolve(SaveQuiz::class)->handle(QuizFormData::from([
            'details' => ['title' => 'Midterm'],
            'closesAt' => self::clock(now()->addHours(3)),
            'timeLimit' => 60,
            'maxPoints' => '20',
            ...$form,
        ]), $user, $course->id, Campus::section($course)->id);

        $questions ??= array_map(fn (QuestionKind $kind): Question => self::question($course->id, $kind), QuestionKind::cases());
        resolve(ArrangeQuiz::class)->handle($id, new LayoutFormData(
            array_map(fn (Question $question): SlotFormData => new SlotFormData('2', questionId: $question->id), $questions),
            version: 1,
        ));

        return Quiz::query()->findOrFail($id);
    }

    /**
     * As a date and time field sends it.
     */
    public static function clock(CarbonInterface $moment): string
    {
        return $moment->toImmutable()->setTimezone(config()->string('kani.time_zone'))->format('Y-m-d\TH:i');
    }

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
