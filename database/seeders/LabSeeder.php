<?php

namespace Database\Seeders;

use App\Models\Lab;
use Illuminate\Database\Seeder;

class LabSeeder extends Seeder
{
    /** In the order students see them. */
    public const LABS = [
        Labs\FirstLookLab::class,
        Labs\WrongARecordLab::class,
        Labs\WrongNameserversLab::class,
        Labs\MissingRootRecordLab::class,
        Labs\DnsPropagationLab::class,
        Labs\BlockedPortLab::class,
        Labs\NginxStoppedLab::class,
        Labs\VirtualHostLab::class,
        Labs\ExpiredCertificateLab::class,
        Labs\MultiFaultLab::class,
    ];

    public function run(): void
    {
        foreach (self::LABS as $index => $class) {
            $definition = new $class;

            Lab::updateOrCreate(['slug' => $definition->slug()], $definition->attributes($index + 1));
        }
    }
}
