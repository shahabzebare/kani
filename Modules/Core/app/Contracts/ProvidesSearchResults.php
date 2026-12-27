<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

use Modules\Core\Data\SearchGroupData;

/**
 * Finds something for the search box in the frame of every page.
 *
 * Tag the implementation with this interface's name in the module's service provider. It runs while a person types, so
 * it costs a few indexed queries at most. Return only what this person may open already: a title or a name in the list
 * tells them that it exists.
 */
interface ProvidesSearchResults
{
    /**
     * Groups with the same key are joined, in module order. An item whose key was found before is left out.
     *
     * @param  string  $text  has at least two letters or digits, and at most 100 characters
     * @param  int  $limit  how many items a group shows, the best ones first
     * @return list<SearchGroupData>
     */
    public function find(string $text, int $limit): array;
}
