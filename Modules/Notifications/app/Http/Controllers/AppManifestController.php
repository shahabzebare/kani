<?php

declare(strict_types=1);

namespace Modules\Notifications\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Core\Enums\Locale;

/**
 * Lets people put Kani on their home screen. iPhones allow push messages only from there.
 */
final readonly class AppManifestController
{
    public function __invoke(): JsonResponse
    {
        $locale = Locale::from(app()->getLocale());

        return new JsonResponse([
            'id' => '/',
            'name' => config()->string('kani.university.name'),
            'short_name' => 'Kani',
            'lang' => $locale->htmlLang(),
            'dir' => $locale->direction(),
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#FAF7F0',
            'theme_color' => '#26326B',
            'icons' => [
                ['src' => '/icons/kani-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => '/icons/kani-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => '/icons/kani-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], headers: ['Content-Type' => 'application/manifest+json']);
    }
}
