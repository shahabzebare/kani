<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Actions\UpdateProfile;
use Modules\Users\Data\ProfileChangeData;
use Modules\Users\Models\User;
use Modules\Users\Services\FormatUserName;
use Modules\Users\Services\OrgUnitNames;

final readonly class ProfileController
{
    public function show(#[CurrentUser] User $user, FormatUserName $formatName, OrgUnitNames $unitNames): Response
    {
        return Inertia::render('Users::Profile', [
            'name' => $formatName->full($user),
            'username' => $user->username,
            'studentNumber' => $user->student_number,
            'staffNumber' => $user->staff_number,
            'unit' => $unitNames->of($user->home_org_unit_id),
            'email' => $user->email,
            'isEmailConfirmed' => $user->email_verified_at !== null,
            'phone' => $user->phone,
            'timezone' => $user->timezone,
            'siteTimezone' => config()->string('kani.time_zone'),
            'saveUrl' => route('profile.update'),
            'emailUrl' => route('profile.email'),
        ]);
    }

    public function update(#[CurrentUser] User $user, ProfileChangeData $data, UpdateProfile $updateProfile): RedirectResponse
    {
        $updateProfile->handle($user, $data);

        Inertia::flash('toast', __('users.saved'));

        return to_route('profile');
    }
}
