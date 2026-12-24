<?php

declare(strict_types=1);

namespace Modules\Sis\Listeners;

use Modules\Sis\Actions\ForgetPerson;
use Modules\Users\Events\AccountAnonymised;
use Modules\Users\Events\AccountDeleted;

final readonly class ForgetErasedPerson
{
    public function __construct(private ForgetPerson $forget) {}

    public function handle(AccountAnonymised|AccountDeleted $event): void
    {
        $this->forget->handle($event->userId);
    }
}
