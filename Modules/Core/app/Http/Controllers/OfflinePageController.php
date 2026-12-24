<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Response;
use Modules\Core\Enums\Locale;

/**
 * The one page that public/sw.js keeps on a device. It is the same for everybody and holds every language, because the
 * server can't be asked when it shows.
 */
final readonly class OfflinePageController
{
    public function __invoke(): Response
    {
        return response()->view('offline', ['locales' => Locale::cases()]);
    }
}
