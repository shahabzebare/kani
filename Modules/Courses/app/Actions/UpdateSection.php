<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Core\Contracts\RichText;
use Modules\Courses\Data\SectionFormData;
use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CourseStructure;

final readonly class UpdateSection
{
    public function __construct(
        private CourseStructure $structure,
        private RichText $richText,
    ) {}

    public function handle(CourseSection $section, SectionFormData $form): void
    {
        $this->structure->change($section->course_id, fn (): bool => $section->update([
            'title' => $form->title,
            'summary' => $this->richText->clean($form->summary),
            // The general section holds what everyone needs first, so it can't be hidden.
            'is_visible' => $form->isVisible || $section->isGeneral(),
        ]));
    }
}
