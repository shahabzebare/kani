<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Modules\Sis\Models\Upload;
use Modules\Sis\Queries\UploadQuery;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * Whoever may add accounts may upload them. People see their own uploads, and those who manage the accounts of the whole
 * university see all. Only the person who uploaded a file decides about it, because it is checked against their rights.
 */
final readonly class UploadAccess
{
    public function __construct(private CurrentUser $me) {}

    public function authorize(): void
    {
        throw_if($this->me->reach(Ability::ManageUsers)->isNowhere(), AuthorizationException::class);
    }

    /**
     * The uploads that the signed-in person may see.
     */
    public function visible(): UploadQuery
    {
        $this->authorize();

        return Upload::query()->unless(
            $this->me->can(Ability::ManageUsers),
            fn (UploadQuery $uploads): UploadQuery => $uploads->where('uploaded_by', $this->me->id()),
        );
    }

    public function find(int $id): Upload
    {
        return $this->visible()->findOrFail($id);
    }

    public function own(int $id): Upload
    {
        $upload = $this->find($id);
        throw_unless($this->isOwn($upload), AuthorizationException::class);

        return $upload;
    }

    public function isOwn(Upload $upload): bool
    {
        return $upload->uploaded_by === $this->me->id();
    }
}
