<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Modules\Core\Enums\Queue;
use Modules\Users\Actions\IssueAccountToken;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\LinkState;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Jobs\RunSendActivationLinks;
use Modules\Users\Mail\AccountMail;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\ActivationPerson;
use Modules\Users\Models\ActivationRun;
use Modules\Users\Models\ActivationSheet;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Modules\Users\Services\PasswordHasher;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

const NEW_PASSWORD = ['password' => 'blue river stone', 'passwordAgain' => 'blue river stone'];

beforeEach(function (): void {
    app()->setLocale('en');

    $this->university = OrgUnit::factory()->create(['name' => ['en' => 'University']]);
    $this->college = OrgUnit::factory()->under($this->university, OrgUnitType::College)->create(['name' => ['en' => 'Science']]);
    $this->physics = OrgUnit::factory()->under($this->college)->create(['name' => ['en' => 'Physics']]);
    $this->law = OrgUnit::factory()->under($this->university)->create(['name' => ['en' => 'Law']]);

    $this->registrar = User::factory()->staff(StaffRole::Registrar)->create(['locale' => 'en', 'given_name' => 'Shilan', 'father_name' => 'Aziz']);
    $this->actingAs($this->registrar);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function newcomer(string $username, array $attributes = []): User
{
    return User::factory()->create([
        'username' => $username, 'given_name' => ucfirst($username), 'father_name' => 'Karim', 'student_number' => $username,
        'status' => AccountStatus::Pending, 'password' => null, 'home_org_unit_id' => test()->physics->id, ...$attributes,
    ]);
}

/**
 * @param  array<string, mixed>  $form
 */
function prepare(array $form = []): ActivationRun
{
    test()->post('/admin/activations', $form)->assertSessionHasNoErrors()->assertRedirect();

    return ActivationRun::query()->newestFirst()->firstOrFail();
}

/**
 * @return array<string, string> codes by username
 */
function printSheet(ActivationSheet $sheet, int $prints = 0): array
{
    return test()->postJson("/admin/activations/sheets/{$sheet->id}/print", ['prints' => $prints])->assertOk()->collect('slips')->pluck('code', 'username')->all();
}

function activate(string $code, array $form = NEW_PASSWORD): TestResponse
{
    auth()->logout();

    return test()->post('/activate', ['code' => $code, ...$form]);
}

it('gives a department access on paper, from the form to the first sign-in', function (): void {
    $avin = newcomer('avin');
    $baran = newcomer('baran', ['email' => 'baran@example.edu']);
    $active = User::factory()->create(['home_org_unit_id' => $this->physics->id]);
    newcomer('suspended', ['status' => AccountStatus::Suspended]);
    newcomer('lawyer', ['home_org_unit_id' => $this->law->id]);

    $this->get("/admin/activations/create?unit={$this->college->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Admin/ActivationForm')
        ->where('waiting', 2)->where('included', 2)->where('withEmail', 1)->where('groupName', null)
        ->where('form.unit', $this->college->id)->where('form.days', 14)->has('units', 4));

    $run = prepare(['unit' => $this->college->id]);
    $sheet = $run->sheets()->sole();

    // Preparing alone makes no codes.
    expect(AccountToken::query()->count())->toBe(0);

    $response = $this->postJson("/admin/activations/sheets/{$sheet->id}/print", ['prints' => 0])->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJson(['slips' => [['name' => 'Avin Karim', 'username' => 'avin'], ['name' => 'Baran Karim', 'username' => 'baran']], 'skipped' => 0, 'prints' => 1]);
    $code = (string) $response->json('slips.0.code');

    expect($code)->toMatch('/^\d{4} \d{4} \d{4} \d{4}$/')
        ->and(AccountToken::query()->where('user_id', $avin->id)->sole()->expires_at)->toEqual(now()->addDays(14))
        ->and(AccountToken::query()->where('user_id', $active->id)->exists())->toBeFalse();

    activate($code);

    $this->assertAuthenticatedAs($avin);
    expect($avin->refresh()->status)->toBe(AccountStatus::Active)
        ->and(resolve(PasswordHasher::class)->check('blue river stone', $avin->password))->toBeTrue()
        ->and($baran->refresh()->status)->toBe(AccountStatus::Pending);

    $this->actingAs($this->registrar)->get("/admin/activations/{$run->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Admin/Activation')
        ->where('run.name', 'Science')->where('run.people', 2)->where('run.activated', 1)->where('run.createdBy', 'Shilan Aziz')
        ->where('sheets.0.unit', 'Physics')->where('sheets.0.activated', 1)->where('sheets.0.prints', 1)
        ->where('activateUrl', route('activate')));
});

it('keeps codes only as hashes that need the key of the application', function (): void {
    newcomer('avin');
    $digits = str_replace(' ', '', printSheet(prepare()->sheets()->sole())['avin']);

    $rows = json_encode(DB::table('account_tokens')->selectRaw("encode(token_hash, 'hex') as hash, payload")->get(), JSON_THROW_ON_ERROR);

    expect($rows)->not->toContain($digits)->not->toContain(hash('sha256', $digits))
        ->and($rows)->toContain(hash_hmac('sha256', "activation:{$digits}", config()->string('app.key')));
});

it('takes a code once, in any digits and spacing', function (): void {
    newcomer('avin');
    $code = printSheet(prepare()->sheets()->sole())['avin'];
    $typed = strtr(str_replace(' ', '-', $code), ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '۴', '5' => '۵']);

    activate($typed);
    $this->assertAuthenticated();

    activate($code, ['password' => 'another long one', 'passwordAgain' => 'another long one'])
        ->assertSessionHasErrors(['code' => "This code doesn't work. Check the 16 digits. If they're right, the code has expired or was already used."]);
    $this->assertGuest();
});

it('refuses codes that are wrong, too old or for a closed account', function (Closure $spoil): void {
    $user = newcomer('avin');
    $code = printSheet(prepare(['days' => 7])->sheets()->sole())['avin'];

    activate($spoil($code, $user))->assertSessionHasErrors('code');

    $this->assertGuest();
    expect($user->refresh()->password)->toBeNull();
})->with([
    'too short' => [fn (string $code): string => mb_substr($code, 0, -1)],
    'one digit off' => [fn (string $code): string => mb_substr($code, 0, -1).((int) mb_substr($code, -1) + 1) % 10],
    'expired' => [function (string $code): string {
        test()->travel(8)->days();

        return $code;
    }],
    'suspended meanwhile' => [function (string $code, User $user): string {
        $user->update(['status' => AccountStatus::Suspended]);

        return $code;
    }],
]);

it('keeps the code when the password is refused, and neither of them in the session', function (): void {
    $user = newcomer('avin');
    $code = printSheet(prepare()->sheets()->sole())['avin'];

    activate($code, ['password' => 'avin', 'passwordAgain' => 'avin'])->assertSessionHasErrors('password');

    expect(session()->getOldInput())->toBe([])
        ->and($user->refresh()->status)->toBe(AccountStatus::Pending);

    activate($code);
    $this->assertAuthenticatedAs($user);
});

it('does not take a slip as proof of the email address', function (): void {
    $user = newcomer('avin', ['email' => 'avin@example.edu']);
    activate(printSheet(prepare()->sheets()->sole())['avin']);

    expect($user->refresh()->status)->toBe(AccountStatus::Active)->and($user->email_verified_at)->toBeNull();
});

it('stops guessing', function (): void {
    newcomer('avin');
    $code = printSheet(prepare()->sheets()->sole())['avin'];
    auth()->logout();

    foreach (range(1, 100) as $ignored) {
        $this->post('/activate', ['code' => '1111 2222 3333 4444', ...NEW_PASSWORD]);
    }

    $this->post('/activate', ['code' => $code, ...NEW_PASSWORD])->assertSessionHasErrors(['code' => 'Too many attempts. Wait 1 min, then try again.']);
});

it('makes new codes on a second print and never touches people who are active', function (): void {
    $avin = newcomer('avin');
    newcomer('baran');
    $sheet = prepare()->sheets()->sole();
    $first = printSheet($sheet);
    activate($first['avin']);
    $password = $avin->refresh()->password;

    $this->actingAs($this->registrar);
    $response = $this->postJson("/admin/activations/sheets/{$sheet->id}/print", ['prints' => 1])->assertOk()->assertJson(['skipped' => 1, 'prints' => 2]);

    expect($response->json('slips.*.username'))->toBe(['baran'])->and($avin->refresh()->password)->toBe($password);

    activate($first['baran']);
    $this->assertGuest();
    activate((string) $response->json('slips.0.code'));
    $this->assertAuthenticated();
});

it('refuses a print from a page that is out of date', function (): void {
    newcomer('avin');
    $sheet = prepare()->sheets()->sole();
    $code = printSheet($sheet)['avin'];

    // A double click, or a colleague with the same page open.
    $this->postJson("/admin/activations/sheets/{$sheet->id}/print", ['prints' => 0])->assertConflict();

    activate($code);
    $this->assertAuthenticated();
});

it('leaves out people with a working code unless it should replace them', function (): void {
    newcomer('avin');
    $both = prepare();
    $overlapping = prepare();
    $first = printSheet($both->sheets()->sole());

    // Prepared before the first was printed: the slip in somebody's hand still wins.
    expect(printSheet($overlapping->sheets()->sole()))->toBe([]);
    $this->post('/admin/activations', [])->assertSessionHasErrors(['people' => 'Nobody here is waiting for access.']);
    $this->get('/admin/activations/create')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('waiting', 1)->where('included', 0));

    $second = printSheet(prepare(['replacesCodes' => true])->sheets()->sole());
    activate($first['avin']);
    $this->assertGuest();
    activate($second['avin']);
    $this->assertAuthenticated();
});

it('gives each unit its own sheets, in the order of the organisation', function (): void {
    newcomer('nobody', ['home_org_unit_id' => null]);
    newcomer('lawyer', ['home_org_unit_id' => $this->law->id]);
    newcomer('zana');
    newcomer('avin');
    newcomer('teacher', ['student_number' => null, 'staff_number' => 'T1']);

    $run = prepare(['audience' => 'students']);

    expect($run->sheets()->pluck('org_unit_id')->all())->toBe([$this->physics->id, $this->law->id, null])
        ->and(array_keys(printSheet($run->sheets()->where('number', 1)->sole())))->toBe(['avin', 'zana'])
        ->and(prepare(['audience' => 'staff'])->sheets()->count())->toBe(1);
});

it('splits a large unit', function (): void {
    foreach (range(1, 501) as $number) {
        $rows[] = ['username' => "s{$number}", 'given_name' => 'Avin', 'status' => 'pending', 'home_org_unit_id' => $this->physics->id];
    }
    User::query()->insert($rows);

    $run = prepare();

    expect($run->sheets()->count())->toBe(2)
        ->and(ActivationPerson::query()->ofRun($run->id)->selectRaw('count(*) as people')->groupBy('sheet_id')->orderByDesc('people')->pluck('people')->all())->toBe([500, 1]);
});

it('never hands out access to the whole university on paper', function (): void {
    $admin = newcomer('admin');
    StaffRoleAssignment::factory()->create(['user_id' => $admin->id, 'role' => StaffRole::SiteAdmin, 'org_unit_id' => null]);

    $this->post('/admin/activations', [])->assertSessionHasErrors('people');
});

it('is only for people who may reset every password', function (?StaffRole $role): void {
    newcomer('avin');
    $run = prepare();
    $sheet = $run->sheets()->sole();
    $user = User::factory();
    $this->actingAs(($role instanceof StaffRole ? $user->staff($role, $this->university) : $user)->create());

    $this->get('/admin/activations')->assertForbidden();
    $this->get('/admin/activations/create')->assertForbidden();
    $this->post('/admin/activations', [])->assertForbidden();
    $this->get("/admin/activations/{$run->id}")->assertForbidden();
    $this->post("/admin/activations/{$run->id}/links")->assertForbidden();
    $this->postJson("/admin/activations/sheets/{$sheet->id}/print", ['prints' => 0])->assertForbidden();
    expect(AccountToken::query()->count())->toBe(0);
})->with([
    'student' => [null],
    'manager of the top unit' => [StaffRole::OrgManager],
    'viewer' => [StaffRole::OrgViewer],
]);

it('answers 404 for a unit or a group that does not exist', function (string $query): void {
    $this->get("/admin/activations/create?{$query}")->assertNotFound();
})->with(['unit=999999', 'group=course&groupId=999999', 'group=club&groupId=1']);

it('lists what was prepared in a fixed number of queries', function (): void {
    newcomer('avin');
    prepare();
    prepare(['unit' => $this->physics->id]);
    $this->get('/admin/activations');

    // The count, the runs, who prepared them and their progress.
    $this->expectsDatabaseQueryCount(4);
    $this->get('/admin/activations')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Admin/Activations')->where('total', 2)
        ->where('runs.0.name', 'Physics')->where('runs.1.name', null)->where('runs.0.activated', 0));
});

it('shows the way to staff and to new people', function (): void {
    $this->get('/admin/users')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('activationsUrl', route('admin.activations.index')));
    auth()->logout();

    $this->get('/login')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('activateUrl', route('activate')));
    $this->get('/activate')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Users::Activate')->where('saveUrl', route('activate.store'))->where('minLength', 8));
});

describe('links by email', function (): void {
    it('emails those with an address and prepares slips for the rest', function (): void {
        Mail::fake();
        $avin = newcomer('avin', ['email' => 'avin@example.edu', 'locale' => 'ar']);
        newcomer('baran');

        $run = prepare(['sendsLinks' => true]);

        $url = '';
        Mail::assertSent(function (AccountMail $mail) use (&$url): bool {
            $url = (string) $mail->url;

            return $mail->kind === AccountMessage::Activation && $mail->hasTo('avin@example.edu') && $mail->locale === 'ar';
        });
        Mail::assertSentCount(1);
        expect(array_keys(printSheet($run->sheets()->sole())))->toBe(['baran']);
        $this->get("/admin/activations/{$run->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('links', ['waiting' => 0, 'sent' => 1, 'failed' => 0, 'skipped' => 0]));

        auth()->logout();
        $this->post($url, NEW_PASSWORD)->assertRedirect('/');
        $this->assertAuthenticatedAs($avin);
    });

    it('puts ids on the queue for large deliveries, and no links', function (): void {
        Bus::fake();
        foreach (range(1, 21) as $number) {
            newcomer("s{$number}", ['email' => "s{$number}@example.edu"]);
        }

        $run = prepare(['sendsLinks' => true]);

        Bus::assertDispatchedTimes(RunSendActivationLinks::class, 2);
        Bus::assertDispatched(fn (RunSendActivationLinks $job): bool => $job->queue === Queue::Deliveries->value && $job->runId === $run->id && count($job->userIds) === 20);
        expect(AccountToken::query()->count())->toBe(0);
    });

    it('sends nobody a second email when a job runs again', function (): void {
        Mail::fake();
        $user = newcomer('avin', ['email' => 'avin@example.edu']);
        $run = prepare(['sendsLinks' => true]);

        dispatch(new RunSendActivationLinks($run->id, [$user->id]));
        $this->post("/admin/activations/{$run->id}/links")->assertRedirect("/admin/activations/{$run->id}");

        Mail::assertSentCount(1);
    });

    it('skips people who got access while their email waited', function (Closure $meanwhile): void {
        Bus::fake();
        Mail::fake();
        $user = newcomer('avin', ['email' => 'avin@example.edu']);
        $run = prepare(['sendsLinks' => true]);
        $meanwhile($user);

        app()->call(new RunSendActivationLinks($run->id, [$user->id])->handle(...));

        Mail::assertNothingSent();
        expect(ActivationPerson::query()->ofRun($run->id)->sole()->link_state)->toBe(LinkState::Skipped);
    })->with([
        'activated' => [fn (User $user) => $user->update(['status' => AccountStatus::Active])],
        'another link' => [fn (User $user) => resolve(IssueAccountToken::class)->handle($user, TokenPurpose::Activation)],
        'no address left' => [fn (User $user) => $user->update(['email' => null])],
    ]);

    it('replaces an earlier link when asked to', function (): void {
        Mail::fake();
        $user = newcomer('avin', ['email' => 'avin@example.edu']);
        $old = resolve(IssueAccountToken::class)->handle($user, TokenPurpose::Activation);

        prepare(['sendsLinks' => true, 'replacesCodes' => true]);

        Mail::assertSentCount(1);
        expect(AccountToken::query()->findUsable($old, TokenPurpose::Activation))->toBeNull();
    });

    it('goes on after an email that fails, keeps the earlier code and can try again', function (): void {
        Exceptions::fake();
        $avin = newcomer('avin', ['email' => 'avin@example.edu']);
        newcomer('baran', ['email' => 'baran@example.edu']);
        $code = printSheet(prepare(['unit' => $this->physics->id])->sheets()->sole())['avin'];
        $isDown = true;
        Mail::extend('flaky', function () use (&$isDown): AbstractTransport {
            return new class(function () use (&$isDown): bool {
                return $isDown;
            }) extends AbstractTransport
            {
                public function __construct(private readonly Closure $isDown)
                {
                    parent::__construct();
                }

                protected function doSend(SentMessage $message): void
                {
                    throw_if(($this->isDown)() && $message->getEnvelope()->getRecipients()[0]->getAddress() === 'avin@example.edu', TransportException::class, 'Connection refused');
                }

                public function __toString(): string
                {
                    return 'flaky';
                }
            };
        });
        config(['mail.mailers.flaky' => ['transport' => 'flaky'], 'mail.default' => 'flaky']);

        $run = prepare(['sendsLinks' => true, 'replacesCodes' => true]);

        Exceptions::assertReported(TransportException::class);
        expect(ActivationPerson::query()->linkCounts($run->id))->toBe(['waiting' => 0, 'sent' => 1, 'failed' => 1, 'skipped' => 0]);

        $isDown = false;
        $this->post("/admin/activations/{$run->id}/links");
        expect(ActivationPerson::query()->linkCounts($run->id)['sent'])->toBe(2);
        // The email that did leave replaced the slip.
        activate($code);
        $this->assertGuest();
        expect($avin->refresh()->status)->toBe(AccountStatus::Pending);
    });
});
