<?php

declare(strict_types=1);

namespace Modules\Reports\ReadModels;

use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Locale;
use Modules\Reports\Data\TermOptionData;

final readonly class Terms
{
    /**
     * Newest first, named in the reader's language.
     *
     * @return list<TermOptionData>
     */
    public function all(): array
    {
        $locale = Locale::from(app()->getLocale());
        $terms = [];

        /** @var object{id: int, name: string} $term */
        foreach (DB::table('academic_terms')->latest('starts_on')->orderByDesc('id')->get(['id', 'name']) as $term) {
            /** @var array<string, string> $names */
            $names = json_decode($term->name, true, flags: JSON_THROW_ON_ERROR);
            $terms[] = new TermOptionData($term->id, $locale->pick($names));
        }

        return $terms;
    }

    /**
     * The term of today, else the last one that started. 0 without any.
     */
    public function presentId(): int
    {
        $today = now(config()->string('kani.time_zone'))->toDateString();
        $id = DB::table('academic_terms')->where('starts_on', '<=', $today)->orderByRaw('ends_on >= ? DESC', [$today])->latest('starts_on')->orderByDesc('id')->value('id');

        return is_int($id) ? $id : 0;
    }
}
