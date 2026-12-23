<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

/**
 * Makes the HTML people write in an editor safe to store and show.
 *
 * Clean a text once, when it is saved. What comes out can be shown to anyone as it is.
 */
interface RichText
{
    /**
     * Keeps simple formatting, links and tables. Everything else is removed.
     *
     * @param  bool  $images  also keep images, but only those uploaded to this site
     * @return string|null null when nothing readable is left
     */
    public function clean(?string $html, bool $images = false): ?string;

    /**
     * The files shown as images in a cleaned text.
     *
     * @return list<string> file ids
     */
    public function imageIds(?string $html): array;
}
