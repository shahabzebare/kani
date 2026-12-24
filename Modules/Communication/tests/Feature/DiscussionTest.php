<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Modules\Communication\Enums\BoardMode;
use Modules\Communication\Models\DiscussionBoard;
use Modules\Communication\Models\DiscussionPost;
use Modules\Communication\Models\DiscussionThread;
use Modules\Communication\Models\DiscussionThreadState;
use Modules\Communication\Services\CommunicationRecords;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\ContentItem;
use Modules\Files\Models\File;
use Modules\Users\Contracts\KeepsAccounts;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Coursework;
use Tests\Support\Talk;

beforeEach(function (): void {
    $this->course = Campus::course();
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->other = Campus::member($this->course, CourseRole::Student);
    $this->board = Talk::board($this->course);

    $this->topic = fn (User $reader, int $id, string $query = ''): TestResponse => $this->actingAs($reader)->get("/topics/{$id}{$query}")->assertOk();
    $this->answer = fn (User $author, DiscussionThread $thread, array $form = []): TestResponse => $this->actingAs($author)->from('/back')->post("/topics/{$thread->id}/posts", ['body' => '<p>Sunday.</p>', ...$form]);
    // How many posts a person hasn't read in the first discussion of the course.
    $this->newPosts = fn (User $reader): int => $this->actingAs($reader)->get("/courses/{$this->course->id}/discussions")->assertOk()->inertiaProps('boards.0.newPosts');
});

it('is added to a course and changed by teachers', function (): void {
    $section = Campus::section($this->course)->id;
    $form = ['details' => ['title' => 'Ask here', 'description' => '<p>About the project.</p>', 'showDescription' => false, 'isVisible' => true], 'mode' => 'staff_threads'];
    $this->actingAs($this->teacher)->get("/sections/{$section}/add/discussion")->assertRedirect("/sections/{$section}/discussions/create");
    $this->get("/sections/{$section}/discussions/create")->assertOk();
    $this->post("/sections/{$section}/discussions", $form)->assertSessionHasNoErrors();

    $board = DiscussionBoard::query()->whereKeyNot($this->board->id)->sole();
    expect($board->mode)->toBe(BoardMode::StaffThreads);
    $this->get("/discussions/{$board->id}/edit")->assertInertia(fn ($page) => $page->where('item.title', 'Ask here')->where('mode', 'staff_threads'));
    $this->put("/discussions/{$board->id}", [...$form, 'mode' => 'open'])->assertRedirect("/discussions/{$board->id}");
    expect($board->refresh()->mode)->toBe(BoardMode::Open)
        ->and(json_encode($this->get("/courses/{$this->course->id}?mode=edit")->inertiaProps(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES))->toContain("/discussions/{$board->id}/edit", __('discussions.type.about'));

    $this->actingAs($this->student)->get("/discussions/{$board->id}/edit")->assertForbidden();
    $this->get("/sections/{$section}/discussions/create")->assertForbidden();
    $this->post("/sections/{$section}/discussions", $form)->assertForbidden();
});

it('is copied without what people wrote, and deleted with it', function (): void {
    $thread = Talk::thread($this->board, $this->student);
    ($this->answer)($this->other, $thread, ['fileIds' => [Coursework::upload($this->other)]])->assertSessionHasNoErrors();
    $this->board->update(['mode' => 'staff_threads']);

    $this->actingAs($this->teacher)->from('/back')->post("/content/{$this->board->id}/duplicate")->assertSessionHasNoErrors();
    expect(DiscussionBoard::query()->whereKeyNot($this->board->id)->sole()->mode)->toBe(BoardMode::StaffThreads)
        ->and(DiscussionThread::query()->count())->toBe(1);

    $this->delete("/content/{$this->board->id}")->assertSessionHasNoErrors();
    $this->delete("/content/{$this->board->id}/forever")->assertSessionHasNoErrors();
    expect(DiscussionPost::query()->count())->toBe(0)->and(File::query()->count())->toBe(0);
});

it('starts a topic with files that others in the course can open', function (): void {
    $file = Coursework::upload($this->student, 'plan.pdf');
    $this->actingAs($this->student)->get("/discussions/{$this->board->id}/topics/create")->assertOk();
    $this->post("/discussions/{$this->board->id}/topics", ['title' => 'Which day?', 'body' => '<p>Sunday or Monday?</p>', 'fileIds' => [$file]])->assertSessionHasNoErrors();
    $thread = DiscussionThread::query()->sole();

    ($this->topic)($this->other, $thread->id)->assertInertia(fn ($page) => $page
        ->component('Communication::Topic')
        ->where('topic.title', 'Which day?')
        ->where('opening.files.0.name', 'plan.pdf')
        ->where('opening.canEdit', false)
        ->where('topic.isFollowed', false)
        ->where('replies', [])
        ->where('canModerate', false));
    expect($this->get("/files/{$file}")->status())->not->toBe(404)
        ->and(($this->topic)($this->student, $thread->id)->inertiaProps('topic.isFollowed'))->toBeTrue();

    $this->actingAs(User::factory()->createOne())->get("/files/{$file}")->assertNotFound();
    $this->get("/topics/{$thread->id}")->assertNotFound();
    $this->get("/discussions/{$this->board->id}")->assertNotFound();

    DiscussionPost::query()->update(['removed_at' => now()]);
    $this->actingAs($this->other)->get("/files/{$file}")->assertNotFound();
});

it('answers 404 for another kind of content', function (): void {
    $page = ContentItem::factory()->in(Campus::section($this->course))->createOne(['type' => 'page', 'title' => 'Notes']);

    $this->actingAs($this->teacher)->get("/discussions/{$page->id}")->assertNotFound();
});

it('lets only staff start topics where the teacher chose that', function (): void {
    $board = Talk::board($this->course, 'staff_threads');
    $form = ['title' => 'Hello', 'body' => '<p>Hi.</p>'];

    $this->actingAs($this->student)->get("/discussions/{$board->id}/topics/create")->assertForbidden();
    $this->post("/discussions/{$board->id}/topics", $form)->assertForbidden();
    $this->get("/discussions/{$board->id}")->assertInertia(fn ($page) => $page->where('canStart', false)->where('editUrl', null));
    $this->actingAs($this->teacher)->post("/discussions/{$board->id}/topics", $form)->assertSessionHasNoErrors();

    ($this->answer)($this->student, DiscussionThread::query()->sole())->assertSessionHasNoErrors();
});

it('answers the topic, or one reply with a quote', function (): void {
    $thread = Talk::thread($this->board, $this->student);
    ($this->answer)($this->teacher, $thread)->assertRedirect("/topics/{$thread->id}?page=1");
    $first = DiscussionPost::query()->replies()->sole();
    ($this->answer)($this->student, $thread, ['body' => '<p>Thanks!</p>', 'replyTo' => $first->id])->assertSessionHasNoErrors();

    ($this->topic)($this->other, $thread->id)->assertInertia(fn ($page) => $page
        ->where('pages.total', 2)
        ->where('replies.0.isTeacher', true)
        ->where('replies.0.replyTo', null)
        ->where('replies.1.replyTo.excerpt', 'Sunday.')
        ->where('replies.1.replyTo.author', resolve(UserDirectory::class)->findMany([$this->teacher->id])[$this->teacher->id]->name));

    expect($thread->refresh())->reply_count->toBe(2)->last_post_user_id->toBe($this->student->id);
    ($this->answer)($this->student, $thread, ['body' => ''])->assertSessionHasErrors('body');
    ($this->answer)($this->student, $thread, ['replyTo' => 999_999])->assertSessionHasErrors(['body' => __('discussions.reply_gone')]);
});

it('counts new posts of others until they are read', function (): void {
    $thread = Talk::thread($this->board, $this->student);
    Talk::thread($this->board, $this->student, ['title' => 'Unread']);
    Talk::reply(Talk::thread($this->board, $this->student), $this->student, attributes: ['deleted_at' => now()]);
    expect(($this->newPosts)($this->other))->toBe(3)->and(($this->newPosts)($this->student))->toBe(0);

    ($this->topic)($this->other, $thread->id);
    expect(($this->newPosts)($this->other))->toBe(2);

    $this->travel(1)->minutes();
    $reply = Talk::reply($thread, $this->teacher);
    $this->actingAs($this->other)->get("/discussions/{$this->board->id}")->assertInertia(fn ($page) => $page->where('topics.0.newPosts', 1)->where('topics.0.id', $thread->id));
    $this->get("/topics/{$thread->id}", ['Purpose' => 'prefetch']);
    ($this->topic)($this->other, $thread->id)->assertInertia(fn ($page) => $page->where('replies.0.isNew', true)->where('replies.0.id', $reply->id)->where('opening.isNew', false));
    ($this->topic)($this->other, $thread->id)->assertInertia(fn ($page) => $page->where('replies.0.isNew', false));

    $this->put("/discussions/{$this->board->id}/read")->assertRedirect("/discussions/{$this->board->id}");
    expect(($this->newPosts)($this->other))->toBe(0);

    $this->travel(1)->minutes();
    Talk::reply($thread, $this->teacher);
    expect(($this->newPosts)($this->other))->toBe(1);
    // Nobody is met by last month's posts.
    $this->travel(15)->days();
    expect(($this->newPosts)($this->other))->toBe(0);
});

it('opens a long topic where the person stopped reading', function (): void {
    $thread = Talk::thread($this->board, $this->student);

    foreach (range(1, 60) as $minute) {
        $replies[] = Talk::reply($thread, $this->teacher, attributes: ['created_at' => now()->addMinutes($minute)]);
    }

    $page = fn (string $query = ''): int => ($this->topic)($this->other, $thread->id, $query)->inertiaProps('pages.page');
    expect($page())->toBe(1)->and($page())->toBe(2)->and($page('?page=1'))->toBe(1)->and($page('?page=9'))->toBe(2);
    // Reading an old page again doesn't make the rest new.
    expect(DiscussionThreadState::query()->of($this->other->id, $thread->id)->sole()->last_read_at?->equalTo($replies[59]->created_at))->toBeTrue();
});

it('lets students correct their own posts for half an hour', function (): void {
    $thread = Talk::thread($this->board, $this->student);
    $opening = Talk::opening($thread);
    $reply = Talk::reply($thread, $this->other);
    $change = ['body' => '<p>Better words.</p>', 'title' => 'Better title', 'fileIds' => [Coursework::upload($this->student)]];

    $this->actingAs($this->student)->from('/back')->put("/posts/{$opening->id}", $change)->assertRedirect('/back')->assertSessionHasNoErrors();
    expect($opening->refresh())->body_text->toBe('Better words.')->edited_at->not->toBeNull()
        ->and($thread->refresh()->title)->toBe('Better title');
    $this->put("/posts/{$reply->id}", $change)->assertForbidden();
    // A reply has no title.
    $this->actingAs($this->other)->put("/posts/{$reply->id}", ['body' => '<p>Hm.</p>', 'title' => 'Mine now'])->assertSessionHasNoErrors();
    expect($thread->refresh()->title)->toBe('Better title');

    $this->travel(31)->minutes();
    $this->put("/posts/{$reply->id}", $change)->assertForbidden();
    $this->delete("/posts/{$reply->id}")->assertForbidden();
    $this->actingAs($this->teacher)->put("/posts/{$reply->id}", $change)->assertForbidden();
    $own = Talk::reply($thread, $this->teacher, attributes: ['created_at' => now()->subYear()]);
    $this->put("/posts/{$own->id}", ['body' => '<p>Fixed.</p>'])->assertSessionHasNoErrors();
});

it('deletes a post without a trace only when nobody would miss it', function (): void {
    $thread = Talk::thread($this->board, $this->student);
    $answered = Talk::reply($thread, $this->student);
    $answer = Talk::reply($thread, $this->other, $answered);
    $loose = Talk::reply($thread, $this->student);

    $this->actingAs($this->student)->delete("/posts/{$answered->id}")->assertForbidden();
    $this->delete("/posts/{$loose->id}")->assertSessionHasNoErrors();
    $this->delete("/posts/{$loose->id}")->assertNotFound();
    expect($thread->refresh()->reply_count)->toBe(2);

    $this->actingAs($this->teacher)->delete("/posts/{$answered->id}")->assertSessionHasNoErrors();
    $this->delete("/posts/{$answered->id}")->assertForbidden();
    ($this->topic)($this->other, $thread->id)->assertInertia(fn ($page) => $page
        ->has('replies', 2)
        ->where('replies.0.body', null)
        ->where('replies.1.id', $answer->id)
        ->where('replies.1.replyTo.excerpt', null));
    expect($thread->refresh()->reply_count)->toBe(1);
    ($this->answer)($this->other, $thread, ['replyTo' => $answered->id])->assertSessionHasErrors('body');
});

it('deletes the topic with its first post', function (): void {
    $thread = Talk::thread($this->board, $this->student);
    Talk::reply($thread, $this->other);

    $this->actingAs($this->student)->delete('/posts/'.Talk::opening($thread)->id)->assertForbidden();
    $this->actingAs($this->teacher)->delete('/posts/'.Talk::opening($thread)->id)->assertRedirect("/discussions/{$this->board->id}");

    $this->get("/topics/{$thread->id}")->assertNotFound();
    $this->get("/discussions/{$this->board->id}")->assertInertia(fn ($page) => $page->where('topics', []));
});

it('pins and locks topics, for teachers and assistants', function (): void {
    $first = Talk::thread($this->board, $this->student, ['title' => 'First']);
    $this->travel(1)->minutes();
    $second = Talk::thread($this->board, $this->student, ['title' => 'Second']);

    $this->actingAs($this->student)->put("/topics/{$first->id}/pin", ['pinned' => true])->assertForbidden();
    $this->actingAs($this->teacher)->put("/topics/{$first->id}/pin", ['pinned' => true]);
    $this->put("/topics/{$second->id}/lock", ['locked' => true]);
    $this->get("/discussions/{$this->board->id}")->assertInertia(fn ($page) => $page->where('topics.0.title', 'First')->where('topics.0.isPinned', true)->where('topics.1.isLocked', true));

    ($this->answer)($this->student, $second)->assertForbidden();
    $this->put('/posts/'.Talk::opening($second)->id, ['body' => '<p>Late.</p>'])->assertForbidden();
    ($this->answer)($this->teacher, $second)->assertSessionHasNoErrors();

    $this->put("/topics/{$first->id}/pin", ['pinned' => false]);
    $this->put("/topics/{$second->id}/lock", ['locked' => false]);
    expect($first->refresh()->pinned_at)->toBeNull()->and($second->refresh()->locked_at)->toBeNull();
});

it('only shows discussions to people who may not write', function (): void {
    $viewer = Campus::member($this->course, CourseRole::Viewer);
    $thread = Talk::thread($this->board, $this->student);

    ($this->topic)($viewer, $thread->id)->assertInertia(fn ($page) => $page->where('canReply', false));
    ($this->answer)($viewer, $thread)->assertForbidden();
});

it('hides hidden discussions from students', function (): void {
    $hidden = Talk::board($this->course, item: ['is_visible' => false, 'title' => 'Later']);
    $titles = fn (User $user): array => array_column($this->actingAs($user)->get("/courses/{$this->course->id}/discussions")->inertiaProps('boards'), 'title');

    expect($titles($this->teacher))->toBe(['Questions', 'Later'])->and($titles($this->student))->toBe(['Questions']);
    $this->get("/discussions/{$hidden->id}")->assertNotFound();
    $this->actingAs(User::factory()->createOne())->get("/courses/{$this->course->id}/discussions")->assertNotFound();
});

it('keeps the accounts of people who wrote something', function (): void {
    Talk::thread($this->board, $this->student);
    Talk::announcement($this->teacher, $this->course);
    $records = resolve(CommunicationRecords::class);

    expect(iterator_to_array(app()->tagged(KeepsAccounts::class)))->toContainEqual($records)
        ->and($records->hasRecordsOf($this->student->id))->toBeTrue()
        ->and($records->hasRecordsOf($this->teacher->id))->toBeTrue()
        ->and($records->hasRecordsOf($this->other->id))->toBeFalse();
});

it('answers with few queries, however much was written', function (string $path, int $queries): void {
    foreach (range(1, 30) as $ignored) {
        $thread = Talk::thread($this->board, Campus::member($this->course, CourseRole::Student));
        Talk::board($this->course);
    }

    foreach (range(1, 20) as $ignored) {
        Talk::reply($thread, Campus::member($this->course, CourseRole::Student), attributes: ['created_at' => now()->subMinute()]);
    }

    $path = str_replace(['{course}', '{board}', '{thread}'], [(string) $this->course->id, (string) $this->board->id, (string) $thread->id], $path);
    $this->actingAs($this->other)->get($path);

    $this->expectsDatabaseQueryCount($queries);
    $this->get($path)->assertOk();
})->with([
    // The course, the discussions and the new posts.
    'every discussion' => ['/courses/{course}/discussions', 3],
    // Four to open it, then the count, the topics, the new posts and the people.
    'one discussion' => ['/discussions/{board}', 8],
    // Five to open it, one to remember what was read, and ten for the posts with their files and people.
    'one topic' => ['/topics/{thread}', 16],
]);
