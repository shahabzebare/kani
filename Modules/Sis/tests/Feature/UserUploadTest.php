<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Modules\Core\Enums\TextEncoding;
use Modules\Files\Models\File;
use Modules\Sis\Actions\CheckUpload;
use Modules\Sis\Actions\ReadUpload;
use Modules\Sis\Actions\SaveUpload;
use Modules\Sis\Actions\StopUpload;
use Modules\Sis\Enums\RowStatus;
use Modules\Sis\Enums\UploadFailure;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Jobs\RunDeleteOldUploads;
use Modules\Sis\Jobs\RunReadUpload;
use Modules\Sis\Jobs\RunSaveUpload;
use Modules\Sis\Models\Upload;
use Modules\Sis\Models\UploadRow;
use Modules\Sis\Services\UploadedAccountGroup;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Events\AccountAnonymised;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Tests\Support\Uploads;

const UPLOADS = '/admin/user-uploads';

beforeEach(function (): void {
    Storage::fake('local');
    $this->university = OrgUnit::factory()->create(['name' => ['en' => 'University']]);
    $this->college = OrgUnit::factory()->under($this->university, OrgUnitType::College)->create(['code' => 'SCI', 'name' => ['en' => 'Science']]);
    $this->physics = OrgUnit::factory()->under($this->college)->create(['code' => 'PHY', 'name' => ['en' => 'Physics', 'ar' => 'الفيزياء']]);
    $this->law = OrgUnit::factory()->under($this->university)->create(['code' => 'LAW', 'name' => ['en' => 'Law']]);
    $this->registrar = User::factory()->staff(StaffRole::Registrar)->createOne(['given_name' => 'Shilan', 'father_name' => 'Aziz']);
    $this->manager = User::factory()->staff(StaffRole::OrgManager, $this->college)->create();
    $this->actingAs($this->registrar)->from(UPLOADS);
});

/**
 * Uploads a file as the signed-in person and has it checked.
 *
 * @param  string|list<string>  $contents  the file, or its lines
 */
function send(string|array $contents, ?int $unitId = null, string $name = 'people.csv'): Upload
{
    $fileId = test()->postJson('/files', ['file' => Uploads::make($name, is_array($contents) ? implode("\r\n", $contents) : $contents)])->assertSuccessful()->json('id');
    test()->post(UPLOADS, ['fileId' => $fileId, 'unitId' => $unitId])->assertSessionHasNoErrors()->assertRedirect();

    return Upload::query()->latest('id')->firstOrFail();
}

/**
 * @return array<int, array{string|null, list<string>}> the status and the notes of each row
 */
function results(Upload $upload): array
{
    return UploadRow::query()->of($upload->id)->inOrder()->get()
        ->mapWithKeys(fn (UploadRow $row): array => [$row->row_number => [$row->status?->value, array_column($row->notes, 'code')]])->all();
}

/**
 * @param  array<string, bool>  $answers
 */
function confirm(Upload $upload, array $answers = []): Upload
{
    test()->post(UPLOADS."/{$upload->id}/confirm", ['updates' => true, 'leavesOutProblems' => true, ...$answers])
        ->assertSessionHasNoErrors()->assertRedirect(UPLOADS."/{$upload->id}");

    return $upload->refresh();
}

/**
 * @param  array<string, mixed>  $values
 */
function columns(Upload $upload, array $values): Upload
{
    test()->put(UPLOADS."/{$upload->id}/columns", ['fields' => $upload->fields, ...$values])->assertSessionHasNoErrors()->assertRedirect(UPLOADS."/{$upload->id}");

    return $upload->refresh();
}

function account(string $studentNumber): User
{
    return User::query()->where('student_number', $studentNumber)->sole();
}

it('brings people in, from the file to accounts that wait for activation', function (): void {
    $this->get(UPLOADS)->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Sis::Uploads')->has('units', 4)->where('maxBytes', 10 * 1024 * 1024)->where('uploads', []));
    $known = User::factory()->createOne(['student_number' => '2024002', 'username' => '2024002', 'given_name' => 'Zana', 'father_name' => 'Ahmed', 'home_org_unit_id' => $this->law->id]);

    $upload = send(['Student number,First name,Father,Department', '2024001,ئاڤین,محەمەد,PHY', '2024002,Zana,Ahmed,Physics', '2024003,Lana,Yousif,Nowhere']);
    $address = UPLOADS."/{$upload->id}";

    expect(User::query()->where('student_number', '2024001')->exists())->toBeFalse();
    $this->get($address)->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Sis::Upload')
        ->where('upload.status', 'ready')
        ->where('upload.fileName', 'people.csv')
        ->where('upload.uploadedBy', 'Shilan Aziz')
        ->where('isOwn', true)
        ->where('columns.0', ['title' => 'Student number', 'field' => 'student_number', 'samples' => ['2024001', '2024002', '2024003'], 'isSecret' => false])
        ->where('counts', ['create' => 1, 'update' => 1, 'error' => 1])
        ->has('rows', 3)
        ->where('rows.0', ['row' => 2, 'status' => 'create', 'name' => 'ئاڤین محەمەد', 'number' => '2024001', 'unit' => 'PHY', 'changes' => $page->toArray()['props']['rows'][0]['changes'], 'notes' => [], 'url' => null])
        ->where('rows.1.changes', [['field' => 'unit', 'before' => 'Law', 'after' => 'Physics']])
        ->where('rows.1.url', "/admin/users/{$known->id}")
        ->where('rows.2.notes', [['code' => 'unit_unknown', 'params' => ['unit' => 'Nowhere']]])
        ->where('activateUrl', null));

    $this->post("{$address}/confirm", ['updates' => true])->assertSessionHasErrors('leavesOutProblems');
    confirm($upload);
    confirm($upload);

    expect(account('2024001')->only(['username', 'given_name', 'status', 'password', 'home_org_unit_id', 'created_by']))->toBe([
        'username' => '2024001', 'given_name' => 'ئاڤین', 'status' => AccountStatus::Pending, 'password' => null, 'home_org_unit_id' => $this->physics->id, 'created_by' => $this->registrar->id,
    ])->and($known->refresh()->home_org_unit_id)->toBe($this->physics->id)
        ->and(StaffRoleAssignment::query()->count())->toBe(2);
    $this->get($address)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('upload.status', 'done')
        ->where('counts', ['created' => 1, 'updated' => 1, 'error' => 1])
        ->where('rows.0.url', '/admin/users/'.account('2024001')->id)
        ->where('activateUrl', "/admin/activations/create?group=upload&groupId={$upload->id}"));
    $this->get("/admin/activations/create?group=upload&groupId={$upload->id}")->assertOk()->assertSee('people.csv');
    expect(resolve(UploadedAccountGroup::class)->find($upload->id)?->userIds)->toBe([account('2024001')->id])
        ->and(resolve(UploadedAccountGroup::class)->find(0))->toBeNull();
});

it('makes nothing twice when a file is uploaded again', function (): void {
    $file = ['Student number,Name,Unit', '2024001,Avin Mohammed Ali Hassan,PHY', '2024002,Zana Ahmed,PHY'];
    confirm(send($file));
    $count = User::query()->count();

    $again = send($file);

    expect(results($again))->toBe([2 => ['unchanged', []], 3 => ['unchanged', []]]);
    $this->post(UPLOADS."/{$again->id}/confirm", ['updates' => true])->assertSessionHasErrors('upload');
    expect(User::query()->count())->toBe($count)
        ->and(account('2024001')->only(['given_name', 'father_name', 'grandfather_name', 'family_name']))
        ->toBe(['given_name' => 'Avin', 'father_name' => 'Mohammed', 'grandfather_name' => 'Ali', 'family_name' => 'Hassan']);
});

it('leaves people who are in Kani as they are when staff want only new ones', function (): void {
    $known = User::factory()->createOne(['student_number' => '2024002', 'given_name' => 'Zana', 'father_name' => 'Ahmed', 'home_org_unit_id' => $this->law->id]);
    $upload = send(['Student number,First name,Father,Unit', '2024001,Avin,Ali,PHY', '2024002,Zana,Ahmed,PHY']);

    confirm($upload, ['updates' => false]);

    expect(results($upload))->toBe([2 => ['created', []], 3 => ['left_out', []]])
        ->and($known->refresh()->home_org_unit_id)->toBe($this->law->id);
});

it('reads what Excel and other programs write', function (string $contents): void {
    $upload = send($contents);

    expect($upload->status)->toBe(UploadStatus::Ready)
        ->and(array_values(results($upload)))->toBe([['create', []], ['create', []]]);
    confirm($upload);
    expect(account('2024001')->only(['given_name', 'father_name', 'home_org_unit_id']))->toBe(['given_name' => 'آفين', 'father_name' => 'محمد', 'home_org_unit_id' => $this->physics->id]);
})->with(function (): array {
    $lines = ['رقم الطالب;الاسم الاول;اسم الأب;القسم', '2024001;آفين;محمد;الفيزياء', '2024002;زانا;احمد;الفيزياء'];
    $text = implode("\r\n", $lines)."\r\n";

    return [
        'semicolons' => [$text],
        'commas' => [str_replace(';', ',', $text)],
        'tabs in UTF-16' => ["\xFF\xFE".mb_convert_encoding(str_replace(';', "\t", $text), 'UTF-16LE', 'UTF-8')],
        'a mark at the start' => ["\u{FEFF}".$text],
        'a hint about the separator' => ["sep=;\r\n".$text],
        'titles below the name of the university' => ["جامعة نموذجية;;;\r\n;;;\r\n".$text],
        'quotation marks and direction marks' => ["رقم الطالب;الاسم الاول;اسم الأب;القسم;\r\n\"2024001\";\"\u{200F}آفين\";\" محمد \";الفيزياء;\r\n=\"2024002\";زانا;احمد;الفيزياء;\r\n;;;;\r\n"],
        'Arabic digits and decimals' => ["رقم الطالب;الاسم الاول;اسم الأب;القسم\r\n٢٠٢٤٠٠١;آفين;محمد;الفيزياء\r\n2024002.0;زانا;احمد;الفيزياء"],
        'digits in groups' => ["رقم الطالب;الاسم الاول;اسم الأب;القسم\r\n2,024,001;آفين;محمد;الفيزياء\r\n'2024002;زانا;احمد;الفيزياء"],
    ];
});

it('asks which letters look right when a file was saved the old way', function (): void {
    $upload = send((string) iconv('UTF-8', 'WINDOWS-1256', "رقم الطالب;الاسم الاول;اسم الأب;القسم\r\n2024001;آفين;محمد;الفيزياء"));

    expect($upload->status)->toBe(UploadStatus::AwaitingEncoding);
    $this->get(UPLOADS."/{$upload->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('upload.samples.0.encoding', 'windows-1256')->where('rows', [])->where('counts', []));
    $this->put(UPLOADS."/{$upload->id}/encoding", ['encoding' => 'klingon'])->assertUnprocessable();

    foreach ([1, 2] as $_) {
        $this->put(UPLOADS."/{$upload->id}/encoding", ['encoding' => 'windows-1256'])->assertRedirect(UPLOADS."/{$upload->id}");
    }

    expect($upload->refresh()->encoding)->toBe(TextEncoding::ArabicWindows)
        ->and($upload->samples)->toBeNull()
        ->and(results($upload))->toBe([2 => ['create', []]]);
});

it('asks what the columns hold when it does not know the titles', function (): void {
    $upload = send(['Nr,Wer,Wo', '2024001,Avin Ali,PHY', '2024002,Zana Ahmed,']);
    $address = UPLOADS."/{$upload->id}/columns";

    expect($upload->status)->toBe(UploadStatus::AwaitingColumns);
    $this->put($address, ['fields' => ['username', 'username', null]])->assertSessionHasErrors('fields');
    $this->put($address, ['fields' => ['username']])->assertSessionHasErrors('fields');
    $this->put($address, ['fields' => [null, 'full_name', 'unit']])->assertSessionHasErrors('fields');
    $this->put($address, ['fields' => ['student_number', 'full_name', 'role']])->assertSessionHasErrors('fields.2');
    $this->put($address, ['fields' => ['student_number', 'full_name', 'unit'], 'unitId' => 0])->assertSessionHasErrors('unitId');

    columns($upload, ['fields' => ['student_number', 'full_name', 'unit']]);
    expect(results($upload))->toBe([2 => ['create', []], 3 => ['error', ['unit_missing']]]);

    columns($upload, ['unitId' => $this->law->id]);
    expect(results($upload))->toBe([2 => ['create', []], 3 => ['create', []]]);
    $this->get(UPLOADS."/{$upload->id}?show=create")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('options.unitId', $this->law->id)->where('rows.0.unit', 'PHY')->where('rows.1.unit', 'Law')->where('show', 'create'));

    confirm($upload);
    $this->put($address, ['fields' => ['username', null, null]])->assertRedirect();
    expect($upload->refresh()->fields)->toBe(['student_number', 'full_name', 'unit']);
});

it('puts zeros back that Excel has taken away', function (): void {
    User::factory()->createOne(['student_number' => '00241', 'given_name' => 'Zero', 'father_name' => 'Ali']);
    $upload = send(['Student number,Staff number,First name,Father,Unit', '241,,Zero,Ali,PHY', '242,7,Avin,Ali,PHY', ...array_map(fn (int $i): string => "1000{$i},2{$i},P{$i},Ali,PHY", range(0, 9))]);

    expect($upload->likely_digits)->toEqual(['student_number' => 5, 'staff_number' => 2])
        ->and(results($upload)[2])->toBe(['error', ['zeros_differ', 'number_short']])
        ->and(results($upload)[3])->toBe(['create', ['number_short', 'number_short']]);
    $this->get(UPLOADS."/{$upload->id}?show=warnings")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('likelyDigits', ['studentDigits' => 5, 'staffDigits' => 2])->where('warnings', 1)->has('rows', 1)->where('rows.0.row', 3));

    columns($upload, ['studentDigits' => 5, 'staffDigits' => 2]);

    expect($upload->likely_digits)->toBe([])
        ->and(results($upload)[2][0])->toBe('update')
        ->and(results($upload)[3])->toBe(['create', []]);
    confirm($upload);
    expect(account('00242')->staff_number)->toBe('07');
});

it('explains what is wrong with a row', function (string $row, string $note): void {
    $upload = send(['Student number,First name,Father,Email,Unit', $row, '2024009,Same,Ali,same@uni.test,PHY', '2024009,Other,Ali,,PHY']);

    expect(results($upload)[2])->toBe(['error', [$note]])
        ->and(results($upload)[3])->toBe(['error', ['number_twice']]);
})->with([
    'no number' => [',Avin,Ali,,PHY', 'number_missing'],
    'a number that Excel cut' => ['2.02E+11,Avin,Ali,,PHY', 'number_cut'],
    'a number with a decimal comma that Excel cut' => ['"2,0241E+11",Avin,Ali,,PHY', 'number_cut'],
    'letters that the file could not hold' => ['2024001,????,Ali,,PHY', 'letters_lost'],
    'a comma without quotation marks' => ['2024001,Avin,Ali,,PHY,oops', 'too_many_cells'],
    'a quotation mark that never ends' => ['2024001,'.str_repeat('Avin', 300).',Ali,,PHY', 'cell_too_long'],
]);

it('sees when a file has the same person or the same email twice', function (): void {
    $upload = send([
        'Student number,First name,Father,Email,Unit',
        '2024001,Avin,Ali,office@uni.test,PHY',
        '2024001,Avin,Ali,office@uni.test,PHY',
        '2024002,Zana,Ali,OFFICE@uni.test,PHY',
        ...array_map(fn (int $i): string => "2024003,Lana{$i},Ali,,PHY", range(1, 7)),
    ]);
    $notes = UploadRow::query()->of($upload->id)->inOrder()->pluck('notes', 'row_number');

    expect($notes[2][0]['code'])->toBe('email_twice')
        ->and($notes[3])->toBe([['code' => 'row_repeated', 'params' => ['row' => '2']]])
        ->and($notes[4][0]['code'])->toBe('email_twice')
        ->and($notes[5][0]['params'])->toBe(['rows' => '6, 7, 8, 9, 10 …'])
        ->and(results($upload)[3][0])->toBe('left_out');
    confirm($upload);
    expect(account('2024001')->email)->toBeNull();
});

it('never takes roles or passwords from a file, and does not keep the passwords', function (): void {
    $upload = send(['Student number,First name,Father,Unit,Password,Role,Status', '2024001,Avin,Ali,PHY,Secret123,site_admin,active', '2024002,Zana,Ali,PHY']);

    $this->get(UPLOADS."/{$upload->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('columns.4', ['title' => 'Password', 'field' => null, 'samples' => [], 'isSecret' => true])->where('columns.5.field', null));
    confirm($upload);

    expect(DB::table('user_upload_rows')->where('cells', 'like', '%Secret123%')->exists())->toBeFalse()
        ->and(account('2024001')->only(['password', 'status']))->toBe(['password' => null, 'status' => AccountStatus::Pending])
        ->and(StaffRoleAssignment::query()->where('user_id', account('2024001')->id)->exists())->toBeFalse()
        ->and(File::query()->count())->toBe(0);
});

it('says why a file is no use', function (string $contents, UploadFailure $failure): void {
    $upload = send($contents);

    expect($upload->status)->toBe(UploadStatus::Failed)
        ->and($upload->failure_code)->toBe($failure)
        ->and(UploadRow::query()->count())->toBe(0)
        ->and(File::query()->count())->toBe(0);
    $this->get(UPLOADS."/{$upload->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('upload.failure', $failure->value));
})->with([
    'a workbook with another name' => ["PK\x03\x04\x14\x00\x06\x00", UploadFailure::Workbook],
    'an old workbook' => ["\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1", UploadFailure::Workbook],
    'only empty cells' => [",,\r\n,,\r\n", UploadFailure::Empty],
    'only titles' => ["Student number,Name\r\n", UploadFailure::Empty],
    'too many rows' => [fn (): string => "Student number,Name\r\n".implode("\r\n", array_map(fn (int $i): string => "{$i},A", range(1, 20_001))), UploadFailure::TooManyRows],
]);

it('refuses files that are too big and units of other people', function (): void {
    $big = $this->postJson('/files', ['file' => Uploads::make('people.csv', str_repeat("1,Avin\r\n", 1_400_000))])->json('id');
    $this->post(UPLOADS, ['fileId' => $big])->assertSessionHasErrors('fileId');
    $this->post(UPLOADS, ['fileId' => (string) Str::uuid()])->assertSessionHasErrors();
    $this->post(UPLOADS)->assertSessionHasErrors('fileId');

    $this->actingAs($this->manager);
    $small = $this->postJson('/files', ['file' => Uploads::make('people.csv', "Name\r\nAvin")])->json('id');
    $this->post(UPLOADS, ['fileId' => $small, 'unitId' => $this->law->id])->assertSessionHasErrors('unitId');

    expect(Upload::query()->count())->toBe(0);
});

it('lets unit managers add people only in their own units', function (): void {
    $this->actingAs($this->manager);
    $elsewhere = User::factory()->createOne(['student_number' => '2024003', 'home_org_unit_id' => $this->law->id]);
    $upload = send(['Student number,First name,Father,Unit', '2024001,Avin,Ali,PHY', '2024002,Zana,Ali,LAW', '2024003,Other,Name,PHY']);

    expect(results($upload))->toBe([2 => ['create', []], 3 => ['error', ['unit_not_yours']], 4 => ['error', ['account_not_yours']]]);
    confirm($upload);
    expect($elsewhere->refresh()->given_name)->not->toBe('Other');
    $this->get(UPLOADS."/{$upload->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->has('units', 2)->where('activateUrl', null)->where('rows.2.url', null));
});

it('shows uploads to the person who made them and to those who manage every account', function (): void {
    $own = send(['Student number,Name,Unit', '2024001,Avin Ali,PHY']);
    $this->actingAs($this->manager);
    $theirs = send(['Student number,Name,Unit', '2024002,Zana Ali,PHY']);

    $this->get(UPLOADS)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('uploads', 1)->where('uploads.0.id', $theirs->id)
        ->where('navigation.sections', fn ($sections): bool => str_contains((string) json_encode($sections), 'user-uploads')));
    $this->get(UPLOADS."/{$own->id}")->assertNotFound();
    $this->get(UPLOADS."/{$own->id}/problems")->assertNotFound();
    $this->post(UPLOADS."/{$own->id}/confirm", ['updates' => true])->assertNotFound();

    $this->actingAs($this->registrar);
    $this->get(UPLOADS)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('uploads', 2)->where('uploads.0.id', $theirs->id));
    $this->get(UPLOADS."/{$theirs->id}")->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('isOwn', false)->where('units', []));
    $this->post(UPLOADS."/{$theirs->id}/confirm", ['updates' => true])->assertForbidden();
    $this->put(UPLOADS."/{$theirs->id}/columns", ['fields' => $theirs->fields])->assertForbidden();
    $this->put(UPLOADS."/{$theirs->id}/encoding", ['encoding' => 'UTF-8'])->assertForbidden();
    $this->delete(UPLOADS."/{$theirs->id}")->assertForbidden();
});

it('is closed to students and guests', function (string $method, string $path): void {
    $upload = send(['Student number,Name,Unit', '2024001,Avin Ali,PHY']);
    $path = str_replace('{id}', (string) $upload->id, $path);

    $this->actingAs(User::factory()->create())->json($method, $path, ['fileId' => (string) Str::uuid(), 'updates' => true, 'fields' => ['username']])->assertForbidden();
    auth()->logout();
    $this->json($method, $path)->assertUnauthorized();
})->with([
    ['GET', UPLOADS], ['POST', UPLOADS], ['GET', UPLOADS.'/template'], ['GET', UPLOADS.'/{id}'], ['DELETE', UPLOADS.'/{id}'],
    ['PUT', UPLOADS.'/{id}/encoding'], ['PUT', UPLOADS.'/{id}/columns'], ['POST', UPLOADS.'/{id}/confirm'], ['GET', UPLOADS.'/{id}/problems'],
]);

it('gives an empty list to fill in, which it can read again', function (string $locale): void {
    $this->registrar->update(['locale' => $locale]);
    $titles = $this->get(UPLOADS.'/template')->assertOk()->assertDownload('people.csv')->streamedContent();

    $upload = send($titles.'2024001,,Avin,Ali,,,,0750 123 4567,PHY');

    expect($titles)->toStartWith("\u{FEFF}")
        ->and($upload->fields)->toBe(['student_number', 'staff_number', 'given_name', 'father_name', 'grandfather_name', 'family_name', 'email', 'phone', 'unit'])
        ->and(results($upload))->toBe([2 => ['create', []]]);
})->with(['ckb', 'kmr-Arab', 'kmr', 'ar', 'en']);

it('gives the rows with problems back in a file that is safe in Excel and can be uploaded again', function (): void {
    User::factory()->createOne(['student_number' => '2024003', 'given_name' => 'Has', 'father_name' => 'Contact', 'email' => 'old@uni.test']);
    $upload = send([
        'Student number,First name,Father,Phone,Unit',
        '00241,"=HYPERLINK(""http://evil.test"")",@SUM(A1),+9647501234567,Nowhere',
        '202400000012345,＝cmd,-1,0750 123 4567,Nowhere',
        '2024009,Fine,Ali,,PHY',
        '2024008,,Ali,,PHY',
        '2024007,Lost?,Ali,,PHY',
    ]);

    $file = $this->get(UPLOADS."/{$upload->id}/problems")->assertOk()->assertDownload("problems-{$upload->id}.csv")->streamedContent();
    $rows = array_map(fn (string $line): array => str_getcsv($line, escape: ''), explode("\n", mb_trim($file, "\u{FEFF}\n")));

    expect($rows[0])->toBe(['Student number', 'First name', 'Father', 'Phone', 'Unit', 'Row', 'Problem'])
        ->and($rows[1])->toBe(["'00241", "'=HYPERLINK(\"http://evil.test\")", "'@SUM(A1)", "'+9647501234567", 'Nowhere', '2', 'Kani has no unit “Nowhere”. Use its name or code as in the university structure.'])
        ->and(array_slice($rows[2], 0, 3))->toBe(["'202400000012345", "'＝cmd", "'-1"])
        ->and($rows[4][6])->toContain('First name')
        ->and($rows)->toHaveCount(5);

    $again = send(str_replace('Nowhere', 'PHY', $file));
    expect(results($again)[2][0])->toBe('create')
        ->and(UploadRow::query()->of($again->id)->inOrder()->firstOrFail()->person)->toMatchArray(['studentNumber' => '00241', 'givenName' => '=HYPERLINK("http://evil.test")', 'phone' => '+9647501234567']);
});

it('writes the names of kept contacts into the list of problems', function (): void {
    $upload = send(['Student number,First name,Father,Unit', '2024001,Avin,Ali,Nowhere']);
    UploadRow::query()->of($upload->id)->update(['notes' => json_encode([['code' => 'contact_kept', 'params' => ['fields' => 'email, phone']]])]);

    expect($this->get(UPLOADS."/{$upload->id}/problems")->streamedContent())->toContain('Email, Phone');
});

it('saves only what staff have seen', function (): void {
    $upload = send(['Student number,First name,Father,Unit', '2024001,Avin,Ali,PHY', '2024002,Zana,Ali,PHY']);
    User::factory()->createOne(['student_number' => '2024002', 'given_name' => 'Somebody', 'father_name' => 'Else']);

    confirm($upload);

    expect(results($upload))->toBe([2 => ['created', []], 3 => ['error', ['changed_since']]])
        ->and(account('2024002')->given_name)->toBe('Somebody');
});

it('goes on where it stopped', function (): void {
    $upload = send(['Student number,First name,Father,Unit', '2024001,Avin,Ali,PHY', '2024002,Zana,Ali,PHY']);
    Queue::fake();
    confirm($upload);
    UploadRow::query()->of($upload->id)->where('row_number', 2)->update(['status' => RowStatus::Created]);

    new RunSaveUpload($upload->id, true)->failed();

    expect($upload->refresh()->status)->toBe(UploadStatus::Ready)
        ->and($upload->failure_code)->toBe(UploadFailure::NotFinished);
    // What is saved already is not read in another way.
    columns($upload, ['studentDigits' => 9]);
    expect($upload->student_digits)->toBeNull();

    confirm($upload);
    Queue::assertPushed(RunSaveUpload::class, 2);
    resolve(SaveUpload::class)->handle($upload->id, true);
    resolve(SaveUpload::class)->handle($upload->id, true);

    expect($upload->refresh()->status)->toBe(UploadStatus::Done)
        ->and(User::query()->where('student_number', '2024001')->exists())->toBeFalse()
        ->and(account('2024002')->given_name)->toBe('Zana');
});

it('throws a file away when reading it was interrupted', function (): void {
    Queue::fake();
    $upload = send(['Student number,Name', '2024001,Avin']);
    $this->get(UPLOADS."/{$upload->id}")->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('upload.status', 'reading')->where('columns', []));

    // Nothing is deleted while it works.
    $this->delete(UPLOADS."/{$upload->id}")->assertRedirect(UPLOADS);
    new RunReadUpload($upload->id)->failed();
    new RunReadUpload($upload->id)->failed();

    expect($upload->refresh()->only(['status', 'failure_code']))->toBe(['status' => UploadStatus::Failed, 'failure_code' => UploadFailure::Interrupted])
        ->and(File::query()->count())->toBe(0);
    resolve(ReadUpload::class)->handle($upload->id);
    resolve(CheckUpload::class)->handle($upload->id);
    resolve(StopUpload::class)->handle($upload->id, UploadFailure::NotFinished);

    expect($upload->refresh()->status)->toBe(UploadStatus::Failed);
});

it('deletes an upload and keeps the accounts', function (): void {
    $upload = send(['Student number,Name,Unit', '2024001,Avin Ali,PHY']);
    confirm($upload);

    $this->delete(UPLOADS."/{$upload->id}")->assertRedirect(UPLOADS);

    expect(Upload::query()->count() + UploadRow::query()->count())->toBe(0)
        ->and(account('2024001')->given_name)->toBe('Avin');
});

it('deletes uploads after a while, with files nobody chose letters for', function (): void {
    send((string) iconv('UTF-8', 'WINDOWS-1256', "رقم الطالب;الاسم\r\n2024001;آفين محمد"));
    $done = confirm(send(['Student number,Name,Unit', '2024001,Avin Ali,PHY']));

    $this->travel(8)->days();
    dispatch(new RunDeleteOldUploads);
    expect(Upload::query()->pluck('id')->all())->toBe([$done->id])
        ->and(File::query()->count())->toBe(0);

    $this->travel(23)->days();
    dispatch(new RunDeleteOldUploads);
    expect(Upload::query()->count())->toBe(0);
});

it('forgets the row of a person whose account is erased', function (): void {
    $upload = confirm(send(['Student number,Name,Unit', '2024001,Avin Ali,PHY', '2024002,Zana Ali,PHY']));

    event(new AccountAnonymised(account('2024001')->id, $this->registrar->id));

    expect(array_keys(results($upload)))->toBe([3]);
});

it('needs no more queries for more rows', function (): void {
    $lines = fn (int $rows): array => ['Student number,Name,Unit', ...array_map(fn (int $i): string => "2024{$rows}{$i},Avin Ali,PHY", range(100, 99 + $rows))];
    $count = function (Closure $work): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $work();

        return count(DB::getQueryLog());
    };
    $few = $count(fn (): Upload => confirm(send($lines(5))));

    expect($count(fn (): Upload => confirm(send($lines(300)))))->toBeLessThanOrEqual($few);
});
