<?php

namespace App\Observers;

use App\Models\User;
use App\Models\Card;

class UserObserver
{
    /**
     * Create a default empty card for new individual users.
     * Runs for all registration methods: email, Google, Apple, etc.
     */
    public function created(User $user): void
    {
        if ($user->type !== 'individual') {
            return;
        }

        Card::createDefaultForUser($user);
    }
}
