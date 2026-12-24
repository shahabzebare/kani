<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

final class TypedMarksData extends Data
{
    /** A pasted column. The page sends a longer one in parts. */
    public const int MOST = 200;

    /**
     * @param  list<TypedMarkData>  $marks
     */
    public function __construct(public readonly array $marks) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'marks' => ['required', 'array', 'max:'.self::MOST],
            'marks.*.userId' => ['required', 'integer', 'distinct'],
            'marks.*.points' => ['nullable', 'string', 'max:20'],
            'marks.*.version' => ['required', 'integer', 'min:0'],
        ];
    }
}
