<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Container\Attributes\Tag;
use Modules\Notifications\Contracts\ProvidesNotificationTypes;
use Modules\Notifications\Data\NotificationTypeData;
use Modules\Notifications\Enums\Category;
use OutOfBoundsException;

/**
 * Every kind of notification that the modules declare.
 */
final readonly class Catalogue
{
    /**
     * @param  iterable<ProvidesNotificationTypes>  $modules
     */
    public function __construct(#[Tag(ProvidesNotificationTypes::class)] private iterable $modules) {}

    /**
     * @return array<string, NotificationTypeData> keyed by type key, in the order of the categories
     */
    public function all(): array
    {
        $types = [];

        foreach ($this->modules as $module) {
            foreach ($module->types() as $type) {
                $types[$type->key] = $type;
            }
        }

        $order = array_column(Category::cases(), 'name');
        uasort($types, fn (NotificationTypeData $a, NotificationTypeData $b): int => array_search($a->category->name, $order, true) <=> array_search($b->category->name, $order, true));

        return $types;
    }

    /**
     * Null for a type that a module no longer has. Its old notifications stay in people's lists.
     */
    public function find(string $key): ?NotificationTypeData
    {
        return $this->all()[$key] ?? null;
    }

    public function get(string $key): NotificationTypeData
    {
        return $this->find($key) ?? throw new OutOfBoundsException("No module declares the notification type {$key}.");
    }

    public function stillApplies(string $key, ?int $subjectId, int $userId): bool
    {
        foreach ($this->modules as $module) {
            if (array_any($module->types(), fn (NotificationTypeData $type): bool => $type->key === $key)) {
                return $module->stillApplies($key, $subjectId, $userId);
            }
        }

        return false;
    }
}
