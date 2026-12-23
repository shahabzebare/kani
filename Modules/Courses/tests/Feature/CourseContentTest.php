<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Courses\Actions\SaveVideo;
use Modules\Courses\Data\ActivityDetailsData;
use Modules\Courses\Data\VideoFormData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Events\RecycleBinChanged;
use Modules\Courses\Jobs\RunEmptyOldBins;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\ContentItemFile;
use Modules\Courses\Models\ContentLink;
use Modules\Courses\Models\ContentPage;
use Modules\Courses\Models\ContentVideo;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseSection;
use Modules\Files\Models\File;
use Tests\Support\Campus;
use Tests\Support\Uploads;

beforeEach(function (): void {
    Storage::fake('local');
    $this->course = Campus::course();
    $this->general = CourseSection::query()->sole();
    $this->one = Campus::section($this->course, ['title' => 'One']);
    $this->two = Campus::section($this->course, ['title' => 'Two']);
    $this->teacher = Campus::member($this->course, CourseRole::Teacher);
    $this->student = Campus::member($this->course, CourseRole::Student);
    $this->actingAs($this->teacher)->from('/back');
});

/**
 * The course as "section: item, item", in order.
 */
function outline(Course $course): array
{
    $sections = CourseSection::query()->ofCourse($course->id)->get();

    return $sections->mapWithKeys(fn (CourseSection $section): array => [
        "{$section->position} {$section->title}" => ContentItem::query()->notDeleted()->where('section_id', $section->id)->orderBy('position')->pluck('title')->all(),
    ])->all();
}

function item(CourseSection $section, string $title): ContentItem
{
    $item = ContentItem::factory()->in($section)->createOne(['title' => $title]);
    ContentPage::factory()->createOne(['id' => $item->id]);

    return $item->refresh();
}

function uploaded(string $name = 'Lecture 1.pdf'): string
{
    return test()->postJson('/files', ['file' => Uploads::make($name, "%PDF-1.4\n{$name}")])->assertCreated()->json('id');
}

it('adds, names, hides and highlights sections', function (): void {
    $this->post("/courses/{$this->course->id}/sections")->assertRedirect('/back');
    $section = CourseSection::query()->latest('id')->firstOrFail();
    $this->put("/sections/{$section->id}", ['title' => 'Three', 'summary' => '<p>Hi<script>x</script></p>', 'isVisible' => true]);
    $this->put("/sections/{$section->id}/visible", ['visible' => false]);
    $this->put("/sections/{$section->id}/highlighted", ['highlighted' => true]);

    expect($section->refresh()->only('position', 'title', 'summary', 'is_visible'))->toBe(['position' => 3, 'title' => 'Three', 'summary' => '<p>Hi</p>', 'is_visible' => false])
        ->and($this->course->refresh()->highlighted_section_id)->toBe($section->id);

    $this->put("/sections/{$section->id}/highlighted", ['highlighted' => false]);
    expect($this->course->refresh()->highlighted_section_id)->toBeNull();
});

it('moves sections and always keeps the general one first', function (): void {
    $this->put("/sections/{$this->two->id}/position", ['position' => 0]);
    expect(array_keys(outline($this->course)))->toBe(['0 ', '1 Two', '2 One']);

    $this->put("/sections/{$this->general->id}/position", ['position' => 2]);
    $this->put("/sections/{$this->general->id}/visible", ['visible' => false]);
    expect(array_keys(outline($this->course)))->toBe(['0 ', '1 Two', '2 One'])
        ->and($this->general->refresh()->is_visible)->toBeTrue();

    $this->delete("/sections/{$this->general->id}")->assertSessionHasErrors('section');
});

it('moves items inside a section and to another one', function (): void {
    $a = item($this->one, 'A');
    item($this->one, 'B');
    item($this->two, 'C');

    $this->put("/content/{$a->id}/position", ['sectionId' => $this->one->id, 'position' => 1])->assertRedirect('/back');
    expect(outline($this->course))->toBe(['0 ' => [], '1 One' => ['B', 'A'], '2 Two' => ['C']]);

    $this->put("/content/{$a->id}/position", ['sectionId' => $this->two->id, 'position' => 0]);
    expect(outline($this->course))->toBe(['0 ' => [], '1 One' => ['B'], '2 Two' => ['A', 'C']]);

    $elsewhere = Campus::section(Campus::course());
    $this->put("/content/{$a->id}/position", ['sectionId' => $elsewhere->id, 'position' => 0])->assertNotFound();
});

it('makes the cached course page out of date with every change', function (): void {
    $a = item($this->one, 'A');
    $before = $this->course->refresh()->structure_version;
    $this->put("/content/{$a->id}/visible", ['visible' => false]);

    expect($this->course->refresh()->structure_version)->toBe($before + 1)
        ->and($a->refresh()->is_visible)->toBeFalse();
});

it('puts a section with everything in it in the bin and back', function (): void {
    item($this->one, 'A');
    $b = item($this->one, 'B');
    $this->put("/content/{$b->id}/position", ['sectionId' => $this->one->id, 'position' => 0]);
    $this->put("/sections/{$this->one->id}/highlighted", ['highlighted' => true]);

    $this->delete("/sections/{$this->one->id}")->assertRedirect('/back');
    expect(outline($this->course))->toBe(['0 ' => [], '1 Two' => []])
        ->and($this->course->refresh()->highlighted_section_id)->toBeNull();

    $this->get("/courses/{$this->course->id}/bin")->assertInertia(fn ($page) => $page
        ->component('Courses::RecycleBin')
        ->has('entries', 1)
        ->where('entries.0.isSection', true)
        ->where('entries.0.itemCount', 2));

    // Its items only come back with it.
    $this->post("/content/{$b->id}/restore")->assertNotFound();

    $this->post("/sections/{$this->one->id}/restore");
    expect(outline($this->course))->toBe(['0 ' => [], '1 Two' => [], '2 One' => ['B', 'A']]);
});

it('restores an item to its section, or to the general one when that is gone', function (): void {
    $a = item($this->one, 'A');
    $b = item($this->one, 'B');
    $this->delete("/content/{$a->id}");
    $this->post("/content/{$a->id}/restore");
    expect(outline($this->course)['1 One'])->toBe(['B', 'A']);

    $this->delete("/content/{$b->id}");
    $this->delete("/sections/{$this->one->id}");
    $this->get("/courses/{$this->course->id}/bin")->assertInertia(fn ($page) => $page->has('entries', 2));
    $this->post("/content/{$b->id}/restore");
    expect(outline($this->course)['0 '])->toBe(['B']);
});

it('deletes a section for good', function (): void {
    item($this->one, 'A');
    $this->delete("/sections/{$this->one->id}");
    $this->delete("/sections/{$this->one->id}/forever");

    expect(ContentItem::query()->count())->toBe(0)->and(CourseSection::query()->count())->toBe(2);
});

it('empties old bins', function (): void {
    $this->post("/sections/{$this->one->id}/files", ['fileIds' => [uploaded()]]);
    $kept = item($this->two, 'Kept');
    $this->delete('/content/'.ContentItem::query()->where('type', 'file')->sole()->id);
    $this->delete("/sections/{$this->one->id}");
    $this->travel(6)->days();
    $this->delete("/content/{$kept->id}");
    $this->travel(2)->days();

    dispatch_sync(new RunEmptyOldBins);

    expect(ContentItem::query()->pluck('title')->all())->toBe(['Kept'])
        ->and(CourseSection::query()->count())->toBe(2)
        ->and(File::query()->count())->toBe(0);
});

it('empties the bin when only single items are in it', function (): void {
    $a = item($this->one, 'A');
    $this->delete("/content/{$a->id}");
    $this->travel(8)->days();

    dispatch_sync(new RunEmptyOldBins);

    expect(ContentItem::query()->count())->toBe(0);
});

it('writes a page with an uploaded image and cleans up replaced images', function (): void {
    $image = $this->postJson('/files', ['file' => Uploads::make('graph.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='))])->assertCreated()->json('id');
    $details = ['title' => 'Notes', 'description' => null, 'showDescription' => false, 'isVisible' => true];

    $this->get("/sections/{$this->one->id}/pages/create")->assertInertia(fn ($page) => $page->component('Courses::PageForm')->where('item', null));
    $this->post("/sections/{$this->one->id}/pages", ['details' => $details, 'body' => "<p>Look</p><img src=\"/files/{$image}\" alt=\"G\">"])
        ->assertRedirect("/courses/{$this->course->id}?mode=edit");
    $item = ContentItem::query()->sole();

    $this->actingAs($this->student)->get("/files/{$image}")->assertOk();
    $this->get("/content/pages/{$item->id}")->assertInertia(fn ($page) => $page
        ->component('Courses::PageItem')
        ->where('editUrl', null)
        ->where('body', "<p>Look</p><img src=\"/files/{$image}\" alt=\"G\" />"));
    $this->get("/content/pages/{$item->id}/edit")->assertForbidden();

    $this->actingAs($this->teacher)->get("/content/pages/{$item->id}/edit")->assertInertia(fn ($page) => $page->where('item.title', 'Notes'));
    $this->put("/content/pages/{$item->id}", ['details' => [...$details, 'title' => 'New'], 'body' => '<p>Only text</p>', 'showLastModified' => false]);

    expect($item->refresh()->title)->toBe('New')
        ->and(ContentPage::query()->sole()->only('body', 'show_last_modified'))->toBe(['body' => '<p>Only text</p>', 'show_last_modified' => false])
        ->and(File::query()->count())->toBe(0);
});

it('refuses an empty page', function (): void {
    $this->post("/sections/{$this->one->id}/pages", ['details' => ['title' => 'Notes'], 'body' => '<p></p>'])->assertSessionHasErrors('body');
    $this->post("/sections/{$this->one->id}/pages", ['details' => ['title' => ''], 'body' => '<p>x</p>'])->assertSessionHasErrors('details.title');
});

it('adds several files at once, each under its own name', function (): void {
    $this->get("/sections/{$this->one->id}/files/create")->assertInertia(fn ($page) => $page->component('Courses::FileForm')->has('maxBytes'));
    $this->post("/sections/{$this->one->id}/files", ['fileIds' => [uploaded('Lecture 1.pdf'), uploaded('Lecture 2.pdf')]])->assertSessionHasNoErrors();

    expect(outline($this->course)['1 One'])->toBe(['Lecture 1', 'Lecture 2']);

    $this->get("/courses/{$this->course->id}")->assertInertia(fn ($page) => $page
        ->where('sections.1.items.0.facts.fileType', 'PDF')
        ->where('sections.1.items.0.facts.sizeBytes', 22));
});

it('names and replaces a single file', function (): void {
    $this->post("/sections/{$this->one->id}/files", ['fileIds' => [uploaded()], 'details' => ['title' => 'Slides', 'isVisible' => false]]);
    $item = ContentItem::query()->sole();
    expect($item->only('title', 'is_visible'))->toBe(['title' => 'Slides', 'is_visible' => false]);

    $this->get("/content/files/{$item->id}/edit")->assertInertia(fn ($page) => $page->where('file.name', 'Lecture 1.pdf'));
    $this->put("/content/files/{$item->id}", ['fileId' => uploaded('New.pdf'), 'details' => ['title' => 'Slides', 'isVisible' => true]])->assertSessionHasNoErrors();

    $this->get("/content/files/{$item->id}")->assertInertia(fn ($page) => $page->component('Courses::FileItem')->where('file.name', 'New.pdf')->where('editUrl', "/content/files/{$item->id}/edit"));
    expect(File::query()->count())->toBe(1);

    $this->post("/sections/{$this->one->id}/files", ['fileIds' => ['0197a1b2-0000-7000-8000-000000000001']])->assertSessionHasErrors('files');
});

it('adds a link and goes straight to it', function (): void {
    $this->get("/sections/{$this->one->id}/links/create")->assertInertia(fn ($page) => $page->component('Courses::LinkForm'));
    $this->post("/sections/{$this->one->id}/links", ['details' => ['title' => 'Site'], 'url' => 'example.org/a'])->assertSessionHasNoErrors();
    $item = ContentItem::query()->sole();

    $this->get("/content/links/{$item->id}/edit")->assertInertia(fn ($page) => $page->where('url', 'https://example.org/a')->where('openIn', 'new_tab'));
    $this->put("/content/links/{$item->id}", ['details' => ['title' => 'Site 2'], 'url' => 'http://example.org/b', 'openIn' => 'same_tab'])->assertSessionHasNoErrors();
    $this->actingAs($this->student)->get("/content/links/{$item->id}")->assertRedirect('http://example.org/b');

    $this->actingAs($this->teacher)->post("/sections/{$this->one->id}/links", ['details' => ['title' => 'Bad'], 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
    $this->post("/sections/{$this->one->id}/links", ['details' => ['title' => 'None'], 'url' => ''])->assertSessionHasErrors('url');
});

it('adds a YouTube video', function (): void {
    $this->get("/sections/{$this->one->id}/videos/create")->assertInertia(fn ($page) => $page->component('Courses::VideoForm'));
    $this->post("/sections/{$this->one->id}/videos", ['details' => ['title' => 'Talk'], 'url' => 'https://youtu.be/dQw4w9WgXcQ?t=1m5s'])->assertSessionHasNoErrors();
    $item = ContentItem::query()->sole();

    $this->get("/content/videos/{$item->id}")->assertInertia(fn ($page) => $page->component('Courses::VideoItem')->where('videoId', 'dQw4w9WgXcQ')->where('startSeconds', 65));
    $this->get("/content/videos/{$item->id}/edit")->assertInertia(fn ($page) => $page->where('url', 'https://youtu.be/dQw4w9WgXcQ?t=1m5s'));
    $this->put("/content/videos/{$item->id}", ['details' => ['title' => 'Talk 2'], 'url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa'])->assertSessionHasNoErrors();

    expect(ContentVideo::query()->sole()->provider_video_id)->toBe('aaaaaaaaaaa');
    $this->post("/sections/{$this->one->id}/videos", ['details' => ['title' => 'Bad'], 'url' => 'https://example.org'])->assertSessionHasErrors('url');
    $this->get("/content/pages/{$item->id}")->assertNotFound();
});

it('copies every type below the original, hidden, with files of its own', function (): void {
    $this->post("/sections/{$this->one->id}/files", ['fileIds' => [uploaded()]]);
    $this->post("/sections/{$this->one->id}/links", ['details' => ['title' => 'Link', 'description' => '<p>About</p>'], 'url' => 'https://example.org']);
    $this->post("/sections/{$this->one->id}/videos", ['details' => ['title' => 'Video'], 'url' => 'https://youtu.be/dQw4w9WgXcQ']);
    item($this->one, 'Page');

    foreach (ContentItem::query()->get() as $item) {
        $this->post("/content/{$item->id}/duplicate")->assertRedirect('/back');
    }

    expect(outline($this->course)['1 One'])->toBe(['Lecture 1', 'Lecture 1 (copy)', 'Link', 'Link (copy)', 'Video', 'Video (copy)', 'Page', 'Page (copy)'])
        ->and(ContentItem::query()->where('is_visible', false)->count())->toBe(4)
        ->and(ContentItemFile::query()->distinct()->count('file_id'))->toBe(2)
        ->and(ContentLink::query()->count())->toBe(2)
        ->and(ContentVideo::query()->count())->toBe(2)
        ->and(ContentPage::query()->count())->toBe(2);

    $this->get("/courses/{$this->course->id}")->assertInertia(fn ($page) => $page->where('sections.1.items.4.url', '/content/videos/'.ContentItem::query()->where('title', 'Video')->sole()->id));
    $this->get("/sections/{$this->one->id}/add/video")->assertRedirect("/sections/{$this->one->id}/videos/create");
    $this->get("/sections/{$this->one->id}/add/link")->assertRedirect("/sections/{$this->one->id}/links/create");
    $this->get("/sections/{$this->one->id}/add/file")->assertRedirect("/sections/{$this->one->id}/files/create");
    $this->get("/sections/{$this->one->id}/add/page")->assertRedirect("/sections/{$this->one->id}/pages/create");

    $this->delete("/sections/{$this->one->id}");
    $this->delete("/sections/{$this->one->id}/forever");
    expect(ContentVideo::query()->count() + ContentLink::query()->count() + ContentPage::query()->count() + File::query()->count())->toBe(0);
});

it('tells the other modules when the bin changes', function (): void {
    $item = item($this->one, 'A');
    Event::fake([RecycleBinChanged::class]);

    $this->delete("/content/{$item->id}");
    $this->post("/content/{$item->id}/restore");
    $this->delete("/sections/{$this->one->id}");
    $this->post("/sections/{$this->one->id}/restore");

    Event::assertDispatchedTimes(RecycleBinChanged::class, 4);
    Event::assertDispatched(fn (RecycleBinChanged $event): bool => $event->courseId === $this->course->id);
});

it('refuses a video address that slipped past the form', function (): void {
    resolve(SaveVideo::class)->handle(new VideoFormData(new ActivityDetailsData('Talk'), 'https://example.org'), $this->teacher->id, $this->one->id);
})->throws(ValidationException::class);

it('lets only people who may edit change content', function (string $method, string $path): void {
    $item = item($this->one, 'A');
    $path = strtr($path, ['{section}' => $this->one->id, '{item}' => $item->id, '{course}' => $this->course->id]);

    $this->actingAs($this->student)->json($method, $path, ['sectionId' => $this->one->id, 'position' => 0, 'title' => 'x'])->assertForbidden();
})->with([
    ['POST', '/courses/{course}/sections'],
    ['PUT', '/sections/{section}'],
    ['DELETE', '/sections/{section}'],
    ['GET', '/sections/{section}/add/page'],
    ['GET', '/sections/{section}/pages/create'],
    ['PUT', '/content/{item}/position'],
    ['PUT', '/content/{item}/visible'],
    ['DELETE', '/content/{item}'],
    ['GET', '/courses/{course}/bin'],
]);
