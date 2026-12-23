<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveCouponRequest;
use App\Models\Coupon;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CouponController extends Controller implements HasMiddleware
{
    use HandlesOwnerContext;

    /**
     * Hidden at launch: switch on with FEATURE_COUPONS=true (config/features.php).
     */
    public static function middleware(): array
    {
        return [new Middleware("feature:coupons")];
    }

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $query = $owner->coupons()->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        $coupons = $query->paginate(12)->withQueryString();

        return view('owner.coupons.index', compact('owner', 'coupons'));
    }

    public function store(SaveCouponRequest $request): RedirectResponse
    {
        $owner = $this->owner();
        $validated = $request->validated();

        $coupon = Coupon::create([
            'owner_id' => $owner->id,
            'code' => $validated['code'],
            'title' => $validated['title'] ?? null,
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_order_amount' => $validated['min_order_amount'] ?? 0,
            'max_discount_amount' => $validated['max_discount_amount'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        activity_log('coupon.created', "Created promo coupon {$coupon->code}", $coupon);

        return redirect()->route('owner.coupons.index')->with('success', "Coupon {$coupon->code} created.");
    }

    public function update(SaveCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $this->authorizeOwnerRecord($coupon);
        $validated = $request->validated();

        $coupon->update([
            'code' => $validated['code'],
            'title' => $validated['title'] ?? null,
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_order_amount' => $validated['min_order_amount'] ?? 0,
            'max_discount_amount' => $validated['max_discount_amount'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        activity_log('coupon.updated', "Updated promo coupon {$coupon->code}", $coupon);

        return redirect()->route('owner.coupons.index')->with('success', "Coupon {$coupon->code} updated.");
    }

    public function toggle(Coupon $coupon): RedirectResponse
    {
        $this->authorizeOwnerRecord($coupon);
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('success', "Coupon {$coupon->code} " . ($coupon->is_active ? 'enabled' : 'disabled') . '.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $this->authorizeOwnerRecord($coupon);
        $code = $coupon->code;
        $coupon->delete();

        activity_log('coupon.deleted', "Deleted coupon {$code}", $coupon);

        return redirect()->route('owner.coupons.index')->with('success', "Coupon {$code} deleted.");
    }
}
