<?php

declare(strict_types=1);

namespace Modules\Sis\Upload;

/**
 * Splits a name from one column into the parts that Kani keeps: a person's own name, the father's, the grandfather's
 * and the family's, in this order. Lists in Iraq write names this way.
 */
final readonly class FullName
{
    /** These belong to the word behind them: "عبد الله", "ابو بكر", "Abdul Rahman". */
    private const array BEFORE = ['عبد', 'عەبد', 'عەبدول', 'ابو', 'أبو', 'ئەبو', 'ام', 'أم', 'بن', 'abd', 'abdul', 'abdel', 'abdal', 'abu', 'abo', 'umm', 'bin', 'ibn', 'al', 'el'];

    /** And these to the word before them: "نور الدين", "Nur al-Din", "فتح الله". */
    private const array AFTER = ['الدين', 'الله', 'الدین', 'اللە', 'addin', 'aldin', 'al-din', 'eldin', 'el-din', 'ud-din', 'uddin', 'allah'];

    /**
     * @return array{string|null, string|null, string|null, string|null}
     */
    public function split(string $name): array
    {
        $parts = [];
        $joins = false;

        foreach (preg_split('/\s+/u', $name, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $plain = mb_strtolower($word);

            if ($parts !== [] && ($joins || in_array($plain, self::AFTER, true))) {
                $parts[] = array_pop($parts).' '.$word;
            } else {
                $parts[] = $word;
            }

            $joins = in_array($plain, self::BEFORE, true);
        }

        $family = implode(' ', array_slice($parts, 3));

        return [$parts[0] ?? null, $parts[1] ?? null, $parts[2] ?? null, $family === '' ? null : $family];
    }
}
