<?php

declare(strict_types=1);

/*
 * Corrects the marks of a large quiz, kills the worker in the middle again and again, and checks every mark afterwards.
 *
 * DB_DATABASE=kani_load php tests/Load/regrade.php [students] [kills]
 *
 * It EMPTIES that database, so it refuses any other name.
 */
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use Modules\Courses\Models\Course;
use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\AnswerData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Models\Question;
use Modules\Quizzes\Actions\ApplyRegrade;
use Modules\Quizzes\Actions\CheckRegrade;
use Modules\Quizzes\Actions\ConfirmRegrade;
use Modules\Quizzes\Actions\GradeAttempt;
use Modules\Quizzes\Actions\SendMarks;
use Modules\Quizzes\Actions\StartRegrade;
use Modules\Quizzes\Data\RegradeFormData;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\Regrade;
use Tests\Support\Exam;

require __DIR__.'/../../vendor/autoload.php';
(require __DIR__.'/../../bootstrap/app.php')->make(Kernel::class)->bootstrap();
set_exception_handler(function (Throwable $exception): never {
    fwrite(STDERR, $exception."\n");
    exit(1);
});

throw_if(DB::getDatabaseName() !== 'kani_load', RuntimeException::class, 'Set DB_DATABASE=kani_load.');

// Nothing leaves this process: it calls the actions itself.
config(['queue.connections.nowhere' => ['driver' => 'null'], 'queue.default' => 'nowhere', 'mail.default' => 'array']);

if (($argv[1] ?? '') === 'apply') {
    resolve(ApplyRegrade::class)->handle((int) $argv[2]);
    exit(0);
}

$students = (int) ($argv[1] ?? 3000);
$kills = (int) ($argv[2] ?? 8);
$time = function (string $what, Closure $do): float {
    $start = hrtime(true);
    $do();
    $ms = (hrtime(true) - $start) / 1e6;
    printf("%-58s %9.0f ms\n", $what, $ms);

    return $ms;
};
$apply = fn (int $id) => proc_open([PHP_BINARY, __FILE__, 'apply', (string) $id], [], $pipes);

Artisan::call('migrate:fresh', ['--force' => true]);
$argv = [__FILE__, (string) $students, '180'];
ob_start();
require __DIR__.'/exam-prepare.php';
$quizId = json_decode((string) ob_get_clean(), true)['quizId'];
$quiz = Quiz::query()->findOrFail($quizId);

// Everybody's answers, spread over the choices, as they are after handing in.
$fill = function (int $quizId) use ($quiz): void {
    DB::insert(<<<'SQL'
        INSERT INTO quiz_attempts (quiz_id, user_id, started_at, submitted_at, submit_received_at, submitted_by, layout_version, number, state, receipt_code)
        SELECT ?, user_id, now(), now(), now(), 'student', 1, 1, 'submitted', 'L-' || ? || '-' || user_id FROM course_members WHERE course_id = ? AND role = 'student'
    SQL, [$quizId, $quizId, $quiz->course_id]);
    DB::insert(<<<'SQL'
        INSERT INTO quiz_attempt_questions (attempt_id, slot_id, question_version_id, position, page, max_mark, answered, response)
        SELECT attempt.id, slot.id, question.latest_version_id, row_number() OVER (PARTITION BY attempt.id ORDER BY slot.position), 1, slot.max_mark, true,
            CASE question.type
                WHEN 'single_choice' THEN jsonb_build_object('choice', (ARRAY['right000', 'half0000', 'wrong000'])[1 + (attempt.id * 7 + slot.position * 3) % 3])
                WHEN 'multi_choice' THEN jsonb_build_object('choices', (ARRAY['["right001"]', '["right001", "right002"]', '["wrong001"]'])[1 + (attempt.id + slot.position) % 3]::jsonb)
                WHEN 'true_false' THEN jsonb_build_object('choice', (ARRAY['true', 'false'])[1 + (attempt.id / 3 + slot.position) % 2])
                WHEN 'essay' THEN NULL
                -- Nearly every student writes something else.
                ELSE jsonb_build_object('text', (9 + attempt.id % 1000 / 1000.0)::text)
            END
        FROM quiz_attempts AS attempt
        JOIN quiz_slots AS slot ON slot.quiz_id = attempt.quiz_id
        JOIN questions AS question ON question.id = slot.question_id
        WHERE attempt.quiz_id = ?
    SQL, [$quizId]);
};
$ids = fn (int $quizId): array => DB::table('quiz_attempts')->where('quiz_id', $quizId)->orderBy('id')->pluck('id')->all();
$fill($quizId);
$other = Exam::quiz(Course::query()->findOrFail($quiz->course_id), [], [Exam::question($quiz->course_id), Exam::question($quiz->course_id)]);
$fill($other->id);
DB::statement('ANALYZE');
$time("Mark {$students} attempts one by one", fn (): array => array_map(resolve(GradeAttempt::class)->handle(...), $ids($quizId)));
$time('Send them to the gradebook', fn () => resolve(SendMarks::class)->handle($quizId));

// A new key for a choice, a new tolerance for the number that everybody typed differently, full marks and one that doesn't count.
$slots = DB::table('quiz_slots')->where('quiz_id', $quizId)->orderBy('position')->pluck('question_id')->all();
$kinds = Question::query()->with('latest')->whereKey($slots)->get()->keyBy('id');
$number = $kinds->firstOrFail(fn (Question $question): bool => $question->type === QuestionKind::Numerical);
Exam::question($quiz->course_id, content: ['choices' => [
    ['id' => 'right000', 'text' => '<p>9.81</p>', 'fraction' => 0],
    ['id' => 'half0000', 'text' => '<p>9.8</p>', 'fraction' => 0],
    ['id' => 'wrong000', 'text' => '<p>8.9</p>', 'fraction' => 1],
]], change: $kinds[$slots[0]]);
Exam::question($quiz->course_id, QuestionKind::Numerical, ['answers' => [['value' => '9.5', 'tolerance' => '0.25', 'fraction' => 1]]], change: $number);
$teacher = DB::table('users')->min('id');
$start = fn (array $changes): int => resolve(StartRegrade::class)->handle($quizId, RegradeFormData::from([
    'changes' => array_map(fn (int $id, string $correction): array => ['questionId' => $id, 'correction' => $correction], array_keys($changes), $changes),
    'reason' => 'Load test',
]), $teacher);
$changes = [$slots[0] => 'version', $number->id => 'version', $slots[1] => 'full_marks', $slots[2] => 'not_counted'];
$regradeId = $start($changes);
$time('Work out what would change (the preview)', fn () => resolve(CheckRegrade::class)->handle($regradeId));
echo json_encode(Regrade::query()->findOrFail($regradeId)->summary, JSON_THROW_ON_ERROR), "\n";
resolve(ConfirmRegrade::class)->handle($regradeId, 1, $teacher);

$state = fn (): string => (string) json_encode(DB::selectOne(<<<'SQL'
    SELECT (SELECT md5(string_agg(q::text, '' ORDER BY attempt_id, position)) FROM quiz_attempt_questions AS q) AS answers,
        (SELECT md5(string_agg(e::text, '' ORDER BY grade_item_id, user_id)) FROM grade_entries AS e) AS gradebook,
        (SELECT md5(string_agg(s::text, '' ORDER BY id)) FROM quiz_slots AS s) AS slots,
        (SELECT md5(string_agg(a::text, '' ORDER BY id)) FROM quiz_attempts AS a WHERE quiz_id = (SELECT min(quiz_id) FROM quiz_attempts)) AS attempts,
        (SELECT count(*) FROM quiz_mark_changes) + (SELECT count(*) FROM quiz_corrections) AS history
    SQL));
$before = $state();
$broken = 0;
$cut = 0;

for ($kill = 1; $kill <= $kills; $kill++) {
    $process = $apply($regradeId);
    // Only transactions that already hold their locks are worth killing.
    $started = false;

    while (! $started && proc_get_status($process)['running']) {
        Sleep::usleep(2000);
        $started = DB::table('pg_locks')->where('locktype', 'advisory')->where('mode', 'ExclusiveLock')->where('granted', true)->exists();
    }

    Sleep::usleep($kill * 60_000);
    $cut += proc_get_status($process)['running'] ? 1 : 0;
    proc_terminate($process, SIGKILL);
    proc_close($process);

    while (DB::table('pg_locks')->where('locktype', 'advisory')->exists()) {
        Sleep::usleep(10_000);
    }

    if (Regrade::query()->findOrFail($regradeId)->status->value === 'applied') {
        echo "Finished before kill {$kill}\n";
        break;
    }

    $broken += $state() === $before ? 0 : 1;
}

echo "Killed in the middle: {$cut}, half changed afterwards: {$broken}\n";

// The rest of the exam hall goes on while the marks change.
$grade = function (array $attempts, Closure $while): array {
    $times = [];

    foreach ($attempts as $id) {
        if (! $while()) {
            break;
        }

        $begin = hrtime(true);
        resolve(GradeAttempt::class)->handle($id);
        $times[] = (hrtime(true) - $begin) / 1e6;
    }

    sort($times);

    return $times;
};
$say = fn (string $what, array $times): int => printf("%-58s %5d attempts, median %.1f ms, slowest %.1f ms\n", $what, count($times), $times[intdiv(count($times), 2)] ?? 0, end($times));
$waiting = $ids($other->id);
$say('Marking another quiz, alone', $grade(array_splice($waiting, 0, 200), fn (): bool => true));

$begin = hrtime(true);
$process = $apply($regradeId);
$times = $grade($waiting, fn (): bool => proc_get_status($process)['running']);
$code = proc_close($process);
printf("%-58s %9.0f ms\n", 'Change all marks, with the start of PHP', (hrtime(true) - $begin) / 1e6);
$say('Marking another quiz meanwhile', $times);

// Every total again, without any code of the regrade.
$regrade = Regrade::query()->findOrFail($regradeId);
$versions = DB::table('questions')->whereIn('id', [$slots[0], $number->id])->pluck('latest_version_id', 'id')->all();
$engine = resolve(QuestionEngine::class);
$wrong = 0;

foreach (array_chunk($ids($quizId), 500) as $chunk) {
    $rows = DB::table('quiz_attempt_questions AS answer')->join('quiz_slots AS slot', 'slot.id', '=', 'answer.slot_id')->whereIn('answer.attempt_id', $chunk)
        ->get(['answer.attempt_id', 'slot.question_id', 'answer.question_version_id', 'answer.max_mark', 'answer.response'])->all();
    $marked = $engine->mark(array_map(fn (object $row): AnswerData => new AnswerData(
        $versions[$row->question_id] ?? $row->question_version_id,
        $row->response === null ? null : json_decode((string) $row->response, true),
    ), $rows));
    $totals = array_fill_keys($chunk, 0.0);

    foreach ($rows as $index => $row) {
        $totals[$row->attempt_id] += match ($changes[$row->question_id] ?? null) {
            'full_marks' => (float) $row->max_mark,
            'not_counted' => 0.0,
            default => round((float) $marked[$index]->fraction * (float) $row->max_mark, 5),
        };
    }

    foreach (DB::table('quiz_attempts AS attempt')->join('grade_entries AS entry', 'entry.user_id', '=', 'attempt.user_id')
        ->join('grade_items AS item', fn ($join) => $join->on('item.id', '=', 'entry.grade_item_id')->on('item.content_item_id', '=', 'attempt.quiz_id'))
        ->whereIn('attempt.id', $chunk)->get(['attempt.id', 'attempt.total_mark', 'entry.activity_points']) as $row) {
        $points = max(0, $totals[$row->id]) / 38 * 20;
        $wrong += abs((float) $row->total_mark - $totals[$row->id]) > 0.0001 || abs((float) $row->activity_points - $points) > 0.001 ? 1 : 0;
        unset($totals[$row->id]);
    }

    $wrong += count($totals);
}

$changed = DB::table('quiz_mark_changes')->count();
$after = $state();
resolve(ApplyRegrade::class)->handle($regradeId);
$isSame = $state() === $after;
printf("Status %s, %d changes in the history, %d wrong totals of %d, applied again: %s\n", $regrade->status->value, $changed, $wrong, $students, $isSame ? 'nothing changed' : 'CHANGED');
exit($code === 0 && $broken === 0 && $wrong === 0 && $isSame && $regrade->status->value === 'applied' ? 0 : 1);
