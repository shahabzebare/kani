<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Contracts\CourseContents;
use Modules\Courses\Data\ActivityDetailsData;
use Modules\Courses\Data\ActivityFactsData;
use Modules\Courses\Enums\ActivityGroup;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Events\ContentItemAdded;
use Modules\Courses\Models\ContentItem;
use Tests\Support\Campus;

/**
 * An activity of a module that Courses has never heard of.
 */
function pollActivity(): ActivityType
{
    return new class implements ActivityType
    {
        /** @var list<string> */
        public array $calls = [];

        public ?int $points = 5;

        public function key(): string
        {
            return 'poll';
        }

        public function group(): ActivityGroup
        {
            return ActivityGroup::Activity;
        }

        public function icon(): string
        {
            return 'message';
        }

        public function label(): string
        {
            return 'Poll';
        }

        public function description(): string
        {
            return 'Ask the class one question.';
        }

        public function facts(array $itemIds): array
        {
            return array_fill_keys($itemIds, new ActivityFactsData(points: $this->points));
        }

        public function url(int $itemId): string
        {
            return "/polls/{$itemId}";
        }

        public function editUrl(int $itemId): string
        {
            return "/polls/{$itemId}/edit";
        }

        public function createUrl(int $sectionId): string
        {
            return "/sections/{$sectionId}/polls/create";
        }

        public function duplicate(int $fromItemId, int $toItemId, array $fileIds): void
        {
            $this->calls[] = 'duplicate';
        }

        public function purge(array $itemIds): void
        {
            $this->calls[] = 'purge';
        }
    };
}

beforeEach(function (): void {
    $this->poll = pollActivity();
    $this->app->instance('poll', $this->poll);
    $this->app->tag('poll', ActivityType::class);
    DB::table('content_types')->insert(['key' => 'poll', 'module' => 'Polls']);

    $this->course = Campus::course();
    $this->section = Campus::section($this->course);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->actingAs($this->teacher);
    $this->contents = resolve(CourseContents::class);
    $this->id = $this->contents->add($this->section->id, 'poll', new ActivityDetailsData('Lunch?', '<p>Vote<script>x</script></p>'), $this->teacher->id);
});

it('puts an activity of another module on the course page', function (): void {
    $this->get("/courses/{$this->course->id}?mode=edit")->assertInertia(fn ($page) => $page
        ->where('sections.1.items.0.title', 'Lunch?')
        ->where('sections.1.items.0.url', "/polls/{$this->id}")
        ->where('sections.1.items.0.facts.points', 5)
        ->where('types', fn ($types): bool => $types->firstWhere('key', 'poll')['group'] === 'activity'
            && $types->firstWhere('key', 'poll')['description'] === 'Ask the class one question.'));

    expect($this->contents->findMany([$this->id, 999])[$this->id]->description)->toBe('<p>Vote</p>');
});

it('opens the form of the module that owns the type', function (): void {
    $this->get("/sections/{$this->section->id}/add/poll")->assertRedirect("/sections/{$this->section->id}/polls/create");
    $this->get("/sections/{$this->section->id}/add/nothing")->assertNotFound();
});

it('shows changed facts after a refresh', function (): void {
    $points = fn (): mixed => $this->get("/courses/{$this->course->id}")->inertiaProps('sections.1.items.0.facts.points');

    expect($points())->toEqual(5);

    $this->poll->points = 9;
    expect($points())->toEqual(5);

    $this->contents->refresh($this->id);
    expect($points())->toEqual(9);
});

it('lets the module copy and clean up its own data', function (): void {
    $this->from('/')->post("/content/{$this->id}/duplicate")->assertRedirect('/');
    $this->delete("/content/{$this->id}");
    $this->delete("/content/{$this->id}/forever");

    expect($this->poll->calls)->toBe(['duplicate', 'purge'])
        ->and(ContentItem::query()->pluck('title')->all())->toBe(['Lunch? (copy)']);
});

it('announces a new item', function (): void {
    Event::fake([ContentItemAdded::class]);

    $id = $this->contents->add($this->section->id, 'poll', new ActivityDetailsData('Dinner?'), $this->teacher->id);

    Event::assertDispatched(fn (ContentItemAdded $event): bool => $event->itemId === $id && $event->type === 'poll');
});

it('refuses a type nobody registered', function (): void {
    $this->contents->add($this->section->id, 'missing', new ActivityDetailsData('X'), $this->teacher->id);
})->throws(InvalidArgumentException::class);
