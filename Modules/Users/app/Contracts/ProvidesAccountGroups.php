<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

use Modules\Users\Data\AccountGroupData;

/**
 * A kind of group whose accounts staff can activate together, such as a course.
 *
 * Tag the implementation with this interface's name in the module's service provider, and link to the route
 * "admin.activations.create" with "group" and "groupId". Only people who may reset every password get there, so an
 * implementation checks no abilities.
 */
interface ProvidesAccountGroups
{
    /**
     * The value of "group" in the address, such as "course".
     */
    public function key(): string;

    public function find(int $id): ?AccountGroupData;
}
