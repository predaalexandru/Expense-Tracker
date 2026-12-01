<?php

namespace App\Observers;

use App\Models\User;
use App\Support\DefaultCategoryProvisioner;

class UserObserver
{
    public function __construct(private readonly DefaultCategoryProvisioner $provisioner) {}

    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        $this->provisioner->provisionFor($user);
    }

    /**
     * Handle the User "updated" event.
     */
    public function updated(User $user): void
    {
        //
    }

    /**
     * Handle the User "restored" event.
     */
    public function restored(User $user): void
    {
        //
    }

    /**
     * Handle the User "force deleted" event.
     */
    public function forceDeleted(User $user): void
    {
        //
    }
}
