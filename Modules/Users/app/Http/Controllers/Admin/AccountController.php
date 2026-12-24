<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers\Admin;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Actions\CreateAccount;
use Modules\Users\Actions\DeleteAccount;
use Modules\Users\Actions\UpdateAccount;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Data\AccountFormData;
use Modules\Users\Data\AccountListRequestData;
use Modules\Users\Data\HeldRoleData;
use Modules\Users\Data\OrgUnitSummaryData;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\AccountAction;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Modules\Users\Services\AccountRules;
use Modules\Users\Services\PresentAccounts;
use Modules\Users\Services\StaffRoleRules;

final readonly class AccountController
{
    private const int PER_PAGE = 50;

    public function __construct(
        private CurrentUser $me,
        private OrgUnitDirectory $units,
        private AccountRules $rules,
        private PresentAccounts $present,
    ) {}

    public function index(AccountListRequestData $list): Response
    {
        $reach = $this->me->reach(Ability::ViewUsers);
        throw_if($reach->isNowhere(), AuthorizationException::class);

        $accounts = User::query()->within($reach)->filtered($list->filter)->matching((string) $list->search);

        if ($list->unit !== null) {
            $accounts->within(new Reach(false, $this->units->withDescendants($list->unit)));
        }

        $total = $accounts->count();
        $page = $accounts->with('staffRoles')->orderByName()->forPage($list->page, self::PER_PAGE)->get();

        return Inertia::render('Users::Admin/Accounts', [
            'accounts' => $page->map($this->present->row(...)),
            'total' => $total,
            'perPage' => self::PER_PAGE,
            'list' => $list,
            'units' => $this->units->options($reach),
            'createUrl' => $this->me->reach(Ability::ManageUsers)->isNowhere() ? null : route('admin.users.create'),
            'activationsUrl' => $this->me->can(Ability::ResetPasswords) ? route('admin.activations.index') : null,
        ]);
    }

    public function create(): Response
    {
        $reach = $this->me->reach(Ability::ManageUsers);
        throw_if($reach->isNowhere(), AuthorizationException::class);

        return Inertia::render('Users::Admin/AccountForm', [
            'account' => null,
            'isFromSis' => false,
            'units' => $this->units->options($reach),
            'saveUrl' => route('admin.users.store'),
            'cancelUrl' => route('admin.users.index'),
        ]);
    }

    public function store(AccountFormData $data, CreateAccount $createAccount): RedirectResponse
    {
        $new = $createAccount->handle($data);

        Inertia::flash($new->temporaryPassword === null
            ? ['toast' => __('users.link_sent')]
            : ['toast' => __('users.account_created'), 'temporaryPassword' => $new->temporaryPassword]);

        return to_route('admin.users.show', $new->id);
    }

    public function show(User $user, StaffRoleRules $roleRules): Response
    {
        $user->load(['staffRoles.assigner']);
        $this->rules->authorizeView($user);

        $assignable = array_flip($roleRules->assignableUnits());
        $units = $this->units->options(new Reach(everywhere: true));

        return Inertia::render('Users::Admin/Account', [
            'account' => [
                ...$this->present->row($user)->toArray(),
                'studentNumber' => $user->student_number,
                'staffNumber' => $user->staff_number,
                'phone' => $user->phone,
                'isEmailConfirmed' => $user->email_verified_at !== null,
                'statusReason' => $user->status_reason === User::CLOSED_BY_STUDENT_SYSTEM ? __('users.closed_by_sis') : $user->status_reason,
                'statusChangedAt' => $user->status_changed_at?->toIso8601String(),
                'lockedUntil' => $user->locked_until?->isFuture() === true ? $user->locked_until->toIso8601String() : null,
                'temporaryPasswordExpiresAt' => $user->temp_password_expires_at?->toIso8601String(),
                'createdAt' => $user->created_at->toIso8601String(),
                'roles' => $user->staffRoles->map(fn (StaffRoleAssignment $held): HeldRoleData => $this->present->role($held)),
            ],
            'actions' => $this->rules->allowed($user),
            'assignableRoles' => $roleRules->assignableRoles(),
            'assignableUnits' => array_values(array_filter($units, fn (OrgUnitSummaryData $unit): bool => isset($assignable[$unit->id]))),
            'accessUrl' => $this->me->can(Ability::CheckAccess) ? route('admin.users.access', $user->id) : null,
            'indexUrl' => route('admin.users.index'),
            'signInUrl' => route('login'),
        ]);
    }

    public function edit(User $user): Response
    {
        $this->rules->authorize($user, AccountAction::Edit);

        $home = $user->home_org_unit_id;
        $reach = $this->me->reach(Ability::ManageUsers);

        return Inertia::render('Users::Admin/AccountForm', [
            'account' => [
                'givenName' => $user->given_name,
                'fatherName' => $user->father_name,
                'grandfatherName' => $user->grandfather_name,
                'familyName' => $user->family_name,
                'givenNameLatin' => $user->given_name_latin,
                'fatherNameLatin' => $user->father_name_latin,
                'grandfatherNameLatin' => $user->grandfather_name_latin,
                'familyNameLatin' => $user->family_name_latin,
                'username' => $user->username,
                'studentNumber' => $user->student_number,
                'staffNumber' => $user->staff_number,
                'email' => $user->email,
                'phone' => $user->phone,
                'homeOrgUnitId' => $home,
                'locale' => $user->locale,
            ],
            'isFromSis' => $user->managed_by === AccountSource::Sis,
            'units' => $this->units->options($reach),
            'saveUrl' => route('admin.users.update', $user->id),
            'cancelUrl' => route('admin.users.show', $user->id),
        ]);
    }

    public function update(User $user, AccountFormData $data, UpdateAccount $updateAccount): RedirectResponse
    {
        $updateAccount->handle($user->id, $data);

        Inertia::flash('toast', __('users.saved'));

        return to_route('admin.users.show', $user->id);
    }

    public function destroy(User $user, DeleteAccount $deleteAccount): RedirectResponse
    {
        $deleteAccount->handle($user->id);

        Inertia::flash('toast', __('users.account_deleted'));

        return to_route('admin.users.index');
    }
}
