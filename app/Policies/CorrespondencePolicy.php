<?php

namespace App\Policies;

use App\Models\Correspondence;
use App\Models\User;

class CorrespondencePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Correspondence');
    }

    public function view(User $user, Correspondence $correspondence): bool
    {
        return $user->can('View:Correspondence');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Correspondence');
    }

    public function update(User $user, Correspondence $correspondence): bool
    {
        return $user->can('Update:Correspondence');
    }

    public function manageDisposition(User $user, Correspondence $correspondence): bool
    {
        return $this->view($user, $correspondence) && $user->can('ManageDisposition:Correspondence');
    }

    public function followUpDisposition(User $user, Correspondence $correspondence): bool
    {
        return $this->view($user, $correspondence) && $user->can('FollowUpDisposition:Correspondence');
    }
}
