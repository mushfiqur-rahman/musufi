<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons.index', ['coupons' => Coupon::query()->latest()->paginate(25)]);
    }

    public function create(): View
    {
        return $this->form(new Coupon(['type' => CouponType::Percent, 'per_customer' => 1, 'min_subtotal' => 0, 'is_active' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        $coupon = Coupon::query()->create($this->validated($request));
        ActivityLog::record('coupon.create', $coupon->code);

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created.');
    }

    public function edit(Coupon $coupon): View
    {
        return $this->form($coupon);
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($this->validated($request, $coupon));
        ActivityLog::record('coupon.update', $coupon->code);

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon saved.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();
        ActivityLog::record('coupon.delete', $coupon->code);

        return back()->with('success', 'Coupon deleted. Old orders keep their discount.');
    }

    private function form(Coupon $coupon): View
    {
        return view('admin.coupons.form', ['coupon' => $coupon, 'types' => CouponType::cases()]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge(['code' => mb_strtoupper(trim((string) $request->string('code')))]);
        $percent = $request->input('type') === CouponType::Percent->value;
        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Z0-9-]+$/D', Rule::unique('coupons')->ignore($coupon)],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['exclude_if:type,free_delivery', 'required', 'integer', 'min:1', 'max:'.($percent ? 90 : 100000)],
            'min_subtotal' => ['required', 'integer', 'min:0', 'max:1000000'],
            'max_discount' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'per_customer' => ['required', 'integer', 'min:1', 'max:1000'],
            'is_active' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:200'],
        ], ['code.regex' => 'Use only English letters, numbers and hyphens in the code.']);

        return $data + ['value' => 0];
    }
}
