<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Contracts\DeviceNames;

/**
 * Names the browser and system well enough for a person to recognise their own phone in a list.
 */
final readonly class DescribeDevice implements DeviceNames
{
    /** The first match wins: most browsers also claim to be Chrome and Safari. */
    private const array BROWSERS = [
        'Edg' => 'Edge',
        'OPR/' => 'Opera',
        'SamsungBrowser' => 'Samsung Internet',
        'Firefox' => 'Firefox',
        'FxiOS' => 'Firefox',
        'CriOS' => 'Chrome',
        'Chrome' => 'Chrome',
        'Safari' => 'Safari',
    ];

    private const array SYSTEMS = [
        'iPhone' => 'iPhone',
        'iPad' => 'iPad',
        'Android' => 'Android',
        'Windows' => 'Windows',
        'Macintosh' => 'Mac',
        'CrOS' => 'ChromeOS',
        'Linux' => 'Linux',
    ];

    public function of(string $userAgent): ?string
    {
        $parts = array_filter([$this->browser($userAgent), $this->system($userAgent)]);

        return $parts === [] ? null : implode(' · ', $parts);
    }

    public function browser(string $userAgent): ?string
    {
        return $this->firstMatch($userAgent, self::BROWSERS);
    }

    public function system(string $userAgent): ?string
    {
        return $this->firstMatch($userAgent, self::SYSTEMS);
    }

    /**
     * @param  array<string, string>  $names
     */
    private function firstMatch(string $userAgent, array $names): ?string
    {
        return array_find($names, fn (string $name, string $token): bool => str_contains($userAgent, $token));
    }
}
