<?php

declare(strict_types=1);

namespace App\Modules\Orders\Policies;

use App\Models\User;
use App\Modules\Orders\Models\BasketItem;

/**
 * Blueprint: open policy (--open-policy).
 *
 * Demo only — every signed-in user can perform every action. Guests are denied.
 * Do not use in production; prefer make:crud --permissions or implement BasketItemPolicy manually.
 */
final class BasketItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, BasketItem $basketItem): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, BasketItem $basketItem): bool
    {
        return true;
    }

    public function delete(User $user, BasketItem $basketItem): bool
    {
        return true;
    }
}
