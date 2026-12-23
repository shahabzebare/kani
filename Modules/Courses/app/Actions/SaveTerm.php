<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Data\TermFormData;
use Modules\Courses\Models\AcademicTerm;

final readonly class SaveTerm
{
    public function handle(TermFormData $form, ?AcademicTerm $term = null): AcademicTerm
    {
        $term ??= new AcademicTerm;
        $term->fill(['name' => $form->names(), 'starts_on' => $form->startsOn, 'ends_on' => $form->endsOn])->save();

        return $term;
    }
}
