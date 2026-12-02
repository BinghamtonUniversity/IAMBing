<?php

namespace App\Policies;

use App\Models\Identity;
use App\Models\IdentityCollision;
use App\Models\Permission;
use Illuminate\Auth\Access\HandlesAuthorization;

class IdentityCollisionPolicy
{
    use HandlesAuthorization;

    public function view_in_admin(Identity $identity)
    {
        return Permission::where('identity_id', $identity->id)
            ->whereIn('permission', ['view_collisions', 'manage_collisions'])
            ->first();
    }

    public function list_search(Identity $identity)
    {
        return Permission::where('identity_id', $identity->id)
            ->whereIn('permission', ['view_collisions', 'manage_collisions'])
            ->first();
    }

    public function view_collisions(Identity $identity)
    {
        return Permission::where('identity_id', $identity->id)
            ->whereIn('permission', ['view_collisions', 'manage_collisions'])
            ->first();
    }

    public function manage_collisions(Identity $identity)
    {
        return Permission::where('identity_id', $identity->id)
            ->where('permission', 'manage_collisions')
            ->first();
    }

    public function delete(Identity $identity, IdentityCollision $collision = null)
    {
        return $this->manage_collisions($identity);
    }
}