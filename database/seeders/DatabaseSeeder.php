<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /** Demo accounts for local use only. Password: "password". */
    private const DEMO_USERS = [
        ['Demo Instructor', 'instructor@netlab.test', UserRole::Instructor],
        ['Demo Student', 'student@netlab.test', UserRole::Student],
    ];

    public function run(): void
    {
        $this->call(LabSeeder::class);

        if (app()->isProduction()) {
            return;
        }

        foreach (self::DEMO_USERS as [$name, $email, $role]) {
            User::firstOrNew(['email' => $email])->forceFill([
                'name' => $name,
                'role' => $role,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ])->save();
        }
    }
}
