<?php

use App\Enums\AppState;
use App\Enums\CertificateIssuer;
use App\Enums\FirewallAction;
use App\Enums\ProgressStatus;
use App\Enums\RecordType;
use App\Enums\ServerStatus;
use App\Enums\ServiceStatus;
use App\Enums\ServiceType;
use App\Enums\StageStatus;
use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columns ending in "_at" that are unsigned integers hold VIRTUAL unix time
 * (the lab clock), not real time. Stage columns are plain strings cast to the
 * StageKey enum, so adding a pipeline stage needs no migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        $values = fn (string $enum) => array_column($enum::cases(), 'value');

        Schema::table('users', function (Blueprint $table) use ($values) {
            $table->enum('role', $values(UserRole::class))->default(UserRole::Student->value)->index();
        });

        Schema::create('labs', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('difficulty');
            $table->unsignedSmallInteger('position')->index();
            $table->unsignedSmallInteger('xp');
            $table->boolean('guided')->default(false);
            $table->text('story');
            $table->text('goal');
            $table->text('explanation');
            $table->json('required_urls');
            $table->json('starting_state');
            $table->json('faults');
            $table->json('expected_state');
            $table->json('hints');
            $table->timestamps();
        });

        Schema::create('lab_instances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('virtual_time');
            $table->unsignedInteger('propagation_seconds')->default(3600);
            $table->unsignedInteger('state_version')->default(1);
            $table->json('dns_cache')->nullable();
            $table->json('last_report')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'lab_id']);
        });

        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_instance_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('registered')->default(true);
            $table->unsignedBigInteger('expires_at');
            $table->json('nameservers');
            $table->json('previous_nameservers')->nullable();
            $table->unsignedBigInteger('nameservers_changed_at')->nullable();
            $table->string('dns_provider');
            $table->json('provider_nameservers');
            $table->boolean('has_zone')->default(true);
            $table->timestamps();
            $table->unique(['lab_instance_id', 'name']);
        });

        Schema::create('dns_records', function (Blueprint $table) use ($values) {
            $table->id();
            $table->foreignId('domain_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', $values(RecordType::class));
            $table->string('value');
            $table->unsignedInteger('ttl')->default(3600);
            $table->unsignedSmallInteger('priority')->nullable();
            $table->timestamps();
            $table->index(['domain_id', 'name', 'type']);
        });

        Schema::create('servers', function (Blueprint $table) use ($values) {
            $table->id();
            $table->foreignId('lab_instance_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->string('name');
            $table->string('ipv4');
            $table->string('ipv6')->nullable();
            $table->enum('status', $values(ServerStatus::class))->default(ServerStatus::Running->value);
            $table->boolean('network_reachable')->default(true);
            $table->boolean('is_target')->default(false);
            $table->timestamps();
            $table->unique(['lab_instance_id', 'key']);
        });

        Schema::create('services', function (Blueprint $table) use ($values) {
            $table->id();
            $table->foreignId('server_id')->constrained()->cascadeOnDelete();
            $table->enum('type', $values(ServiceType::class));
            $table->enum('status', $values(ServiceStatus::class))->default(ServiceStatus::Stopped->value);
            $table->json('ports');
            $table->timestamps();
            $table->unique(['server_id', 'type']);
        });

        Schema::create('firewall_rules', function (Blueprint $table) use ($values) {
            $table->id();
            $table->foreignId('server_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('port');
            $table->enum('action', $values(FirewallAction::class));
            $table->timestamps();
            $table->unique(['server_id', 'port']);
        });

        Schema::create('certificates', function (Blueprint $table) use ($values) {
            $table->id();
            $table->foreignId('server_id')->constrained()->cascadeOnDelete();
            $table->string('common_name');
            $table->json('sans');
            $table->enum('issuer', $values(CertificateIssuer::class));
            $table->unsignedBigInteger('issued_at');
            $table->unsignedBigInteger('expires_at');
            $table->timestamps();
        });

        Schema::create('virtual_hosts', function (Blueprint $table) use ($values) {
            $table->id();
            $table->foreignId('server_id')->constrained()->cascadeOnDelete();
            $table->foreignId('certificate_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('web_server', [ServiceType::Nginx->value, ServiceType::Apache->value]);
            $table->string('server_name');
            $table->json('aliases');
            $table->string('document_root');
            $table->enum('app_state', $values(AppState::class))->default(AppState::Healthy->value);
            $table->boolean('uses_php')->default(false);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->index(['server_id', 'server_name']);
        });

        Schema::create('simulation_events', function (Blueprint $table) use ($values) {
            $table->id();
            $table->foreignId('lab_instance_id')->constrained()->cascadeOnDelete();
            $table->string('type')->index();
            $table->string('stage')->nullable();
            $table->enum('status', $values(StageStatus::class))->nullable();
            $table->string('message', 500);
            $table->unsignedBigInteger('virtual_time');
            $table->timestamps();
            $table->index(['lab_instance_id', 'id']);
        });

        Schema::create('command_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_instance_id')->constrained()->cascadeOnDelete();
            $table->string('command');
            $table->text('output');
            $table->unsignedSmallInteger('exit_code')->default(0);
            $table->unsignedBigInteger('virtual_time');
            $table->timestamps();
            $table->index(['lab_instance_id', 'id']);
        });

        Schema::create('lab_progress', function (Blueprint $table) use ($values) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_id')->constrained()->cascadeOnDelete();
            $table->enum('status', $values(ProgressStatus::class))->default(ProgressStatus::InProgress->value);
            $table->string('stuck_stage')->nullable();
            $table->unsignedInteger('visits')->default(0);
            $table->unsignedSmallInteger('xp_awarded')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'lab_id']);
        });

        Schema::create('hints_used', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_instance_id')->constrained()->cascadeOnDelete();
            $table->string('stage');
            $table->unsignedTinyInteger('level');
            $table->timestamps();
            $table->unique(['lab_instance_id', 'stage']);
        });
    }

    public function down(): void
    {
        foreach (['hints_used', 'lab_progress', 'command_history', 'simulation_events', 'virtual_hosts', 'certificates', 'firewall_rules', 'services', 'servers', 'dns_records', 'domains', 'lab_instances', 'labs'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
