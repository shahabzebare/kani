<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

final class ChosenStudentsData extends Data
{
    /**
     * @param  list<int>  $studentIds
     */
    public function __construct(public readonly array $studentIds) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'studentIds' => ['required', 'array', 'list', 'max:100'],
            'studentIds.*' => ['integer'],
        ];
    }
}
