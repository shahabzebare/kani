<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Core\Enums\Locale;
use Modules\Users\Enums\NameFormat;
use Modules\Users\Models\User;

final readonly class FormatUserName
{
    /**
     * The name in the script of the reader's language, or in Arabic script when there is no Latin form.
     */
    public function full(User $user, ?Locale $locale = null): string
    {
        [$given, $father, $grandfather, $family] = $this->parts($user, $locale ?? Locale::from(app()->getLocale()));

        $shown = match (NameFormat::from(config()->string('kani.accounts.name_format'))) {
            NameFormat::Two => [$given, $father],
            NameFormat::Three => [$given, $father, $family ?? $grandfather],
            NameFormat::Full => [$given, $father, $grandfather, $family],
        };

        return implode(' ', array_filter($shown, fn (?string $part): bool => $part !== null && $part !== ''));
    }

    public function given(User $user): string
    {
        return (string) $this->parts($user, Locale::from(app()->getLocale()))[0];
    }

    public function initials(User $user): string
    {
        [$given, $father] = $this->parts($user, Locale::from(app()->getLocale()));

        return mb_substr((string) $given, 0, 1).mb_substr((string) $father, 0, 1);
    }

    /**
     * @return array{?string, ?string, ?string, ?string}
     */
    private function parts(User $user, Locale $locale): array
    {
        return $locale->direction() === 'ltr' && $user->given_name_latin !== null
            ? [$user->given_name_latin, $user->father_name_latin, $user->grandfather_name_latin, $user->family_name_latin]
            : [$user->given_name, $user->father_name, $user->grandfather_name, $user->family_name];
    }
}
