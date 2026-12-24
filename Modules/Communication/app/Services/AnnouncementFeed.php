<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Contracts\LatestAnnouncements;
use Modules\Communication\Data\AnnouncementData;
use Modules\Communication\Models\Announcement;
use Modules\Communication\Queries\AnnouncementQuery;
use Modules\Communication\ReadModels\ReaderPlaces;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;

/**
 * Everything announced to one person, from all their courses, their units and the university.
 */
final readonly class AnnouncementFeed implements LatestAnnouncements
{
    public const int PER_PAGE = 20;

    public function __construct(
        private ReaderPlaces $places,
        private DescribeAnnouncements $describe,
        private StaffAccess $staff,
    ) {}

    public function latest(int $userId, int $limit): array
    {
        $reader = $this->places->of($userId);
        $found = Announcement::query()->withReadBy($userId)->published()->addressedTo($reader)->inReadingOrder()->limit($limit)->get();

        return $this->describe->of($found, $reader->courseCodes);
    }

    /**
     * Also lists what the person could change without being its reader.
     *
     * @return array{rows: list<AnnouncementData>, total: int}
     */
    public function page(int $userId, int $page): array
    {
        $reader = $this->places->of($userId);
        $reach = $this->reach($userId);
        $query = Announcement::query()->published()->where(fn (AnnouncementQuery $any): AnnouncementQuery => $any
            ->where(fn (AnnouncementQuery $query): AnnouncementQuery => $query->addressedTo($reader))
            ->unless($reach->isNowhere(), fn (AnnouncementQuery $query): AnnouncementQuery => $query->orWhere(fn (AnnouncementQuery $query): AnnouncementQuery => $query->within($reach))));

        return [
            'total' => $query->count(),
            'rows' => $this->describe->of($query->withReadBy($userId)->inReadingOrder()->forPage($page, self::PER_PAGE)->get(), $reader->courseCodes),
        ];
    }

    /**
     * Drafts and planned announcements for units and the university that this person may change.
     *
     * @return list<AnnouncementData>
     */
    public function notPublished(int $userId): array
    {
        $reach = $this->reach($userId);

        return $reach->isNowhere()
            ? []
            : $this->describe->of(Announcement::query()->withReadBy($userId)->notPublished()->within($reach)->latest('id')->limit(self::PER_PAGE)->get());
    }

    private function reach(int $userId): Reach
    {
        return $this->staff->reach($userId, Ability::BroadcastAnnouncements);
    }
}
