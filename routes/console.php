<?php

use App\Actions\ConfirmOnlinePayment;
use App\Models\ActivityLog;
use App\Models\CourierCheck;
use App\Models\Payment;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Runs inside the scheduler. Schedule::command() starts another program, which Hostinger does not let PHP do.
Schedule::call(fn () => Artisan::call('model:prune', ['--model' => [ActivityLog::class, CourierCheck::class]]))->name('prune-activity')->daily();

// Payments of customers who closed the page before they came back to the shop.
Schedule::call(function () {
    Payment::query()->whereNull('paid_at')->whereBetween('created_at', [now()->subDay(), now()->subMinutes(5)])->oldest('updated_at')->limit(20)->get()
        ->each(function (Payment $payment) {
            $payment->touch(); // The ones asked longest ago go first next time.
            rescue(fn () => app(ConfirmOnlinePayment::class)->handle($payment));
        });
})->name('check-payments')->everyTenMinutes();
