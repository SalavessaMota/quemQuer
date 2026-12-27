<?php

namespace App\Policies;

use App\Models\Interest;
use App\Models\User;

class InterestPolicy
{
    /**
     * Only the donor of the item can answer a request.
     */
    public function respond(User $user, Interest $interest): bool
    {
        return $interest->item->isOwnedBy($user);
    }

    /**
     * Only the requester can withdraw a request.
     */
    public function withdraw(User $user, Interest $interest): bool
    {
        return $interest->user_id === $user->id;
    }
}
