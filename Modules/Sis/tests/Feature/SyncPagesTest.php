<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Data\SyncedTerm;
use Modules\Courses\Enums\CourseRole;
use Modules\Sis\Enums\ProblemStatus;
use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Models\SyncProblemRecord;
use Modules\Sis\Models\SyncRun;
use Modules\Users\Data\SyncedPerson;
use Modules\Users\Data\SyncedUnit;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\User;
use Tests\Support\Sync;

const HOME = '/admin/student-system';

beforeEach(function (): void {
    $this->admin = User::factory()->staff(StaffRole::SiteAdmin)->createOne(['given_name' => 'Shilan', 'father_name' => 'Aziz']);
    $this->actingAs($this->admin);
});

it('is only for people who may manage the student system', function (string $method, string $path): void {
    Sync::connect();
    $run = SyncRun::factory()->createOne();

    $this->actingAs(User::factory()->createOne())->call($method, HOME.str_replace('{run}', (string) $run->id, $path), ['paused' => true, 'ignored' => true, 'driver' => 'fake', 'baseUrl' => 'https://a.example', 'termCodes' => [], 'updatesTitles' => true, 'closesMissing' => true])->assertForbidden();
})->with([
    ['GET', ''], ['POST', '/runs'], ['PUT', '/paused'], ['GET', '/runs/{run}'], ['POST', '/runs/{run}/removals'], ['DELETE', '/runs/{run}/removals'],
    ['GET', '/problems'], ['PUT', '/problems/1'], ['GET', '/connection'], ['PUT', '/connection'], ['PUT', '/options'],
]);

it('lets a registrar run syncs but not change the connection', function (): void {
    Sync::connect();
    $this->actingAs(User::factory()->staff(StaffRole::Registrar)->createOne());

    $this->get(HOME)->assertInertia(fn ($page) => $page->where('canConfigure', false)
        ->where('navigation.sections', fn ($sections): bool => collect($sections)->pluck('items')->flatten(1)->contains('key', 'sis')));
    $this->get(HOME.'/connection')->assertForbidden();
});

it('is not in the menu of students', function (): void {
    $this->actingAs(User::factory()->createOne())->get('/settings')
        ->assertInertia(fn ($page) => $page->where('navigation.sections', fn ($sections): bool => collect($sections)->pluck('items')->flatten(1)->doesntContain('key', 'sis')));
});

it('says when nothing is connected', function (): void {
    $this->get(HOME)->assertInertia(fn ($page) => $page->component('Sis::Overview')->where('connection', null)->where('runs', []));
    $this->from(HOME)->post(HOME.'/runs')->assertSessionHasErrors(['sync' => __('sis.cannot_start')]);
});

it('shows the state and the syncs', function (): void {
    Sync::connect();
    $this->post(HOME.'/runs')->assertRedirect(HOME);
    $this->get(HOME)->assertOk();

    // Connection, runs and their number, active, held, problems, and the people who started them.
    $this->expectsDatabaseQueryCount(7);
    $this->get(HOME)->assertInertia(fn ($page) => $page
        ->component('Sis::Overview')
        ->where('connection.system', 'Fake student system')
        ->where('connection.isPaused', false)
        ->where('connection.termCount', 1)
        ->where('isActive', false)
        ->where('nightlyAt', '02:00')
        ->has('runs', 1)
        ->where('runs.0.status', 'succeeded')
        ->where('runs.0.startedBy', 'Shilan Aziz')
        ->where('runs.0.changeCount', 12)
        ->missing('connection.apiKey'));
});

it('pauses and resumes', function (): void {
    Sync::connect();
    $this->put(HOME.'/paused', ['paused' => true])->assertRedirect(HOME);
    $this->from(HOME)->post(HOME.'/runs')->assertSessionHasErrors('sync');
    $this->put(HOME.'/paused', ['paused' => false])->assertRedirect(HOME);

    expect(SisConnection::query()->sole()->paused)->toBeFalse();
});

it('shows what a sync changed, with names in place of ids', function (): void {
    $sis = Sync::connect();
    Sync::run();
    $sis->terms[] = new SyncedTerm('T2', ['en' => 'Second term'], '2027-02-07', '2027-06-10');
    $sis->units[0] = new SyncedUnit('SCI', OrgUnitType::College, ['en' => 'Natural science']);
    $sis->people['S1'] = new SyncedPerson('S1', 'Lana', 'Ahmed', studentNumber: '2026-1', unitCode: 'SCI');
    $sis->courses['CS101'] = new SyncedCourse('CS101', 'T2', 'CS', 'Programming');
    $sis->enrol('S2', 'CS101', CourseRole::Assistant);
    SisConnection::query()->update(['active_term_codes' => '["T2"]']);
    $run = Sync::run();
    $address = HOME."/runs/{$run->id}";
    $this->get($address)->assertOk();

    // Run, count, lines, people, terms and held removals. The second request needs no people.
    $this->expectsDatabaseQueryCount(6 + 5);
    $changes = $this->get($address)->assertInertia(fn ($page) => $page->component('Sis::Run')->has('changes', 5)->where('pages.total', 5)->where('held.total', 0))->inertiaProps('changes');

    expect(array_column($changes, 'name'))->toBe(['Natural science', 'T2', 'Lana Ahmed', 'Programming', 'Student 2 Ahmed'])
        ->and($changes[0]['values'])->toBe([['field' => 'name', 'before' => 'Science', 'after' => 'Natural science']])
        ->and($changes[2]['values'][1])->toBe(['field' => 'home_org_unit_id', 'before' => 'Computer science', 'after' => 'Natural science'])
        ->and($changes[3]['values'])->toBe([['field' => 'term_id', 'before' => 'T1', 'after' => 'T2']])
        ->and($changes[4]['course'])->toBe('Programming')
        ->and($changes[4]['values'])->toBe([['field' => 'role', 'before' => 'student', 'after' => 'assistant']]);

    $this->get("{$address}?entity=course")->assertInertia(fn ($page) => $page->has('changes', 1)->where('filter.entity', 'course'));
});

it('still shows a sync whose people and courses are gone', function (): void {
    Sync::connect();
    $run = SyncRun::factory()->createOne();
    DB::table('sis_sync_changes')->insert(array_map(
        fn (string $entity): array => ['run_id' => $run->id, 'entity' => $entity, 'action' => 'updated', 'external_id' => 'X', 'subject_id' => 999_999, 'before' => '{"org_unit_id": 999999, "term_id": 999999, "x": null}', 'after' => '{"org_unit_id": 999998, "term_id": 999998, "x": true}'],
        ['org_unit', 'term', 'user', 'course', 'membership'],
    ));

    $changes = $this->get(HOME."/runs/{$run->id}")->inertiaProps('changes');

    expect(array_column($changes, 'name'))->toBe([null, null, null, null, null])
        ->and($changes[0]['values'])->toBe([
            ['field' => 'x', 'before' => '', 'after' => '1'],
            ['field' => 'term_id', 'before' => '999999', 'after' => '999998'],
            ['field' => 'org_unit_id', 'before' => '999999', 'after' => '999998'],
        ]);
});

it('decides on held removals', function (): void {
    $sis = Sync::connect();
    $sis->addStudents(29);
    Sync::run();
    $sis->enrolments = array_slice($sis->enrolments, 0, 10);
    $run = Sync::run();
    $address = HOME."/runs/{$run->id}";

    $this->get(HOME)->assertInertia(fn ($page) => $page->where('heldRunId', $run->id));
    $this->get($address)->assertInertia(fn ($page) => $page
        ->where('holdReason', 'many_members')
        ->where('held.total', 20)
        ->where('held.groups.0.course', 'Programming'));

    $this->delete("{$address}/removals")->assertRedirect($address);
    expect($run->refresh()->status)->toBe(SyncStatus::SucceededWithoutRemovals);

    $run = Sync::run();
    $this->post(HOME."/runs/{$run->id}/removals")->assertRedirect(HOME."/runs/{$run->id}");
    expect($run->refresh()->approved_by)->toBe($this->admin->id)
        ->and($run->status)->toBe(SyncStatus::Succeeded);
});

it('lists problems with a link to where they can be solved', function (): void {
    $sis = Sync::connect();
    Sync::run();
    $user = User::query()->where('sis_person_id', 'S1')->sole();
    $user->update(['managed_by' => 'manual', 'given_name' => 'Avin']);
    $sis->units[] = new SyncedUnit('LAW', OrgUnitType::College, ['en' => ' ']);
    $sis->enrol('S2', 'CS101', null, 'auditor');
    $sis->enrol('NOBODY', 'CS101');
    $sis->courses['CS102'] = new SyncedCourse('CS102', 'T1', 'CS', 'Networks');
    Sync::run();
    unset($sis->courses['CS102']);
    Sync::run();
    $course = DB::table('courses')->pluck('id', 'sis_code');
    $this->get(HOME.'/problems')->assertOk();

    // Kinds, count, problems, and the people in them. The second request needs no people.
    $this->expectsDatabaseQueryCount(4 + 3);
    $props = $this->get(HOME.'/problems')->assertInertia(fn ($page) => $page->component('Sis::Problems')->where('pages.total', 5)->has('codes', 5));
    $problems = collect($props->inertiaProps('problems'))->keyBy('code');

    expect($problems['manual_account_kept'])->toMatchArray(['name' => 'Avin Ahmed', 'url' => "/admin/users/{$user->id}"])
        ->and($problems['role_unknown'])->toMatchArray(['name' => 'Student 2 Ahmed', 'url' => "/courses/{$course['CS101']}/members"])
        ->and($problems['course_missing'])->toMatchArray(['name' => 'Networks', 'url' => "/courses/{$course['CS102']}"])
        ->and($problems['record_invalid']['url'])->toBe('/admin/units')
        ->and($problems['person_unknown'])->toMatchArray(['name' => null, 'url' => null, 'externalId' => 'NOBODY']);

    $this->get(HOME.'/problems?code=course_missing')->assertInertia(fn ($page) => $page->has('problems', 1)->has('codes', 5));
});

it('ignores a problem and opens it again', function (): void {
    $sis = Sync::connect();
    $sis->enrol('NOBODY', 'CS101');
    Sync::run();
    $problem = SyncProblemRecord::query()->sole();

    $this->from(HOME.'/problems')->put(HOME."/problems/{$problem->id}", ['ignored' => true])->assertRedirect(HOME.'/problems');
    expect($problem->refresh()->status)->toBe(ProblemStatus::Ignored);
    $this->get(HOME.'/problems?ignored=1')->assertInertia(fn ($page) => $page->has('problems', 1));

    $this->put(HOME."/problems/{$problem->id}", ['ignored' => false]);
    expect($problem->refresh()->status)->toBe(ProblemStatus::Open);
});

describe('the connection', function (): void {
    beforeEach(function (): void {
        $this->sis = Sync::install();
        $this->form = ['driver' => 'fake', 'baseUrl' => 'https://students.example.edu/api/', 'apiKey' => 'a-long-secret-key'];
        $this->from(HOME.'/connection');
    });

    it('tries the address and key before it saves them', function (): void {
        $this->put(HOME.'/connection', $this->form)->assertRedirect(HOME.'/connection')->assertSessionHasNoErrors();
        $connection = SisConnection::query()->sole();

        expect($this->sis->calledWith?->baseUrl)->toBe('https://students.example.edu/api')
            ->and($connection->api_key)->toBe('a-long-secret-key')
            ->and(DB::table('sis_connections')->value('api_key'))->not->toContain('secret')
            ->and($connection->active_term_codes)->toBe([]);

        $this->get(HOME.'/connection')
            ->assertDontSee('a-long-secret-key')
            ->assertInertia(fn ($page) => $page
                ->component('Sis::Connection')
                ->where('systems', [['value' => 'fake', 'label' => 'Fake student system']])
                ->where('connection.keyEnd', '-key')
                ->where('connection.terms.0.code', 'T1')
                ->where('connection.updatesTitles', true)
                ->where('connection.closesMissing', false));
    });

    it('saves nothing when it does not work', function (SyncFailure $failure, string $field): void {
        $this->sis->breaksIn = 'terms';
        $this->sis->failure = $failure;

        $this->put(HOME.'/connection', $this->form)->assertSessionHasErrors([$field => __("sis.failure.{$failure->value}")]);
        expect(SisConnection::query()->count())->toBe(0);
    })->with([[SyncFailure::KeyRefused, 'apiKey'], [SyncFailure::Unreachable, 'baseUrl']]);

    it('refuses an address without encryption and an unknown connector', function (): void {
        $this->put(HOME.'/connection', [...$this->form, 'baseUrl' => 'http://students.example.edu'])->assertSessionHasErrors('baseUrl');
        $this->put(HOME.'/connection', [...$this->form, 'driver' => 'other'])->assertSessionHasErrors('driver');
    });

    it('keeps the saved key for the same address only', function (): void {
        $this->put(HOME.'/connection', $this->form);
        $this->put(HOME.'/connection', [...$this->form, 'apiKey' => ''])->assertSessionHasNoErrors();
        expect($this->sis->calledWith?->apiKey)->toBe('a-long-secret-key');

        $this->put(HOME.'/connection', [...$this->form, 'apiKey' => '', 'baseUrl' => 'https://elsewhere.example'])->assertSessionHasErrors(['apiKey' => __('sis.key_needed')]);
        expect($this->sis->calledWith->baseUrl)->toBe('https://students.example.edu/api');
    });

    it('does not show any part of a short key', function (): void {
        $this->put(HOME.'/connection', [...$this->form, 'apiKey' => 'short']);

        expect(SisConnection::query()->sole()->api_key_last4)->toBe('');
    });

    it('saves the terms and rules', function (): void {
        $this->put(HOME.'/connection', $this->form);
        $this->put(HOME.'/options', ['termCodes' => ['T1', 'T1', 'NONE'], 'updatesTitles' => false, 'closesMissing' => true])->assertRedirect(HOME.'/connection');
        $connection = SisConnection::query()->sole();

        expect($connection->active_term_codes)->toBe(['T1'])
            ->and($connection->settings)->toEqual(['updatesTitles' => false, 'closesMissing' => true]);
    });
});

it('lists no connector when there is none', function (): void {
    $this->get(HOME.'/connection')->assertInertia(fn ($page) => $page->where('systems', [])->where('connection', null));
});

it('does not start a sync twice at the same time', function (): void {
    Sync::connect();
    Queue::fake();
    $this->post(HOME.'/runs')->assertSessionHasNoErrors();
    $this->get(HOME)->assertInertia(fn ($page) => $page->where('isActive', true));
    $this->from(HOME)->post(HOME.'/runs')->assertSessionHasErrors(['sync' => __('sis.already_running')]);
});
