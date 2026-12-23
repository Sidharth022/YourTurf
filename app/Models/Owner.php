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
    'phone_verified_at',
    'phone_otp_code',
    'phone_otp_expires_at',
    'address',
    'city',
    'state',
    'logo',
    'gst_number',
    'pan_number',
    'bank_account_holder',
    'bank_account_number',
    'bank_ifsc',
    'upi_id',
    'kyc_status',
    'kyc_verified_at',
    'kyc_notes',
    'website',
    'bio',
    'status',
    'verification_fee_paid',
    'pending_plan_id',
    'pending_billing_cycle',
    'pending_auto_renew',
    'terms_conditions',
    'terms_updated_at',
    'privacy_policy',
    'privacy_updated_at',
    'refund_policy',
    'refund_updated_at',
])]
class Owner extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Owner-level public policies. Key = URL segment used on the public page.
     *
     * @var array<string, array{column: string, updated: string, title: string, short: string, icon: string}>
     */
    public const POLICIES = [
        'terms' => [
            'column' => 'terms_conditions',
            'updated' => 'terms_updated_at',
            'title' => 'Terms & Conditions',
            'short' => 'Terms',
            'icon' => 'bi-file-earmark-text',
        ],
        'privacy-policy' => [
            'column' => 'privacy_policy',
            'updated' => 'privacy_updated_at',
            'title' => 'Privacy Policy',
            'short' => 'Privacy',
            'icon' => 'bi-shield-lock',
        ],
        'refund-policy' => [
            'column' => 'refund_policy',
            'updated' => 'refund_updated_at',
            'title' => 'Refund & Return Policy',
            'short' => 'Refunds',
            'icon' => 'bi-arrow-counterclockwise',
        ],
    ];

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
            'phone_verified_at' => 'datetime',
            'phone_otp_expires_at' => 'datetime',
            'verification_fee_paid' => 'boolean',
            'bank_account_number' => 'encrypted',
            'kyc_verified_at' => 'datetime',
            'terms_updated_at' => 'datetime',
            'privacy_updated_at' => 'datetime',
            'refund_updated_at' => 'datetime',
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

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(OwnerWalletTransaction::class)->latest('id');
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(OwnerWithdrawal::class)->latest('id');
    }

    public function pendingBalance(): float
    {
        return max(0.0, round((float) $this->walletTransactions()->sum('pending_delta'), 2));
    }

    public function availableBalance(): float
    {
        return max(0.0, round((float) $this->walletTransactions()->sum('available_delta'), 2));
    }

    public function totalCreditedEarnings(): float
    {
        return round((float) $this->walletTransactions()->where('type', 'credit_booking')->sum('pending_delta'), 2);
    }

    public function totalWithdrawn(): float
    {
        return round((float) $this->withdrawals()->where('status', 'paid')->sum('amount'), 2);
    }

    public function payoutReady(): bool
    {
        return ! empty($this->bank_account_holder)
            && ! empty($this->bank_account_number)
            && ! empty($this->bank_ifsc)
            && ! empty($this->pan_number)
            && $this->kyc_status !== 'flagged';
    }

    /** Owner-written policy HTML (already sanitized on save), or null when not written yet. */
    public function policyHtml(string $policy): ?string
    {
        $column = self::POLICIES[$policy]['column'] ?? null;
        $html = $column ? trim((string) $this->{$column}) : '';

        return $html !== '' ? $html : null;
    }

    public function policyUpdatedAt(string $policy): ?\Carbon\CarbonInterface
    {
        $column = self::POLICIES[$policy]['updated'] ?? null;

        return $column ? $this->{$column} : null;
    }

    public function maskedBankAccount(): string
    {
        $acc = trim((string) $this->bank_account_number);
        if ($acc === '') {
            return 'Not set';
        }

        return strlen($acc) <= 4 ? $acc : str_repeat('•', max(4, strlen($acc) - 4)) . substr($acc, -4);
    }
}
