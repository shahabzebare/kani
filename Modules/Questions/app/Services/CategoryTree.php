<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Modules\Questions\Models\Category;

/**
 * The categories of one bank, read once.
 */
final readonly class CategoryTree
{
    /** The database has the same limit. */
    public const int DEEPEST = 6;

    /**
     * @param  array<int, Category>  $categories  keyed by id, in display order among siblings
     */
    private function __construct(private array $categories) {}

    public static function of(int $bankId): self
    {
        $categories = [];

        foreach (Category::query()->inBank($bankId)->withCounts()->orderBy('position')->orderBy('id')->get() as $category) {
            $categories[$category->id] = $category;
        }

        return new self($categories);
    }

    public function size(): int
    {
        return count($this->categories);
    }

    public function has(int $id): bool
    {
        return isset($this->categories[$id]);
    }

    public function depth(int $id): int
    {
        return $this->categories[$id]->depth;
    }

    /**
     * How many levels a category and everything below it take up.
     */
    public function height(int $id): int
    {
        return max($this->depth($id), ...array_map($this->depth(...), $this->idsUnder($id))) - $this->depth($id) + 1;
    }

    /**
     * A category and everything below it, each one above its children.
     *
     * @return list<int>
     */
    public function idsUnder(int $id): array
    {
        $ids = [$id];

        foreach ($this->childrenOf($id) as $child) {
            $ids = [...$ids, ...$this->idsUnder($child->id)];
        }

        return $ids;
    }

    /**
     * @return list<Category> the whole tree, each category above its children
     */
    public function inOrder(): array
    {
        $ordered = [];

        foreach ($this->childrenOf(null) as $top) {
            foreach ($this->idsUnder($top->id) as $id) {
                $ordered[] = $this->categories[$id];
            }
        }

        return $ordered;
    }

    public function hasSibling(?int $parentId, string $key, ?int $exceptId): bool
    {
        return array_any($this->childrenOf($parentId), fn (Category $category): bool => $category->name_key === $key && $category->id !== $exceptId);
    }

    /**
     * The category with this name key right below another, or at the top.
     */
    public function childNamed(?int $parentId, string $key): ?int
    {
        return array_find($this->childrenOf($parentId), fn (Category $category): bool => $category->name_key === $key)?->id;
    }

    /**
     * @return list<Category>
     */
    private function childrenOf(?int $parentId): array
    {
        return array_values(array_filter($this->categories, fn (Category $category): bool => $category->parent_id === $parentId));
    }
}
