<?php

declare(strict_types=1);

namespace Modules\Sis\Upload;

use Illuminate\Container\Attributes\Scoped;
use Modules\Core\Enums\Locale;
use Modules\Sis\Enums\UploadField;
use Normalizer;

/**
 * Finds out from its title what a column holds.
 */
#[Scoped]
final class RecogniseColumns
{
    private const array SECRETS = [
        'password', 'pass', 'passwd', 'pwd', 'pin', 'temporary password', 'initial password', 'كلمة المرور', 'كلمة السر', 'الرقم السري', 'وشەی نهێنی', 'تێپەڕەوشە',
        'پەیڤا نهێنی', 'پەیڤا دەربازبوونێ', 'şîfre', 'peyva derbasbûnê',
    ];

    /** Letters that keyboards mix up, and the kinds of h and e at the end of a word. */
    private const array SAME_LETTERS = ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ی', 'ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ە' => 'ه', 'ھ' => 'ه', 'ı' => 'i'];

    /**
     * @var array<string, UploadField>|null
     */
    private ?array $fields = null;

    /**
     * What each column holds. When two columns have the same title, the first one counts.
     *
     * @param  list<string>  $headers
     * @return list<value-of<UploadField>|null>
     */
    public function fields(array $headers): array
    {
        $used = [];

        return array_map(function (string $header) use (&$used): ?string {
            $field = $this->fieldsByTitle()[$this->key($header)] ?? null;

            if ($field === null || isset($used[$field->value])) {
                return null;
            }

            $used[$field->value] = true;

            return $field->value;
        }, $headers);
    }

    /**
     * How many of these are titles that Kani knows.
     *
     * @param  list<string>  $cells
     */
    public function count(array $cells): int
    {
        return count(array_filter($this->fields($cells), is_string(...)));
    }

    public function isSecret(string $header): bool
    {
        return in_array($this->key($header), array_map($this->key(...), self::SECRETS), true);
    }

    /**
     * @return array<string, UploadField>
     */
    private function fieldsByTitle(): array
    {
        if ($this->fields !== null) {
            return $this->fields;
        }

        $fields = [];

        foreach (UploadField::cases() as $field) {
            $ours = array_map(fn (Locale $locale): string => __("sis.upload.field.{$field->value}", locale: $locale->value), Locale::cases());

            foreach ([$field->value, ...$ours, ...$field->titles()] as $title) {
                $fields[$this->key($title)] ??= $field;
            }
        }

        return $this->fields = $fields;
    }

    /**
     * Only the letters and digits, without accents: "Father's name" and "fathers_name" are the same title.
     */
    private function key(string $title): string
    {
        $letters = strtr(mb_strtolower((string) normalizer_normalize($title, Normalizer::FORM_KC)), self::SAME_LETTERS);

        return (string) preg_replace('/[^\p{L}\p{Nd}]+|\x{0640}/u', '', (string) normalizer_normalize($letters, Normalizer::FORM_KD));
    }
}
