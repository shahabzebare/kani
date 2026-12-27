<?php

declare(strict_types=1);

namespace Modules\Users\Services;

/**
 * Finds the unit that a cell of an uploaded file means.
 */
final readonly class UploadUnits
{
    /**
     * @var array<string, array<int, true>> the ids of open units by their code
     */
    private array $byCode;

    /**
     * @var array<string, array<int, true>> and by their names in every language
     */
    private array $byName;

    public function __construct(OrgTree $tree, private NormaliseText $normalise)
    {
        [$byCode, $byName] = [[], []];

        foreach ($tree->units() as $unit) {
            if ($unit['active']) {
                $byCode[$normalise->identifier($unit['code'])][$unit['id']] = true;

                foreach ($unit['name'] as $name) {
                    $byName[$normalise->forSearch($name)][$unit['id']] = true;
                }
            }
        }

        $this->byCode = $byCode;
        $this->byName = $byName;
    }

    /**
     * @return list<int> several when departments of different colleges have the same name
     */
    public function find(string $text): array
    {
        return array_keys($this->byCode[$this->normalise->identifier($text)] ?? $this->byName[$this->normalise->forSearch($text)] ?? []);
    }
}
