<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Data\AccountFormData;
use Modules\Users\Enums\Ability;
use Modules\Users\Models\User;
use Modules\Users\Queries\UserQuery;

/**
 * Turns the account form into columns: cleans what was typed, then checks it. The checks run on the clean values, so
 * "٢٠٢٤" and "2024" count as the same number.
 */
final readonly class AccountColumns
{
    private const string NUMBER = 'regex:/^[A-Za-z0-9._\/-]{1,40}$/';

    public function __construct(
        private CurrentUser $me,
        private NormaliseText $normalise,
        private NormalisePhone $phone,
        private OrgTree $tree,
        private BuildSearchText $searchText,
    ) {}

    /**
     * @param  User|null  $account  the account being changed, or null for a new one
     * @return array<string, mixed>
     */
    public function from(AccountFormData $data, ?User $account = null): array
    {
        $studentNumber = $this->number($data->studentNumber);
        $staffNumber = $this->number($data->staffNumber);

        $fields = [
            'given_name' => $this->normalise->clean($data->givenName),
            'father_name' => $this->normalise->clean($data->fatherName),
            'grandfather_name' => $this->optional($data->grandfatherName),
            'family_name' => $this->optional($data->familyName),
            'given_name_latin' => $this->optional($data->givenNameLatin),
            'father_name_latin' => $this->optional($data->fatherNameLatin),
            'grandfather_name_latin' => $this->optional($data->grandfatherNameLatin),
            'family_name_latin' => $this->optional($data->familyNameLatin),
            'username' => $this->normalise->identifier($data->username ?? $studentNumber ?? $staffNumber ?? ''),
            'student_number' => $studentNumber,
            'staff_number' => $staffNumber,
            'email' => $data->email === null ? null : $this->normalise->identifier($data->email),
            'phone' => $this->phone->normalise($data->phone),
            'home_org_unit_id' => $data->homeOrgUnitId,
            'locale' => $data->locale?->value,
        ];

        $this->check($fields, $account);

        return [...$fields, 'name_search' => $this->searchText->from($fields)];
    }

    private function optional(?string $text): ?string
    {
        return $text === null ? null : $this->normalise->clean($text);
    }

    private function number(?string $text): ?string
    {
        return $text === null ? null : $this->normalise->westernDigits($this->normalise->clean($text));
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function check(array $fields, ?User $account): void
    {
        $unique = Rule::unique('users')->ignore($account?->id);

        $validator = Validator::make($fields, [
            ...array_fill_keys(UserQuery::NAME_COLUMNS, ['nullable', 'string', 'max:100']),
            'given_name' => ['required', 'string', 'max:100'],
            'father_name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'regex:/^[a-z0-9][a-z0-9._@-]{1,99}$/', $unique],
            'student_number' => ['nullable', self::NUMBER, $unique],
            'staff_number' => ['nullable', self::NUMBER, $unique],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($account?->id)->whereNull('anonymised_at')],
            'home_org_unit_id' => [Rule::in($this->units($account))],
        ], [
            'username.required' => __('users.username_needed'),
            'username.regex' => __('users.username_invalid'),
            'student_number.regex' => __('users.number_invalid'),
            'staff_number.regex' => __('users.number_invalid'),
            'username.unique' => __('users.taken.username'),
            'student_number.unique' => __('users.taken.number'),
            'staff_number.unique' => __('users.taken.number'),
            'email.unique' => __('users.taken.email'),
        ]);

        if ($validator->fails()) {
            $errors = [];

            foreach ($validator->errors()->toArray() as $column => $messages) {
                $errors[Str::camel($column)] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * The units the signed-in person may put the account in. It may also stay where it is.
     *
     * @return list<int>
     */
    private function units(?User $account): array
    {
        $reach = $this->me->reach(Ability::ManageUsers);

        return array_values(array_filter(
            array_keys($this->tree->units()),
            fn (int $id): bool => $id === $account?->home_org_unit_id || ($this->tree->units()[$id]['active'] && $reach->includes($id)),
        ));
    }
}
