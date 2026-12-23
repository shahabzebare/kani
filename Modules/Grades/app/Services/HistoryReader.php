<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Courses\Contracts\CourseContents;
use Modules\Grades\Data\HistoryChangeData;
use Modules\Grades\Data\HistoryFilterData;
use Modules\Grades\Data\HistoryLineData;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeEvent;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Queries\GradeEventQuery;
use Modules\Users\Contracts\UserDirectory;

/**
 * Reads the grade history for people.
 */
final readonly class HistoryReader
{
    public const int PER_PAGE = 50;

    /** Facts that say which thing changed, or that the page shows in another way. */
    private const array SILENT = ['status', 'released', 'copied_from'];

    public function __construct(
        private UserDirectory $users,
        private CourseContents $contents,
        private CategoryTree $names,
    ) {}

    /**
     * @param  int|null  $before  the last line of the page before
     * @return array{lines: list<HistoryLineData>, older: int|null} the newest first, and what to send for the next page
     */
    public function page(int $courseId, HistoryFilterData $filter, ?int $before = null, int $perPage = self::PER_PAGE): array
    {
        $events = GradeEvent::query()->inCourse($courseId)
            ->when($filter->student, fn (GradeEventQuery $query, int $id): GradeEventQuery => $query->where('user_id', $id))
            ->when($filter->column, fn (GradeEventQuery $query, int $id): GradeEventQuery => $query->where('grade_item_id', $id))
            ->when($filter->revised, fn (GradeEventQuery $query): GradeEventQuery => $query->revisions())
            ->when($before, fn (GradeEventQuery $query, int $id): GradeEventQuery => $query->before($id))
            ->orderByDesc('occurred_at')->orderByDesc('id')
            // One more tells whether there is another page.
            ->limit($perPage + 1)->get()->all();
        $shown = array_slice($events, 0, $perPage);

        return ['lines' => $this->describe($courseId, $shown), 'older' => count($events) > $perPage ? $shown[$perPage - 1]->id : null];
    }

    /**
     * @param  list<GradeEvent>  $events
     * @return list<HistoryLineData>
     */
    private function describe(int $courseId, array $events): array
    {
        if ($events === []) {
            return [];
        }

        $people = $this->users->findMany(array_values(array_unique(array_filter([
            ...array_map(fn (GradeEvent $event): ?int => $event->user_id, $events),
            ...array_map(fn (GradeEvent $event): ?int => $event->actor_id, $events),
        ], is_int(...)))));
        [$columns, $categories] = [$this->columns($courseId), $this->categories($courseId)];

        return array_map(function (GradeEvent $event) use ($people, $columns, $categories): HistoryLineData {
            $about = $event->new_value['category_id'] ?? $event->old_value['category_id'] ?? null;

            return new HistoryLineData(
                id: $event->id,
                at: $event->occurred_at,
                type: $event->event_type,
                student: $event->user_id === null ? null : $people[$event->user_id]->name ?? '',
                part: match (true) {
                    $event->grade_item_id !== null => $columns[$event->grade_item_id] ?? '',
                    is_int($about) => $categories[$about] ?? '',
                    default => null,
                },
                actor: $event->actor_id === null ? null : $people[$event->actor_id]->name ?? '',
                source: $event->source,
                reason: $event->reason,
                changes: $this->changes($event, $categories),
            );
        }, $events);
    }

    /**
     * @param  array<int, string>  $categories
     * @return list<HistoryChangeData>
     */
    private function changes(GradeEvent $event, array $categories): array
    {
        $old = $event->old_value ?? [];
        $new = $event->new_value ?? [];
        $changes = [];

        foreach (array_keys([...$old, ...$new]) as $field) {
            [$before, $after] = [$this->text($field, $old[$field] ?? null, $categories), $this->text($field, $new[$field] ?? null, $categories)];

            // The category that the line is about is the same on both sides.
            if ($before !== $after && ! in_array($field, self::SILENT, true) && ! ($field === 'category_id' && $event->grade_item_id === null)) {
                $changes[] = new HistoryChangeData($field, $before, $after);
            }
        }

        return $changes;
    }

    /**
     * @param  array<int, string>  $categories
     */
    private function text(string $field, mixed $value, array $categories): string|bool|null
    {
        return match (true) {
            is_bool($value) => $value,
            is_int($value) && in_array($field, ['category_id', 'parent_id'], true) => $categories[$value] ?? '',
            is_array($value) => $this->names->pick($this->translations($value)),
            // JSON may give a mark as a number or as text.
            is_numeric($value) && $field !== 'feedback' && $field !== 'code' => Decimal::short((string) $value),
            is_string($value) => $value,
            default => null,
        };
    }

    /**
     * @param  array<mixed>  $value
     * @return array<string, string>
     */
    private function translations(array $value): array
    {
        $names = [];

        foreach ($value as $language => $name) {
            if (is_string($language) && is_string($name)) {
                $names[$language] = $name;
            }
        }

        return $names;
    }

    /**
     * Removed ones too: the history is where people look for them.
     *
     * @return array<int, string> keyed by id
     */
    private function columns(int $courseId): array
    {
        $items = GradeItem::query()->where('course_id', $courseId)->get(['id', 'content_item_id', 'name']);
        $activities = $this->contents->findMany(array_values(array_filter($items->pluck('content_item_id')->all(), is_int(...))));
        $names = [];

        foreach ($items as $item) {
            $name = $item->name === null ? ($activities[$item->content_item_id ?? 0] ?? null)?->title : $this->names->pick($item->name);

            if ($name !== null) {
                $names[$item->id] = $name;
            }
        }

        return $names;
    }

    /**
     * @return array<int, string> keyed by id
     */
    private function categories(int $courseId): array
    {
        $names = [];

        foreach (GradeCategory::query()->where('course_id', $courseId)->get(['id', 'parent_id', 'name']) as $category) {
            $names[$category->id] = $this->names->name($category);
        }

        return $names;
    }
}
