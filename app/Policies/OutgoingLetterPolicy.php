<?php

namespace App\Policies;

use App\Models\OutgoingLetter;
use App\Models\User;

class OutgoingLetterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(User::SISUMAKU_ROLES);
    }

    public function view(User $user, OutgoingLetter $letter): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('tu');
    }

    public function update(User $user, OutgoingLetter $letter): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, OutgoingLetter $letter): bool
    {
        return false;
    }
}
