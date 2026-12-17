<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'business_name',
    'slug',
    'email',
    'phone',
    'address',
    'city',
    'state',
    'logo',
    'gst_number',
    'website',
    'bio',
    'status',
    'pending_plan_id',
    'pending_billing_cycle',
    'pending_auto_renew',
])]
class Owner extends Model
{
    use HasFactory, SoftDeletes;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function latestSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    protected function casts(): array
    {
        return [
            'pending_auto_renew' => 'boolean',
        ];
    }

    public function pendingPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'pending_plan_id');
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->with('plan')
            ->whereIn('status', ['active', 'trialing'])
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->where(function ($q) {
                $q->where('status', '!=', 'trialing')
                    ->orWhereNull('trial_ends_at')
                    ->orWhere('trial_ends_at', '>', now());
            })
            ->latest('id')
            ->first();
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function turfs(): HasMany
    {
        return $this->hasMany(Turf::class);
    }

    public function grounds(): HasMany
    {
        return $this->hasMany(Ground::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function customForms(): HasMany
    {
        return $this->hasMany(CustomForm::class);
    }

    public function formSubmissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    public function staffMembers(): HasMany
    {
        return $this->hasMany(StaffMember::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(TurfInquiry::class)->latest();
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    public function communicationSetting(): HasOne
    {
        return $this->hasOne(OwnerCommunicationSetting::class);
    }

    public function communicationTemplates(): HasMany
    {
        return $this->hasMany(CommunicationTemplate::class);
    }

    public function communicationLogs(): HasMany
    {
        return $this->hasMany(CommunicationLog::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(TurfCategory::class)->orderBy('name');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(TurfAddon::class)->orderBy('sort_order')->orderBy('id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function bookingPayments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }

    public function bookingRefunds(): HasMany
    {
        return $this->hasMany(BookingRefund::class)->latest('id');
    }

    public function slotBlocks(): HasMany
    {
        return $this->hasMany(TurfSlotBlock::class);
    }
}
