<?php

namespace App\Policies;

use App\Models\LabInstance;
use App\Models\User;

class LabInstancePolicy
{
    /** Instructors may look at any student's lab. */
    public function view(User $user, LabInstance $instance): bool
    {
        return $this->owns($user, $instance) || $user->isInstructor();
    }

    /** Only the owner may change anything. */
    public function update(User $user, LabInstance $instance): bool
    {
        return $this->owns($user, $instance);
    }

    private function owns(User $user, LabInstance $instance): bool
    {
        return $instance->user_id === $user->id;
    }
}
