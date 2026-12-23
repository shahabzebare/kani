<?php

declare(strict_types=1);

namespace Modules\Courses\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Courses\Services\YouTubeAddress;

final readonly class YouTubeVideo implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || resolve(YouTubeAddress::class)->parse($value) === null) {
            $fail('courses.not_youtube')->translate();
        }
    }
}
