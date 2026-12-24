<?php

namespace App\Http\Controllers\Account;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $closed = [OrderStatus::Delivered, OrderStatus::Returned, OrderStatus::Cancelled];

        return view('account.dashboard', [
            'recent' => $user->orders()->with('items')->latest()->limit(5)->get(),
            'totalOrders' => $user->orders()->count(),
            'openOrders' => $user->orders()->whereNotIn('status', $closed)->count(),
            'wishCount' => $user->wishlist()->count(),
        ]);
    }
}
