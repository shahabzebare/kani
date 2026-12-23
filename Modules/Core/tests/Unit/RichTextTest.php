<?php

declare(strict_types=1);

use Modules\Core\Contracts\RichText;

const IMAGE_ID = '0197a1b2-0000-7000-8000-000000000001';

it('keeps simple formatting and drops what could run', function (string $html, ?string $clean): void {
    expect(resolve(RichText::class)->clean($html))->toBe($clean);
})->with([
    'formatting' => ['<h2 dir="rtl">وانە</h2><p>One <strong>two</strong></p>', '<h2 dir="rtl">وانە</h2><p>One <strong>two</strong></p>'],
    'script' => ['<p onclick="x()">Hi<script>alert(1)</script></p>', '<p>Hi</p>'],
    'dangerous link' => ['<a href="javascript:alert(1)">Hi</a>', '<a rel="noopener noreferrer">Hi</a>'],
    'link' => ['<a href="https://example.org">Hi</a>', '<a href="https://example.org" rel="noopener noreferrer">Hi</a>'],
    'image where none is allowed' => ['<p>Hi<img src="/files/'.IMAGE_ID.'"></p>', '<p>Hi</p>'],
    'nothing to read' => ['<p>&nbsp;</p><p><br></p>', null],
]);

it('treats a missing text as empty', function (): void {
    expect(resolve(RichText::class)->clean(null))->toBeNull()
        ->and(resolve(RichText::class)->imageIds(null))->toBe([]);
});

it('keeps only images uploaded here', function (): void {
    $richText = resolve(RichText::class);
    $clean = $richText->clean('<p><img src="/files/'.IMAGE_ID.'" alt="Graph" onerror="x()"><img src="https://example.org/spy.gif"></p>', images: true);

    expect($clean)->toBe('<p><img src="/files/'.IMAGE_ID.'" alt="Graph" /></p>')
        ->and($richText->imageIds($clean))->toBe([IMAGE_ID]);
});
