<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Core\Contracts\SearchText;
use Modules\Users\Models\User;
use Modules\Users\Queries\UserQuery;

/**
 * The content of users.name_search. Every Action that changes a name, number or contact saves it again.
 */
final readonly class BuildSearchText
{
    public function __construct(private SearchText $text) {}

    /**
     * @param  array<string, mixed>  $attributes  the account's columns after the change
     */
    public function from(array $attributes): string
    {
        $parts = [];

        foreach ([...UserQuery::NAME_COLUMNS, 'username', 'student_number', 'staff_number', 'email', 'phone'] as $column) {
            $value = $attributes[$column] ?? null;

            if (is_string($value)) {
                $parts[] = $value;
            }
        }

        return $this->text->fold(implode(' ', $parts));
    }

    public function of(User $user): string
    {
        return $this->from($user->getAttributes());
    }
}
