<?php

use App\Models\Lab;
use App\Models\User;
use App\Services\LabInstanceService;
use App\Simulation\VirtualClock;
use Database\Seeders\LabSeeder;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->seed(LabSeeder::class);
    $this->student = User::factory()->create();
    $this->instance = app(LabInstanceService::class)->start($this->student, Lab::where('slug', 'wrong-a-record')->sole());
    $this->domain = $this->instance->domains()->sole();
    $this->server = $this->instance->servers()->sole();
    $this->actingAs($this->student);
});

test('the lab list and lab page render', function () {
    $this->get(route('labs.index'))->assertInertia(fn (Page $page) => $page->component('Labs/Index')->has('labs', 10));

    $this->get(route('instances.show', $this->instance))->assertInertia(fn (Page $page) => $page
        ->component('Labs/Show')->where('readOnly', false)->where('lab.explanation', null)->has('state.domains.0.records', 4));
});

test('hints are revealed one at a time and never sent early', function () {
    $this->post(route('instances.visit', $this->instance), ['url' => 'https://florist.test/']);
    $stage = fn () => $this->get(route('instances.show', $this->instance))->viewData('page')['props']['report']['stages'][3];

    expect($stage()['hints'])->toBe([])->and($stage()['hint_count'])->toBe(3);

    foreach ([1, 2, 3, 3] as $expected) {
        $this->post(route('instances.hints', $this->instance), ['stage' => 'resolution'])->assertSessionHasNoErrors();
        expect($stage()['hints'])->toHaveCount($expected);
    }

    expect($stage()['hints'][0])->toBe($this->instance->lab->hints['resolution'][0]);
});

test('there are no hints for a stage without a problem', function () {
    $this->post(route('instances.visit', $this->instance), ['url' => 'https://florist.test/']);

    $this->post(route('instances.hints', $this->instance), ['stage' => 'zone'])->assertSessionHasErrors('stage');
});

test('a change marks the last diagnosis as out of date', function () {
    $this->post(route('instances.visit', $this->instance), ['url' => 'https://florist.test/']);
    $this->post(route('instances.domains.renew', [$this->instance, $this->domain]));

    $this->get(route('instances.show', $this->instance))->assertInertia(fn (Page $page) => $page->where('report.stale', true));
});

test('visit rejects a malformed address', function () {
    $this->post(route('instances.visit', $this->instance), ['url' => 'not a url'])->assertSessionHasErrors('url');
});

test('the clock only accepts the offered steps', function () {
    $this->post(route('instances.clock', $this->instance), ['seconds' => -3600])->assertSessionHasErrors('seconds');

    expect($this->instance->refresh()->virtual_time)->toBe(VirtualClock::START);
});

test('DNS records are validated', function (array $data, string $field) {
    $this->post(route('instances.records.store', [$this->instance, $this->domain]), [
        'name' => 'shop', 'type' => 'A', 'value' => '203.0.113.10', 'ttl' => 3600, ...$data,
    ])->assertSessionHasErrors($field);
})->with([
    'bad IPv4' => [['value' => '999.1.1.1'], 'value'],
    'bad IPv6' => [['type' => 'AAAA'], 'value'],
    'TTL too low' => [['ttl' => 1], 'ttl'],
    'bad type' => [['type' => 'PTR'], 'type'],
    'CNAME at root' => [['name' => '@', 'type' => 'CNAME', 'value' => 'a.test'], 'type'],
    'CNAME beside A' => [['name' => 'www', 'type' => 'CNAME', 'value' => 'a.test'], 'type'],
    'duplicate' => [['name' => '@', 'value' => '198.51.100.23'], 'value'],
    'bad name' => [['name' => 'a b'], 'name'],
]);

test('record names are stored relative to the zone', function () {
    $this->post(route('instances.records.store', [$this->instance, $this->domain]), [
        'name' => 'Shop.Florist.test.', 'type' => 'CNAME', 'value' => 'florist.test.', 'ttl' => 300,
    ])->assertSessionHasNoErrors();

    expect($this->domain->records()->where('type', 'CNAME')->sole()->only(['name', 'value']))->toBe(['name' => 'shop', 'value' => 'florist.test']);
});

test('a nameserver change starts propagation and reverting it cancels', function () {
    $route = route('instances.domains.update', [$this->instance, $this->domain]);

    $this->patch($route, ['nameservers' => ['ns1.parking.test']]);
    expect($this->domain->refresh()->previous_nameservers)->toBe(['ns1.clouddns.test', 'ns2.clouddns.test']);

    $this->patch($route, ['nameservers' => ['ns1.clouddns.test', 'ns2.clouddns.test']]);
    expect($this->domain->refresh()->previous_nameservers)->toBeNull();
});

test('a second web server cannot take a busy port', function () {
    $this->post(route('instances.services.store', [$this->instance, $this->server]), ['type' => 'apache'])->assertSessionHasNoErrors();
    $apache = $this->server->services()->where('type', 'apache')->sole();

    $this->patch(route('instances.services.update', [$this->instance, $this->server, $apache]), ['status' => 'running'])
        ->assertSessionHasErrors('status');
    $this->post(route('instances.services.store', [$this->instance, $this->server]), ['type' => 'apache'])->assertSessionHasErrors('type');
});

test('a firewall port has a single rule that can be removed', function () {
    $route = route('instances.rules.store', [$this->instance, $this->server]);
    $this->post($route, ['port' => 443, 'action' => 'deny']);
    $rule = $this->server->rules()->where('port', 443)->sole();

    expect($rule->action->value)->toBe('deny');
    $this->post($route, ['port' => 70000, 'action' => 'allow'])->assertSessionHasErrors('port');
    $this->delete(route('instances.rules.destroy', [$this->instance, $this->server, $rule]));
    expect($this->server->rules()->where('port', 443)->exists())->toBeFalse();
});

test('server addresses are validated', function () {
    $this->patch(route('instances.servers.update', [$this->instance, $this->server]), ['ipv4' => 'abc'])->assertSessionHasErrors('ipv4');
});

test('virtual hosts and certificates can be added and removed', function () {
    $this->post(route('instances.vhosts.store', [$this->instance, $this->server]), [
        'web_server' => 'nginx', 'server_name' => 'shop.florist.test', 'aliases' => '', 'document_root' => '/var/www/shop',
        'app_state' => 'healthy', 'uses_php' => false, 'is_default' => true,
    ])->assertSessionHasNoErrors();
    expect($this->server->virtualHosts()->where('is_default', true)->count())->toBe(1);

    $certificate = $this->server->certificates()->sole();
    $this->delete(route('instances.certificates.destroy', [$this->instance, $this->server, $certificate]));
    expect($this->server->virtualHosts()->whereNotNull('certificate_id')->count())->toBe(0);
});

test('the terminal runs commands, stores history and updates the resolver cache', function () {
    $this->post(route('instances.terminal', $this->instance), ['command' => 'dig florist.test'])->assertSessionHasNoErrors();

    expect($this->instance->commands()->sole()->output)->toContain('198.51.100.23')
        ->and($this->instance->refresh()->dns_cache)->toHaveKey('florist.test|A');

    $this->delete(route('instances.terminal.clear', $this->instance));
    expect($this->instance->commands()->count())->toBe(0);
});

test('non-text input is rejected with a validation error', function () {
    $this->post(route('instances.visit', $this->instance), ['url' => ['x']])->assertSessionHasErrors('url');
    $this->post(route('instances.records.store', [$this->instance, $this->domain]), ['name' => ['x'], 'type' => 'A', 'value' => ['y'], 'ttl' => 60])
        ->assertSessionHasErrors(['name', 'value']);
    $this->post(route('instances.vhosts.store', [$this->instance, $this->server]), ['server_name' => ['x']])->assertSessionHasErrors('server_name');
    $this->post(route('instances.certificates.store', [$this->instance, $this->server]), ['common_name' => ['x']])->assertSessionHasErrors('common_name');
});
