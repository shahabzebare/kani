<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Core\Data\SyncChange;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Core\Enums\Locale;
use Modules\Core\Enums\SyncAction;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Courses\Data\SyncedTerm;
use Modules\Courses\Models\AcademicTerm;

/**
 * Creates and updates terms from the student system. A term that staff made is recognised by having the same dates.
 */
final readonly class SaveSyncedTerms
{
    /**
     * @param  list<SyncedTerm>  $terms
     */
    public function handle(array $terms): SyncResult
    {
        return DB::transaction(function () use ($terms): SyncResult {
            $changes = [];
            $problems = [];

            foreach ($terms as $term) {
                $names = $this->names($term);

                if ($names === [] || ! $this->isPeriod($term)) {
                    $problems[] = new SyncProblem(SyncProblemCode::RecordInvalid, $term->code, details: ['field' => $names === [] ? 'name' : 'dates']);

                    continue;
                }

                $existing = AcademicTerm::query()->where('sis_code', $term->code)->first()
                    ?? AcademicTerm::query()->whereNull('sis_code')->where('starts_on', $term->startsOn)->where('ends_on', $term->endsOn)->orderBy('id')->first();
                $change = $existing instanceof AcademicTerm ? $this->update($existing, $term, $names) : $this->create($term, $names);

                if ($change instanceof SyncChange) {
                    $changes[] = $change;
                }
            }

            return new SyncResult($changes, $problems);
        });
    }

    /**
     * @param  array<string, string>  $names
     */
    private function create(SyncedTerm $term, array $names): SyncChange
    {
        $new = AcademicTerm::query()->create(['sis_code' => $term->code, 'name' => $names, 'starts_on' => $term->startsOn, 'ends_on' => $term->endsOn]);

        return new SyncChange(SyncAction::Created, $new->id, $term->code);
    }

    /**
     * @param  array<string, string>  $names
     */
    private function update(AcademicTerm $existing, SyncedTerm $term, array $names): ?SyncChange
    {
        $old = [
            'sis_code' => $existing->sis_code,
            'name' => $existing->name,
            'starts_on' => $existing->starts_on->toDateString(),
            'ends_on' => $existing->ends_on->toDateString(),
        ];
        $new = [
            'sis_code' => $term->code,
            'name' => array_diff_assoc($names, $existing->name) === [] ? $existing->name : [...$existing->name, ...$names],
            'starts_on' => $term->startsOn,
            'ends_on' => $term->endsOn,
        ];
        $after = array_filter($new, fn (mixed $value, string $column): bool => $value !== $old[$column], ARRAY_FILTER_USE_BOTH);

        if ($after === []) {
            return null;
        }

        $existing->update($after);

        return new SyncChange($old['sis_code'] === null ? SyncAction::Adopted : SyncAction::Updated, $existing->id, $term->code, array_intersect_key($old, $after), $after);
    }

    /**
     * @return array<string, string>
     */
    private function names(SyncedTerm $term): array
    {
        $names = [];

        foreach (Locale::cases() as $locale) {
            $name = mb_substr(mb_trim($term->names[$locale->value] ?? ''), 0, 100);

            if ($name !== '') {
                $names[$locale->value] = $name;
            }
        }

        return $names;
    }

    private function isPeriod(SyncedTerm $term): bool
    {
        foreach ([$term->startsOn, $term->endsOn] as $day) {
            if (preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $day, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                return false;
            }
        }

        return $term->endsOn >= $term->startsOn;
    }
}
