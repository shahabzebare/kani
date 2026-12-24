<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Modules\Core\Enums\Locale;
use Modules\Users\Database\Factories\UserFactory;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Queries\UserQuery;

/**
 * @property-read int $id
 * @property-read string $username
 * @property-read string|null $password
 * @property-read bool $must_change_password
 * @property-read CarbonImmutable|null $temp_password_expires_at
 * @property-read CarbonImmutable|null $password_changed_at
 * @property-read string $given_name
 * @property-read string|null $father_name
 * @property-read string|null $grandfather_name
 * @property-read string|null $family_name
 * @property-read string|null $given_name_latin
 * @property-read string|null $father_name_latin
 * @property-read string|null $grandfather_name_latin
 * @property-read string|null $family_name_latin
 * @property-read string $name_search
 * @property-read string|null $student_number
 * @property-read string|null $staff_number
 * @property-read string|null $sis_person_id
 * @property-read string|null $email
 * @property-read CarbonImmutable|null $email_verified_at
 * @property-read string|null $phone
 * @property-read CarbonImmutable|null $phone_verified_at
 * @property-read int|null $home_org_unit_id
 * @property-read AccountSource $managed_by
 * @property-read AccountStatus $status
 * @property-read string|null $status_reason
 * @property-read CarbonImmutable|null $status_changed_at
 * @property-read CarbonImmutable|null $locked_until
 * @property-read bool $lockout_exempt
 * @property-read Locale|null $locale
 * @property-read string|null $timezone
 * @property-read array<string, mixed> $preferences
 * @property-read CarbonImmutable|null $last_login_at
 * @property-read CarbonImmutable|null $last_seen_at
 * @property-read CarbonImmutable|null $anonymised_at
 * @property-read CarbonImmutable $created_at
 * @property-read CarbonImmutable $updated_at
 * @property-read Collection<int, StaffRoleAssignment> $staffRoles
 *
 * @method static UserQuery query()
 */
#[Hidden(['password', 'remember_token'])]
#[UseEloquentBuilder(UserQuery::class)]
#[UseFactory(UserFactory::class)]
final class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /** The status reason of an account that the student system closed. Only that system reopens such an account by itself. */
    public const string CLOSED_BY_STUDENT_SYSTEM = 'student_system';

    /**
     * The password has no "hashed" cast: PasswordHasher makes and checks every hash, imported Moodle ones included.
     *
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'temp_password_expires_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'managed_by' => AccountSource::class,
            'status' => AccountStatus::class,
            'status_changed_at' => 'datetime',
            'locked_until' => 'datetime',
            'locale' => Locale::class,
            'preferences' => 'array',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'anonymised_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<StaffRoleAssignment, $this>
     */
    public function staffRoles(): HasMany
    {
        return $this->hasMany(StaffRoleAssignment::class);
    }
}
