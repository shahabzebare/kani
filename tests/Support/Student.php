<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Testing\TestResponse;
use Modules\Quizzes\Models\Quiz;
use Modules\Users\Models\User;
use Tests\TestCase;

/**
 * A student with the attempt page open, who sends what the page would send.
 */
final class Student
{
    public string $token = '';

    public int $attemptId = 0;

    public int $seq = 0;

    public int $base = 0;

    public function __construct(private readonly TestCase $test, public readonly User $user) {}

    public static function begin(TestCase $test, User $user, Quiz $quiz, string $password = ''): self
    {
        $student = new self($test, $user);
        $address = $test->actingAs($user)->post("/quizzes/{$quiz->id}/attempts", ['password' => $password])->assertSessionHasNoErrors()->assertRedirect()->headers->get('Location');
        $student->attemptId = (int) basename((string) $address);
        $student->open();

        return $student;
    }

    /**
     * Loads the page, as after a crash of the browser or on another device.
     *
     * @return array<string, mixed> its props
     */
    public function open(): array
    {
        $attempt = json_decode((string) json_encode($this->test->actingAs($this->user)->get("/attempts/{$this->attemptId}")->assertOk()->inertiaProps('attempt')), true);
        $this->token = $attempt['token'];
        $this->seq = $attempt['seq'];
        $this->base = $attempt['seq'];

        return $attempt;
    }

    /**
     * @param  array<int, mixed>  $answers
     * @param  array<string, mixed>  $more
     */
    public function save(array $answers, array $more = []): TestResponse
    {
        $response = $this->send('save', $answers, $more);

        if ($response->json('status') === 'ok') {
            $this->base = $response->json('seq');
        }

        return $response;
    }

    /**
     * @param  array<int, mixed>  $answers
     * @param  array<string, mixed>  $more
     */
    public function submit(array $answers = [], array $more = []): TestResponse
    {
        return $this->send('submit', $answers, ['full' => true, ...$more]);
    }

    /**
     * @param  array<int, mixed>  $answers
     * @param  array<string, mixed>  $more
     */
    private function send(string $action, array $answers, array $more): TestResponse
    {
        return $this->test->withHeader('X-Attempt-Token', $this->token)->postJson("/exam/attempts/{$this->attemptId}/{$action}", [
            'seq' => ++$this->seq, 'base' => $this->base, 'answers' => (object) $answers, ...$more,
        ]);
    }
}
