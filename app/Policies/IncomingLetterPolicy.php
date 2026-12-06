<?php

namespace App\Policies;

use App\Enums\SisumakuIncomingLetterStatus;
use App\Models\IncomingLetter;
use App\Models\User;

class IncomingLetterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(User::SISUMAKU_ROLES);
    }

    public function view(User $user, IncomingLetter $letter): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('tu');
    }

    public function update(User $user, IncomingLetter $letter): bool
    {
        return $this->create($user) && $letter->status === SisumakuIncomingLetterStatus::Recorded;
    }

    public function submit(User $user, IncomingLetter $letter): bool
    {
        return $this->update($user, $letter);
    }

    public function issueDisposition(User $user, IncomingLetter $letter): bool
    {
        return $user->hasAnyRole(User::SISUMAKU_ISSUER_ROLES)
            && $letter->status === SisumakuIncomingLetterStatus::AwaitingDisposition;
    }

    public function delete(User $user, IncomingLetter $letter): bool
    {
        return false;
    }
}
