<?php

namespace App\Policies;

/**
 * Board memberships are managed with the board permissions.
 */
class BoardMemberPolicy extends ResourcePolicy
{
    protected string $resource = 'boards';
}
