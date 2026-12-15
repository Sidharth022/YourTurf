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
}
