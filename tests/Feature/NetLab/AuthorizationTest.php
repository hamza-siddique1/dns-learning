<?php

use App\Models\Lab;
use App\Models\User;
use App\Services\LabInstanceService;
use Database\Seeders\LabSeeder;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->seed(LabSeeder::class);
    $this->owner = User::factory()->create();
    $this->intruder = User::factory()->create();
    $this->instructor = User::factory()->instructor()->create();
    $lab = Lab::where('slug', 'wrong-a-record')->sole();
    $this->instance = app(LabInstanceService::class)->start($this->owner, $lab);
    $this->other = app(LabInstanceService::class)->start($this->intruder, $lab);
});

/** Every route that changes a lab instance. */
function writeRequests($instance): array
{
    $domain = $instance->domains()->sole();
    $record = $domain->records()->first();
    $server = $instance->servers()->sole();
    $service = $server->services()->sole();
    $rule = $server->rules()->first();
    $vhost = $server->virtualHosts()->sole();
    $certificate = $server->certificates()->sole();

    return [
        ['post', route('instances.visit', $instance)],
        ['post', route('instances.clock', $instance)],
        ['post', route('instances.reset', $instance)],
        ['post', route('instances.hints', $instance)],
        ['post', route('instances.terminal', $instance)],
        ['delete', route('instances.terminal.clear', $instance)],
        ['patch', route('instances.domains.update', [$instance, $domain])],
        ['post', route('instances.domains.renew', [$instance, $domain])],
        ['post', route('instances.domains.zone', [$instance, $domain])],
        ['post', route('instances.records.store', [$instance, $domain])],
        ['put', route('instances.records.update', [$instance, $domain, $record])],
        ['delete', route('instances.records.destroy', [$instance, $domain, $record])],
        ['patch', route('instances.servers.update', [$instance, $server])],
        ['post', route('instances.services.store', [$instance, $server])],
        ['patch', route('instances.services.update', [$instance, $server, $service])],
        ['post', route('instances.rules.store', [$instance, $server])],
        ['delete', route('instances.rules.destroy', [$instance, $server, $rule])],
        ['post', route('instances.vhosts.store', [$instance, $server])],
        ['put', route('instances.vhosts.update', [$instance, $server, $vhost])],
        ['delete', route('instances.vhosts.destroy', [$instance, $server, $vhost])],
        ['post', route('instances.certificates.store', [$instance, $server])],
        ['delete', route('instances.certificates.destroy', [$instance, $server, $certificate])],
    ];
}

test('guests are sent to the login page', function () {
    $this->get(route('labs.index'))->assertRedirect(route('login'));
    $this->get(route('instances.show', $this->instance))->assertRedirect(route('login'));
});

test('another student cannot view or change an instance', function (string $actor) {
    $user = $this->{$actor};
    $before = $this->instance->refresh()->state_version;

    foreach (writeRequests($this->instance) as [$method, $url]) {
        $this->actingAs($user)->{$method}($url)->assertForbidden();
    }

    expect($this->instance->refresh()->state_version)->toBe($before);
})->with(['intruder', 'instructor']);

test('a student cannot view another student\'s instance', function () {
    $this->actingAs($this->intruder)->get(route('instances.show', $this->instance))->assertForbidden();
});

test('someone else\'s rows cannot be reached through your own instance', function () {
    $domain = $this->instance->domains()->sole();
    $server = $this->instance->servers()->sole();
    $mine = $this->other->servers()->sole();
    $this->actingAs($this->intruder);

    $this->post(route('instances.domains.renew', [$this->other, $domain]))->assertNotFound();
    $this->patch(route('instances.servers.update', [$this->other, $server]), ['status' => 'stopped'])->assertNotFound();
    $this->delete(route('instances.certificates.destroy', [$this->other, $mine, $server->certificates()->sole()]))->assertNotFound();
});

test('a virtual host cannot use another server\'s certificate', function () {
    $mine = $this->other->servers()->sole();
    $theirs = $this->instance->servers()->sole()->certificates()->sole();

    $this->actingAs($this->intruder)->put(route('instances.vhosts.update', [$this->other, $mine, $mine->virtualHosts()->sole()]), [
        'web_server' => 'nginx', 'server_name' => 'florist.test', 'aliases' => '', 'document_root' => '/var/www/florist',
        'app_state' => 'healthy', 'uses_php' => false, 'is_default' => true, 'certificate_id' => $theirs->id,
    ])->assertSessionHasErrors('certificate_id');
});

test('instructors can see progress and open a student lab read-only', function () {
    $this->actingAs($this->owner)->post(route('instances.visit', $this->instance), ['url' => 'https://florist.test/']);
    $this->actingAs($this->instructor);

    $this->get(route('dashboard'))->assertRedirect(route('instructor.index'));
    $this->get(route('instructor.index'))->assertInertia(fn (Page $page) => $page->component('Instructor/Index')->has('students', 2));
    $this->get(route('instructor.student', $this->owner))->assertInertia(fn (Page $page) => $page
        ->component('Instructor/Student')
        ->where('labs.0.stuck_stage', 'DNS resolution')
        ->where('labs.0.last_failure.title', 'DNS resolution'));
    $this->get(route('instances.show', $this->instance))->assertInertia(fn (Page $page) => $page->where('readOnly', true));
});

test('students cannot open the instructor area', function () {
    $this->actingAs($this->owner);

    $this->get(route('instructor.index'))->assertForbidden();
    $this->get(route('instructor.student', $this->intruder))->assertForbidden();
});

test('nobody can register themselves as an instructor', function () {
    $this->post('/register', [
        'name' => 'Sneaky', 'email' => 'sneaky@example.test', 'role' => 'instructor',
        'password' => 'password', 'password_confirmation' => 'password',
    ]);

    expect(User::where('email', 'sneaky@example.test')->sole()->isInstructor())->toBeFalse();
});
