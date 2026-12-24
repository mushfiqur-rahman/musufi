<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Rules for customers and their own orders. Staff use permissions, see App\Enums\Permission. */
class OrderPolicy
{
    /** Answers "not found", so nobody can learn which order numbers exist. */
    public function view(User $user, Order $order): Response
    {
        return $order->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function cancel(User $user, Order $order): Response
    {
        return $order->user_id === $user->id && $order->canBeCancelledByCustomer()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function requestReturn(User $user, Order $order): Response
    {
        return $order->user_id === $user->id && $order->canRequestReturn()
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
