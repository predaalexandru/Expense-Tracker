<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use LogicException;

/**
 * @template TModel of User
 *
 * @extends Builder<TModel>
 */
class UserBuilder extends Builder
{
    public function delete(): never
    {
        throw new LogicException('Users must be deleted through UserDeletionService.');
    }

    public function truncate(): never
    {
        throw new LogicException('Users must be deleted through UserDeletionService.');
    }
}
