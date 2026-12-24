<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

final class QuickGradesData extends Data
{
    /**
     * @param  list<QuickGradeData>  $rows
     */
    public function __construct(public readonly array $rows) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'rows' => ['required', 'array', 'list', 'max:100'],
            'rows.*.studentId' => ['required', 'integer', 'distinct'],
            'rows.*.version' => ['required', 'integer', 'min:0'],
            'rows.*.points' => ['nullable', 'string', 'max:20'],
        ];
    }
}
