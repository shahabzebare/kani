<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Courses\Database\Factories\ContentLinkFactory;
use Modules\Courses\Enums\LinkTarget;
use Modules\Courses\Queries\ContentLinkQuery;

/**
 * @property-read int $id the content item's id
 * @property-read string $url
 * @property-read LinkTarget $open_in
 *
 * @method static ContentLinkQuery query()
 */
#[UseEloquentBuilder(ContentLinkQuery::class)]
#[UseFactory(ContentLinkFactory::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class ContentLink extends Model
{
    /** @use HasFactory<ContentLinkFactory> */
    use HasFactory;

    /**
     * "example.org" for "https://www.example.org/page".
     */
    public function host(): string
    {
        return (string) preg_replace('/^www\./', '', (string) parse_url($this->url, PHP_URL_HOST));
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['open_in' => LinkTarget::class];
    }
}
