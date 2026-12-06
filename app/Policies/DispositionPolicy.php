<?php

namespace App\Policies;

use App\Enums\SisumakuIncomingLetterStatus;
use App\Models\Disposition;
use App\Models\User;

class DispositionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(User::SISUMAKU_ROLES);
    }

    public function view(User $user, Disposition $disposition): bool
    {
        return $this->viewAny($user);
    }

    public function followUp(User $user, Disposition $disposition): bool
    {
        return $user->hasRole('tu')
            && $disposition->incomingLetter->status === SisumakuIncomingLetterStatus::Disposed
            && $disposition->completed_at === null;
    }
}
