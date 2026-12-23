<?php

declare(strict_types=1);

/*
 * Compares every answer that exam.js saw confirmed with the database. Ends with 1 when one is missing.
 *
 * php tests/Load/exam-check.php <console log of k6>
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

require __DIR__.'/../../vendor/autoload.php';
(require __DIR__.'/../../bootstrap/app.php')->make(Kernel::class)->bootstrap();
// Laravel prints exceptions but ends with 0.
set_exception_handler(function (Throwable $exception): never {
    fwrite(STDERR, $exception."\n");
    exit(1);
});
$expected = [];
$submitted = [];
$maybe = [];
$answers = 0;
$lines = 0;

foreach (new SplFileObject($argv[1]) as $line) {
    $message = json_decode((string) $line, true)['msg'] ?? '';
    $entry = json_decode((string) $message, true);

    if (! is_array($entry)) {
        continue;
    }

    if ($entry['unconfirmed'] ?? false) {
        foreach ($entry['marks'] as $position => $mark) {
            $maybe[$entry['attempt']][$position][] = $mark;
        }

        continue;
    }

    $lines++;
    $answers += count($entry['marks']);
    $submitted[$entry['attempt']] = $entry['submitted'] ?? false;

    // What was confirmed now is newer than what was only sent before.
    foreach (array_keys($entry['marks']) as $position) {
        unset($maybe[$entry['attempt']][$position]);
    }

    $expected[$entry['attempt']] = array_replace($expected[$entry['attempt']] ?? [], $entry['marks']);
}

$missing = [];
// A phone that is gone can't send again what Redis lost with the power.
$missingFromLostPhones = 0;
$compared = 0;

$keptAsLate = 0;

$mark = static function (string $response): string {
    $answer = json_decode($response, true);
    $choices = (array) ($answer['choices'] ?? []);
    sort($choices);

    return (string) ($answer['choice'] ?? (isset($answer['choices']) ? implode(',', $choices) : mb_strstr((string) $answer['text'], ':', true)));
};
$sorted = static function (string $mark): string {
    $parts = explode(',', $mark);
    sort($parts);

    return implode(',', $parts);
};

foreach (array_chunk(array_keys($expected), 500) as $ids) {
    $stored = [];
    $late = [];
    foreach (DB::table('quiz_attempt_questions')->whereIn('attempt_id', $ids)->whereNotNull('response')->get(['attempt_id', 'position', 'response']) as $row) {
        $stored[$row->attempt_id][$row->position] = $mark($row->response);
    }

    foreach (DB::table('quiz_late_responses')->whereIn('attempt_id', $ids)->get(['attempt_id', 'position', 'response']) as $row) {
        $late[$row->attempt_id][$row->position] = $mark($row->response);
    }

    foreach ($ids as $id) {
        foreach ($expected[$id] as $position => $confirmed) {
            $compared++;
            $wanted = array_map($sorted, [(string) $confirmed, ...$maybe[$id][$position] ?? []]);
            $found = $stored[$id][$position] ?? null;

            if (in_array($found, $wanted, true)) {
                continue;
            }

            if (in_array($late[$id][$position] ?? null, $wanted, true)) {
                $keptAsLate++;

                continue;
            }

            $missing[] = "attempt {$id}, question {$position}: confirmed {$confirmed}, stored ".json_encode($found).($submitted[$id] ? '' : ' (this phone was gone)');
            $missingFromLostPhones += $submitted[$id] ? 0 : 1;
        }
    }
}

$states = DB::table('quiz_attempts')->selectRaw('state, submitted_by, count(*) AS number')->groupBy('state', 'submitted_by')->orderBy('state')->get();
$took = DB::selectOne("SELECT count(*) AS number, max(submit_received_at - deadline_at) AS longest FROM quiz_attempts WHERE submitted_by = 'deadline'");

echo "\nConfirmed requests: {$lines}, with {$answers} answers. Last confirmed answers compared: {$compared}\n";
echo 'Missing or different: '.count($missing).", {$missingFromLostPhones} of them from phones that were gone\n".implode("\n", array_slice($missing, 0, 10))."\n";
echo "Came too late and wait for the teacher: {$keptAsLate}\n";
echo "Attempts:\n";

foreach ($states as $row) {
    echo "  {$row->state}, handed in by ".($row->submitted_by ?? 'nobody').": {$row->number}\n";
}

echo "Ended by the server: {$took->number}, the last one {$took->longest} after its deadline\n";
echo 'Late answers kept apart: '.DB::table('quiz_late_responses')->count()."\n";
echo 'Attempts left in Redis to copy: '.Redis::connection('exam')->command('scard', ['exam:dirty'])."\n";

exit($missing === [] && $compared > 0 ? 0 : 1);
