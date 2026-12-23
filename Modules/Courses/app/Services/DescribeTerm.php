<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Core\Enums\Locale;
use Modules\Courses\Data\TermData;
use Modules\Courses\Models\AcademicTerm;

final readonly class DescribeTerm
{
    public function describe(AcademicTerm $term): TermData
    {
        return new TermData(
            id: $term->id,
            name: $this->name($term),
            names: $term->name,
            startsOn: $term->starts_on->toDateString(),
            endsOn: $term->ends_on->toDateString(),
            courseCount: $term->courses_count ?? 0,
        );
    }

    public function name(AcademicTerm $term): string
    {
        return Locale::from(app()->getLocale())->pick($term->name);
    }

    /**
     * Every term, newest first, for a select.
     *
     * @return list<TermData>
     */
    public function options(): array
    {
        return array_values(array_map($this->describe(...), AcademicTerm::query()->newestFirst()->get()->all()));
    }
}
