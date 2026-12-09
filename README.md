# NetLab

A Laravel app that teaches networking and web hosting on **simulated** infrastructure.
Students configure a domain, DNS, server, firewall, web service and TLS certificate, then
"visit" their site. A ten-stage request pipeline shows exactly which stage is broken and why.

Nothing touches a real server or real DNS. The simulation is plain PHP and database rows.

## Requirements

PHP 8.3+ with SQLite, Composer, Node 20.19+ or 22.12+.

## Setup

```bash
composer install
```
```bash
npm install
```
```bash
cp .env.example .env && php artisan key:generate
```
```bash
touch database/database.sqlite
```
```bash
php artisan migrate --seed
```
```bash
npm run dev
```
In a second terminal (not needed if Laravel Herd already serves the folder):
```bash
php artisan serve
```

Demo accounts, for local use only (password `password`; not created when `APP_ENV=production`):

| Role | Email |
|---|---|
| Student | student@netlab.test |
| Instructor | instructor@netlab.test |

New registrations are always students. To promote someone, set `users.role` to `instructor`.

Run the tests:
```bash
php artisan test
```

## The pipeline

| # | Stage | Fails when |
|---|---|---|
| 1 | Domain registration | not registered, or expired |
| 2 | Nameservers | registrar does not point at the provider holding the zone |
| 3 | DNS zone | no zone, or no A/AAAA/CNAME for the hostname |
| 4 | DNS resolution | wrong address, stale cache, or delegation still propagating |
| 5 | Network reachability | private or unknown IP, no route, server off |
| 6 | Firewall | port 80/443 not allowed (default deny) |
| 7 | Server and service | no web server listening on the port |
| 8 | Virtual host | no server name matches the host |
| 9 | SSL/TLS | missing, expired, wrong name, or self-signed |
| 10 | Application response | 403, 404, 500 or 502 |

The request stops at the first failure; later stages show "Not reached". A warning does not stop it.

## Architecture

```
app/Simulation/          pure, deterministic PHP (no Eloquent, no I/O, no system clock)
  State/                 LabStateSnapshot and its read-only parts
  Dns/                   DnsAnswer, DnsCache
  DnsResolver.php        authoritative vs. recursive answers, TTL, negative cache, propagation
  VirtualClock.php       lab time
  PipelineRunner.php     runs Stages/* in order
  Stages/                one class per stage (PipelineStage)
  Commands/              one class per terminal command, plus CommandRegistry
  CompletionEvaluator.php
app/Services/            load/save state, visits, terminal, registrar, instructor report
app/Http/                thin controllers and form requests
app/Policies/            LabInstancePolicy: owner changes, owner or instructor views
database/seeders/Labs/   one class per lab
resources/js/            Inertia + Vue pages and panels
```

Data flow: database rows → `LabStateRepository` → `LabStateSnapshot` → engine → report.
The engine's only inputs are the snapshot, the virtual time and the DNS cache, so every rule
can be unit tested without a database.

Each student gets their own `lab_instances` row with its own domains, servers and records.
A lab's `starting_state` JSON is copied into those tables on start and on reset.

### Time, TTL and propagation

- Every lab starts at 2026-03-02 09:00 UTC. Only the +1 hour and +1 day buttons move it.
- The public resolver caches answers for the record TTL (negative answers for 300 s).
  `dig @ns1.clouddns.test name` bypasses the cache.
- A nameserver change at the registrar takes `propagation_seconds` (default 3600) to be seen.
- Columns such as `expires_at` on domains and certificates hold virtual unix time.

### Completion

Checked on every "Visit site". A lab is complete when each required URL passes both as seen now
(with caches) and with an empty cache and finished propagation, and the lab's `expected_state`
holds. Commands used are never inspected.

## Extending

### Add a pipeline stage

1. Add a case and title to `app/Enums/StageKey.php`, in pipeline position.
2. Create a class in `app/Simulation/Stages` extending `BaseStage`; implement `key()`, `checks()`
   and `run()`. Return `pass()`, `warn()` or `fail()` with three hints (nudge, stronger, answer).
   Pass information to later stages through `PipelineContext`.
3. Add the class to `PipelineRunner::STAGES`. If it concerns the network connection, also add it
   to `CurlCommand::CONNECTION_STAGES`.
4. Add pass and fail tests to `tests/Unit/Simulation/PipelineStagesTest.php`.

The diagnosis grid is laid out five per row and wraps on its own.

### Add a terminal command

1. Implement `App\Simulation\Commands\Command` (`name`, `usage`, `description`, `run`).
2. Add the class to `CommandRegistry::COMMANDS`. It then appears in `help` and under the terminal.
3. Add tests to `tests/Unit/Simulation/CommandsTest.php`.

### Add a lab

1. Extend `Database\Seeders\Labs\LabDefinition`. Start from `$this->healthy()` and change the
   state to inject faults. Provide the story, goal, faults, hints and explanation; override
   `expectedState()` or `requiredUrls()` if needed.
2. Add the class to `LabSeeder::LABS`.
3. Run `php artisan db:seed --class=LabSeeder` (safe to repeat). Existing students see a changed
   starting state after "Reset lab".
4. Add a solving scenario to the `labs` dataset in `tests/Feature/NetLab/LabSolvabilityTest.php`.

In a starting state, relative keys such as `expires_in_days`, `nameservers_changed_ago` and a
cache entry's `expires_in` are resolved against the lab start time.

## Known limitations

- DNS: no DNSSEC, delegation of subdomains, SOA editing or reverse DNS. The resolver is one
  shared view; there are no regional differences. Only A/AAAA/CNAME affect the website.
- Only nameserver changes have a propagation delay. Record changes are delayed by caching alone.
- Certificates are issued instantly with no domain validation.
- The firewall handles incoming TCP ports only; no source addresses or outgoing rules.
- One web server answers a port; no load balancers, CDNs, proxies or HTTP→HTTPS redirects.
- The application stage is a configured condition, not real code.
- Terminal commands support a small set of options and approximate real output.
- Students cannot add servers or domains; each lab provides them.
- Instructors can view progress but cannot create labs or manage users in the UI.
