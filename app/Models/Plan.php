<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'tagline',
        'description',
        'base_registration_price',
        'services_addon_price',
        'analytics_leads_addon_price',
        'monthly_price',
        'yearly_price',
        'is_free',
        'verification_fee',
        'commission_percent',
        'convenience_fee_percent',
        'min_convenience_fee',
        'min_on_arrival_percent',
        'auto_approve_turfs',
        'razorpay_monthly_plan_id',
        'razorpay_yearly_plan_id',
        'razorpay_synced_at',
        'trial_days',
        'max_turfs',
        'max_grounds',
        'max_staff',
        'max_services',
        'services_enabled',
        'analytics_enabled',
        'leads_enabled',
        'custom_forms_enabled',
        'coupons_enabled',
        'whatsapp_enabled',
        'advanced_reports_enabled',
        'highlights',
        'is_popular',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'base_registration_price' => 'decimal:2',
            'services_addon_price' => 'decimal:2',
            'analytics_leads_addon_price' => 'decimal:2',
            'monthly_price' => 'decimal:2',
            'yearly_price' => 'decimal:2',
            'is_free' => 'boolean',
            'verification_fee' => 'decimal:2',
            'commission_percent' => 'decimal:2',
            'convenience_fee_percent' => 'decimal:2',
            'min_convenience_fee' => 'decimal:2',
            'min_on_arrival_percent' => 'integer',
            'auto_approve_turfs' => 'boolean',
            'razorpay_synced_at' => 'datetime',
            'services_enabled' => 'boolean',
            'analytics_enabled' => 'boolean',
            'leads_enabled' => 'boolean',
            'custom_forms_enabled' => 'boolean',
            'coupons_enabled' => 'boolean',
            'whatsapp_enabled' => 'boolean',
            'advanced_reports_enabled' => 'boolean',
            'highlights' => 'array',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function formatLimit(int $limit): string
    {
        return $limit < 0 ? 'Unlimited' : (string) $limit;
    }

    public function calculateConvenienceFee(float $chargeableBase): float
    {
        $pct = max(0.0, (float) ($this->convenience_fee_percent ?? 0));
        if ($chargeableBase <= 0 || $pct <= 0) {
            return 0.0;
        }

        $minFee = max(0.0, (float) ($this->min_convenience_fee ?? 0));

        return max($minFee, round($chargeableBase * ($pct / 100), 2));
    }

    public function calculateCommission(float $bookingValue): float
    {
        $pct = max(0.0, (float) ($this->commission_percent ?? 0));
        if ($bookingValue <= 0 || $pct <= 0) {
            return 0.0;
        }

        return round($bookingValue * ($pct / 100), 2);
    }

    public function effectiveMinOnArrivalPercent(): int
    {
        return max(0, min(100, (int) ($this->min_on_arrival_percent ?? 0)));
    }
}
