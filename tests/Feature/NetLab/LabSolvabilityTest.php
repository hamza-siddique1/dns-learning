<?php

use App\Enums\ProgressStatus;
use App\Enums\StageKey;
use App\Models\Lab;
use App\Models\LabInstance;
use App\Models\User;
use App\Services\LabInstanceService;
use App\Simulation\VirtualClock;
use Database\Seeders\LabSeeder;

beforeEach(function () {
    $this->seed(LabSeeder::class);
    $this->student = User::factory()->create();
    $this->actingAs($this->student);
});

function startLab(string $slug): LabInstance
{
    test()->post(route('labs.start', $slug))->assertRedirect();

    return LabInstance::where('user_id', test()->student->id)->whereRelation('lab', 'slug', $slug)->sole();
}

function browse(LabInstance $instance, ?string $url = null): array
{
    test()->post(route('instances.visit', $instance), ['url' => $url ?? $instance->lab->required_urls[0]])->assertSessionHasNoErrors();

    return $instance->refresh()->last_report;
}

function advanceClock(LabInstance $instance, int $seconds = 3600): void
{
    test()->post(route('instances.clock', $instance), ['seconds' => $seconds])->assertSessionHasNoErrors();
}

function isCompleted(LabInstance $instance): bool
{
    return $instance->labProgressQuery()->sole()->status === ProgressStatus::Completed;
}

function setARecord(LabInstance $instance, string $name, string $ip = '203.0.113.10'): void
{
    $domain = $instance->domains()->sole();
    $record = $domain->records()->where(['name' => $name, 'type' => 'A'])->first();
    $data = ['name' => $name, 'type' => 'A', 'value' => $ip, 'ttl' => 3600];

    ($record
        ? test()->put(route('instances.records.update', [$instance, $domain, $record]), $data)
        : test()->post(route('instances.records.store', [$instance, $domain]), $data)
    )->assertSessionHasNoErrors();
}

function startNginx(LabInstance $instance): void
{
    $server = $instance->servers()->where('key', 'web')->sole();
    $service = $server->services()->where('type', 'nginx')->sole();

    test()->patch(route('instances.services.update', [$instance, $server, $service]), ['status' => 'running'])->assertSessionHasNoErrors();
}

function issueCertificate(LabInstance $instance, string $issuer = 'lets_encrypt'): void
{
    $server = $instance->servers()->where('key', 'web')->sole();
    $domain = $instance->domains()->sole()->name;

    test()->post(route('instances.certificates.store', [$instance, $server]), [
        'common_name' => $domain,
        'sans' => "{$domain} www.{$domain}",
        'issuer' => $issuer,
        'valid_days' => 90,
        'virtual_host_id' => $server->virtualHosts()->sole()->id,
    ])->assertSessionHasNoErrors();
}

/** slug => [first failing stage, steps that solve the lab] */
dataset('labs', [
    'wrong A record' => ['wrong-a-record', StageKey::Resolution, function (LabInstance $i) {
        setARecord($i, '@');
        setARecord($i, 'www');
        advanceClock($i);
    }],
    'wrong nameservers' => ['wrong-nameservers', StageKey::Nameservers, function (LabInstance $i) {
        test()->patch(route('instances.domains.update', [$i, $i->domains()->sole()]), ['nameservers' => "ns1.clouddns.test\nns2.clouddns.test"])->assertSessionHasNoErrors();
        expect(browse($i)['failed_stage'])->toBe('resolution');
        advanceClock($i);
    }],
    'missing root record' => ['missing-root-record', StageKey::Zone, fn (LabInstance $i) => setARecord($i, '@')],
    'propagation' => ['dns-propagation', StageKey::Resolution, function (LabInstance $i) {
        foreach (range(1, 3) as $hour) {
            advanceClock($i);
        }
        expect(browse($i)['failed_stage'])->toBe('resolution');
        advanceClock($i);
    }],
    'blocked port' => ['blocked-https', StageKey::Firewall, function (LabInstance $i) {
        $server = $i->servers()->sole();
        test()->post(route('instances.rules.store', [$i, $server]), ['port' => 443, 'action' => 'allow'])->assertSessionHasNoErrors();
    }],
    'nginx stopped' => ['nginx-stopped', StageKey::Service, fn (LabInstance $i) => startNginx($i)],
    'virtual host' => ['wrong-virtual-host', StageKey::VirtualHost, function (LabInstance $i) {
        $server = $i->servers()->sole();
        $vhost = $server->virtualHosts()->where('server_name', 'pottrey.test')->sole();
        test()->put(route('instances.vhosts.update', [$i, $server, $vhost]), [
            'web_server' => 'nginx', 'server_name' => 'pottery.test', 'aliases' => 'www.pottery.test',
            'document_root' => '/var/www/pottery', 'app_state' => 'healthy', 'uses_php' => false,
            'is_default' => false, 'certificate_id' => $vhost->certificate_id,
        ])->assertSessionHasNoErrors();
    }],
    'expired certificate' => ['expired-certificate', StageKey::Ssl, function (LabInstance $i) {
        issueCertificate($i, 'self_signed');
        expect(browse($i)['failed_stage'])->toBe('ssl');
        issueCertificate($i);
    }],
    'multi fault' => ['multi-fault', StageKey::Service, function (LabInstance $i) {
        startNginx($i);
        expect(browse($i)['failed_stage'])->toBe('ssl')->and(isCompleted($i))->toBeFalse();
        issueCertificate($i);
    }],
]);

test('each broken lab fails at the expected stage and can be solved', function (string $slug, StageKey $stage, Closure $solve) {
    $instance = startLab($slug);

    foreach ($instance->lab->required_urls as $url) {
        browse($instance, $url);
    }

    $report = browse($instance);
    expect(isCompleted($instance))->toBeFalse()
        ->and($instance->labProgressQuery()->sole()->stuck_stage)->toBe($stage)
        ->and($instance->lab->faults[0]['stage'])->toBe($stage->value);

    // The missing-root lab breaks only one of its URLs, which is the first.
    expect($report['failed_stage'])->toBe($stage->value);

    $solve($instance);
    $report = browse($instance);

    expect($report['passed'])->toBeTrue()
        ->and(collect($report['completion']['checks'])->where('passed', false)->all())->toBe([])
        ->and(isCompleted($instance))->toBeTrue()
        ->and($instance->labProgressQuery()->sole()->xp_awarded)->toBe($instance->lab->xp);
})->with('labs');

test('the guided lab completes on a successful visit', function () {
    $instance = startLab('first-look');
    expect(isCompleted($instance))->toBeFalse();

    expect(browse($instance)['passed'])->toBeTrue()->and(isCompleted($instance))->toBeTrue();
});

test('ten labs are seeded and seeding twice does not duplicate them', function () {
    $this->seed(LabSeeder::class);

    expect(Lab::count())->toBe(10);
});

test('the database seeder creates the demo accounts', function () {
    $this->seed();

    expect(User::where('email', 'instructor@netlab.test')->sole()->isInstructor())->toBeTrue()
        ->and(User::where('email', 'student@netlab.test')->sole()->isInstructor())->toBeFalse();
});

test('XP is awarded once and completion survives later breakage', function () {
    $instance = startLab('nginx-stopped');
    startNginx($instance);
    browse($instance);
    browse($instance);

    $server = $instance->servers()->sole();
    $this->patch(route('instances.servers.update', [$instance, $server]), ['status' => 'stopped']);
    browse($instance);

    expect(isCompleted($instance))->toBeTrue()
        ->and((int) $this->student->labProgress()->sum('xp_awarded'))->toBe(100)
        ->and($instance->events()->where('type', 'completed')->count())->toBe(1);
});

test('moving the server to the wrong record does not count as solving the lab', function () {
    $instance = startLab('wrong-a-record');
    $server = $instance->servers()->sole();
    $this->patch(route('instances.servers.update', [$instance, $server]), ['ipv4' => '198.51.100.23'])->assertSessionHasNoErrors();

    expect(browse($instance)['passed'])->toBeTrue()->and(isCompleted($instance))->toBeFalse();
});

test('reset restores the starting state and the clock but keeps progress', function () {
    $instance = startLab('nginx-stopped');
    startNginx($instance);
    advanceClock($instance, 86400);
    browse($instance);
    $this->post(route('instances.terminal', $instance), ['command' => 'dig museum.test']);

    $this->post(route('instances.reset', $instance))->assertRedirect();
    $instance->refresh();

    expect($instance->virtual_time)->toBe(VirtualClock::START)
        ->and($instance->servers()->sole()->services()->sole()->status->value)->toBe('stopped')
        ->and($instance->last_report)->toBeNull()
        ->and($instance->dns_cache)->toBe([])
        ->and($instance->commands()->count())->toBe(0)
        ->and(isCompleted($instance))->toBeTrue()
        ->and($instance->domains()->count())->toBe(1);
});

test('starting a lab twice reuses the instance', function () {
    expect(startLab('first-look')->id)->toBe(startLab('first-look')->id);
});

test('two students never share state', function () {
    $mine = startLab('nginx-stopped');
    $other = app(LabInstanceService::class)->start(User::factory()->create(), $mine->lab);
    startNginx($mine);

    expect($other->servers()->sole()->services()->sole()->status->value)->toBe('stopped');
});
