<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Coupon codes customers can enter on the payment page. */
class CouponController extends Controller
{
    public function index()
    {
        $coupons = Coupon::with('course')->latest()->get();
        $used = Order::whereNotNull('coupon_code')->where('status', 'paid')->selectRaw('coupon_code, count(*) as total, sum(discount) as discount')->groupBy('coupon_code')->get()->keyBy('coupon_code');

        return view('admin.coupons.index', ['coupons' => $coupons, 'used' => $used]);
    }

    public function create()
    {
        return view('admin.coupons.form', ['coupon' => new Coupon(['type' => 'percent', 'is_active' => true]), 'courses' => Course::orderBy('title')->get()]);
    }

    public function store(Request $request)
    {
        Coupon::create($this->validated($request));

        return redirect()->route('admin.coupons.index')->with('status', 'Coupon created.');
    }

    public function edit(Coupon $coupon)
    {
        return view('admin.coupons.form', ['coupon' => $coupon, 'courses' => Course::orderBy('title')->get()]);
    }

    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($this->validated($request, $coupon));

        return redirect()->route('admin.coupons.index')->with('status', 'Coupon saved.');
    }

    public function destroy(Coupon $coupon)
    {
        // A coupon that has been used is switched off, so the orders that used it keep their record.
        if (Order::where('coupon_code', $coupon->code)->exists()) {
            $coupon->update(['is_active' => false]);

            return back()->with('status', 'This coupon has been used, so it was switched off instead of deleted.');
        }

        $coupon->delete();

        return back()->with('status', 'Coupon deleted.');
    }

    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge(['code' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0.01', $request->input('type') === 'percent' ? 'max:100' : 'max:99999999'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'expires_on' => ['nullable', 'date'],
        ], ['code.regex' => 'Use only letters, numbers, hyphens and underscores in the code.', 'value.max' => 'A percentage cannot be more than 100.']);

        return $data + ['is_active' => $request->boolean('is_active')];
    }
}
