<?php

namespace App\Policies;

use App\Models\Test;
use App\Models\User;

class TestPolicy
{
    /**
     * Admin dapat melihat semua; user hanya miliknya.
     */
    public function view(User $user, Test $test): bool
    {
        return $user->isAdmin() || $test->user_id === $user->id;
    }

    public function update(User $user, Test $test): bool
    {
        return $user->id === $test->user_id;
    }

    public function delete(User $user, Test $test): bool
    {
        return $user->isAdmin() || $test->user_id === $user->id;
    }
}
