<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PaymentGatewayController;
use App\Http\Controllers\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\TurfController as AdminTurfController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\OtpVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegistrationPaymentController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\FavouriteController as CustomerFavouriteController;
use App\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Http\Controllers\Customer\ReviewController as CustomerReviewController;
use App\Http\Controllers\Customer\SupportController as CustomerSupportController;
use App\Http\Controllers\Frontend\BookingFlowController;
use App\Http\Controllers\Frontend\ContactController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\LegalController;
use App\Http\Controllers\Frontend\VenuePolicyController;
use App\Http\Controllers\Owner\AddonController as OwnerAddonController;
use App\Http\Controllers\Owner\AnalyticsController as OwnerAnalyticsController;
use App\Http\Controllers\Owner\BookingController as OwnerBookingController;
use App\Http\Controllers\Owner\BusinessProfileController as OwnerBusinessProfileController;
use App\Http\Controllers\Owner\CategoryController as OwnerCategoryController;
use App\Http\Controllers\Owner\CommunicationController as OwnerCommunicationController;
use App\Http\Controllers\Owner\CouponController as OwnerCouponController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\EnquiryController as OwnerEnquiryController;
use App\Http\Controllers\Owner\LeadController as OwnerLeadController;
use App\Http\Controllers\Owner\PolicyController as OwnerPolicyController;
use App\Http\Controllers\Owner\PricingRuleController as OwnerPricingRuleController;
use App\Http\Controllers\Owner\ServiceController as OwnerServiceController;
use App\Http\Controllers\Owner\SlotBlockController as OwnerSlotBlockController;
use App\Http\Controllers\Owner\StaffController as OwnerStaffController;
use App\Http\Controllers\Owner\TurfController as OwnerTurfController;
use App\Http\Controllers\Owner\TurfWizardController as OwnerTurfWizardController;
use App\Http\Controllers\Owner\WalletController as OwnerWalletController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Webhook\RazorpayWebhookController;
use Illuminate\Support\Facades\Route;

// Payment Gateway Webhooks
Route::post('/webhooks/razorpay', [RazorpayWebhookController::class, 'handle'])
    ->middleware('throttle:webhooks')
    ->name('webhooks.razorpay');

// Public Website Routes
Route::get('/locations/states', [LocationController::class, 'states'])->name('locations.states');
Route::get('/locations/cities', [LocationController::class, 'cities'])->name('locations.cities');
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/turfs', [HomeController::class, 'turfs'])->name('turfs.index');
Route::get('/turfs/{turf:slug}', [HomeController::class, 'showTurf'])->name('turfs.show');
Route::post('/turfs/{turf:slug}/contact', [HomeController::class, 'submitContact'])
    ->middleware('throttle:public-contact')
    ->name('turfs.contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:public-contact')
    ->name('contact.store');

// Platform legal pages
Route::get('/terms', [LegalController::class, 'show'])->defaults('page', 'terms')->name('legal.terms');
Route::get('/privacy-policy', [LegalController::class, 'show'])->defaults('page', 'privacy-policy')->name('legal.privacy');
Route::get('/refund-policy', [LegalController::class, 'show'])->defaults('page', 'refund-policy')->name('legal.refund');

// Owner-level venue policies (shared by all of an owner's venues)
Route::get('/venues/{owner:slug}/{policy}', [VenuePolicyController::class, 'show'])
    ->whereIn('policy', ['terms', 'privacy-policy', 'refund-policy'])
    ->name('venue.policy');

Route::get('/turfs/{turf:slug}/book', [BookingFlowController::class, 'start'])->name('turfs.book');
Route::get('/turfs/{turf:slug}/availability', [BookingFlowController::class, 'availability'])
    ->middleware('throttle:public-availability')
    ->name('turfs.availability');
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/turfs/{turf:slug}/book/hold', [BookingFlowController::class, 'holdRedirect'])->name('turfs.book.hold.redirect');
    Route::post('/turfs/{turf:slug}/book/hold', [BookingFlowController::class, 'hold'])
        ->middleware('throttle:booking-actions')
        ->name('turfs.book.hold');
});

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-sensitive')->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth-sensitive')->name('register.store');

    // Registration Email OTP Verification
    Route::get('/verify-otp', [OtpVerificationController::class, 'show'])->name('otp.verify.show');
    Route::post('/verify-otp', [OtpVerificationController::class, 'verify'])->middleware('throttle:otp-actions')->name('otp.verify.submit');
    Route::post('/verify-otp/resend', [OtpVerificationController::class, 'resend'])->middleware('throttle:otp-actions')->name('otp.verify.resend');

    // Forgot & Reset Password
    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->middleware('throttle:auth-sensitive')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// One-Time Owner Signup Verification Payment Routes (₹49 anti-spam gate)
Route::prefix('owner')->name('owner.')->middleware(['auth', 'role:owner'])->group(function () {
    Route::get('/registration-checkout', [RegistrationPaymentController::class, 'show'])->name('registration.checkout');
    Route::post('/registration-checkout/pay', [RegistrationPaymentController::class, 'process'])->name('registration.pay');
});

// Shared Authenticated Profile Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Workspace notification bell & popups (owner + admin)
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

// Admin Portal Routes (Admin Only Module)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Users, Roles & Venue Governance
    Route::resource('users', UserController::class)->except(['create']);
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::get('/roles-permissions', [RolePermissionController::class, 'index'])->name('roles.index');
    Route::put('/roles-permissions', [RolePermissionController::class, 'update'])->name('roles.update');

    // Central Turf Oversight & Approvals
    Route::get('/turfs', [AdminTurfController::class, 'index'])->name('turfs.index');
    Route::get('/turfs/{turf}', [AdminTurfController::class, 'show'])->name('turfs.show');
    Route::patch('/turfs/{turf}/approve', [AdminTurfController::class, 'approve'])->name('turfs.approve');
    Route::patch('/turfs/{turf}/reject', [AdminTurfController::class, 'reject'])->name('turfs.reject');
    Route::patch('/turfs/{turf}/toggle-status', [AdminTurfController::class, 'toggleStatus'])->name('turfs.toggle-status');
    Route::delete('/turfs/{turf}', [AdminTurfController::class, 'destroy'])->name('turfs.destroy');

    // Single Payment Gateway (Razorpay) & Booking Refund / Commission Transactions
    Route::get('/payment-gateway', [PaymentGatewayController::class, 'edit'])->name('payment-gateway.edit');
    Route::put('/payment-gateway', [PaymentGatewayController::class, 'update'])->name('payment-gateway.update');
    Route::post('/payment-gateway/test', [PaymentGatewayController::class, 'test'])->name('payment-gateway.test');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{payment}/receipt', [TransactionController::class, 'show'])->name('transactions.receipt');
    Route::post('/booking-refunds/{refund}/retry', [TransactionController::class, 'retryRefund'])->name('transactions.retry-refund');

    // Marketplace Owner Payouts & KYC
    Route::get('/payouts', [AdminPayoutController::class, 'index'])->name('payouts.index');
    Route::post('/payouts/{withdrawal}/mark-paid', [AdminPayoutController::class, 'markPaid'])->name('payouts.mark-paid');
    Route::post('/payouts/{withdrawal}/reject', [AdminPayoutController::class, 'reject'])->name('payouts.reject');
    Route::patch('/owners/{owner}/kyc', [AdminPayoutController::class, 'updateKyc'])->name('owners.kyc');

    // Platform Settings & Activity Logs
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    // Website Contact Form Enquiries
    Route::get('/contact-messages', [AdminContactMessageController::class, 'index'])->name('contact-messages.index');
    Route::get('/contact-messages/{contactMessage}', [AdminContactMessageController::class, 'show'])->name('contact-messages.show');
    Route::patch('/contact-messages/{contactMessage}/status', [AdminContactMessageController::class, 'updateStatus'])->name('contact-messages.status');
    Route::delete('/contact-messages/{contactMessage}', [AdminContactMessageController::class, 'destroy'])->name('contact-messages.destroy');
});

// Owner Portal Routes (Free Commission-Only Account)
Route::prefix('owner')->name('owner.')->middleware(['auth', 'role:owner', 'owner.paid'])->group(function () {
    Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');

    // Microsite Visitor Enquiries Inbox
    Route::get('/enquiries', [OwnerEnquiryController::class, 'index'])->name('enquiries.index');
    Route::patch('/enquiries/{enquiry}/status', [OwnerEnquiryController::class, 'updateStatus'])->name('enquiries.status');

    // Business Profile & Mobile OTP Verification
    Route::get('/business-profile', [OwnerBusinessProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/business-profile', [OwnerBusinessProfileController::class, 'update'])->name('profile.update');
    Route::post('/business-profile/phone-otp', [OwnerBusinessProfileController::class, 'sendPhoneOtp'])->name('profile.phone-otp.send');
    Route::post('/business-profile/phone-otp/verify', [OwnerBusinessProfileController::class, 'verifyPhoneOtp'])->name('profile.phone-otp.verify');
    Route::get('/policies', [OwnerPolicyController::class, 'edit'])->name('policies.edit');
    Route::put('/policies', [OwnerPolicyController::class, 'update'])->name('policies.update');

    // Owner Payout Wallet & Bank Withdrawals
    Route::get('/wallet', [OwnerWalletController::class, 'index'])->name('wallet.index');
    Route::put('/wallet/payout-details', [OwnerWalletController::class, 'updatePayoutDetails'])->name('wallet.payout-details');
    Route::post('/wallet/withdraw', [OwnerWalletController::class, 'withdraw'])->name('wallet.withdraw');

    // Turfs, Grounds & 6-Step Setup Wizard
    Route::get('/turfs', [OwnerTurfController::class, 'index'])->name('turfs.index');
    Route::get('/turf-wizard', [OwnerTurfWizardController::class, 'create'])->name('turfs.wizard.create');
    Route::get('/turf-wizard/{turf}', [OwnerTurfWizardController::class, 'edit'])->name('turfs.wizard.edit');
    Route::post('/turf-wizard/{turf?}', [OwnerTurfWizardController::class, 'save'])->name('turfs.wizard.save');
    Route::get('/turfs/{turf}', [OwnerTurfController::class, 'show'])->name('turfs.show');
    Route::get('/turfs/{turf}/customize', [OwnerTurfController::class, 'editCustomization'])->name('turfs.customize');
    Route::put('/turfs/{turf}/customize', [OwnerTurfController::class, 'updateCustomization'])->name('turfs.customize.update');
    Route::patch('/turfs/{turf}/payment-rules', [OwnerTurfController::class, 'updatePaymentRules'])->name('turfs.payment-rules.update');
    Route::patch('/turfs/{turf}/toggle-status', [OwnerTurfController::class, 'toggleStatus'])->name('turfs.toggle-status');
    Route::delete('/turfs/{turf}', [OwnerTurfController::class, 'destroy'])->name('turfs.destroy');
    Route::post('/turfs/{turf}/grounds', [OwnerTurfController::class, 'storeGround'])->name('turfs.grounds.store');
    Route::put('/turfs/{turf}/grounds/{ground}', [OwnerTurfController::class, 'updateGround'])->name('turfs.grounds.update');
    Route::delete('/turfs/{turf}/grounds/{ground}', [OwnerTurfController::class, 'destroyGround'])->name('turfs.grounds.destroy');
    Route::post('/turfs/{turf}/pricing-rules', [OwnerPricingRuleController::class, 'store'])->name('turfs.pricing-rules.store');
    Route::delete('/turfs/{turf}/pricing-rules/{rule}', [OwnerPricingRuleController::class, 'destroy'])->name('turfs.pricing-rules.destroy');

    // Booking Categories, Paid Add-ons & Slot Blocks (Available on ALL Paid Owner Plans)
    Route::get('/categories', [OwnerCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [OwnerCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [OwnerCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [OwnerCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/addons', [OwnerAddonController::class, 'index'])->name('addons.index');
    Route::post('/addons', [OwnerAddonController::class, 'store'])->name('addons.store');
    Route::put('/addons/{addon}', [OwnerAddonController::class, 'update'])->name('addons.update');
    Route::post('/addons/{addon}/toggle', [OwnerAddonController::class, 'toggle'])->name('addons.toggle');
    Route::delete('/addons/{addon}', [OwnerAddonController::class, 'destroy'])->name('addons.destroy');

    Route::get('/slot-blocks', [OwnerSlotBlockController::class, 'index'])->name('blocks.index');
    Route::post('/slot-blocks', [OwnerSlotBlockController::class, 'store'])->name('blocks.store');
    Route::delete('/slot-blocks/{block}', [OwnerSlotBlockController::class, 'destroy'])->name('blocks.destroy');

    // Owner Booking Management, Manual Bookings, Calendar & Reports
    Route::get('/bookings', [OwnerBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/calendar', [OwnerBookingController::class, 'calendar'])->name('bookings.calendar');
    Route::get('/bookings/create', [OwnerBookingController::class, 'create'])->name('bookings.create');
    Route::get('/bookings/slots', [OwnerBookingController::class, 'slots'])->name('bookings.slots');
    Route::get('/bookings/reports', [OwnerBookingController::class, 'reports'])->name('bookings.reports');
    Route::post('/bookings', [OwnerBookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [OwnerBookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/status', [OwnerBookingController::class, 'updateStatus'])->name('bookings.status');
    Route::post('/bookings/{booking}/payment', [OwnerBookingController::class, 'recordPayment'])->name('bookings.payment');
    Route::post('/bookings/{booking}/cancel', [OwnerBookingController::class, 'cancel'])->name('bookings.cancel');

    // Services Module (Unlocked for all active owners)
    Route::get('/services', [OwnerServiceController::class, 'index'])->name('services.index');
    Route::post('/services', [OwnerServiceController::class, 'store'])->name('services.store');
    Route::put('/services/{service}', [OwnerServiceController::class, 'update'])->name('services.update');
    Route::patch('/services/{service}/toggle', [OwnerServiceController::class, 'toggleStatus'])->name('services.toggle');
    Route::delete('/services/{service}', [OwnerServiceController::class, 'destroy'])->name('services.destroy');

    // Staff & Attendance Management
    Route::get('/staff', [OwnerStaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [OwnerStaffController::class, 'store'])->name('staff.store');
    Route::put('/staff/{staffMember}', [OwnerStaffController::class, 'update'])->name('staff.update');
    Route::patch('/staff/{staffMember}/toggle', [OwnerStaffController::class, 'toggleStatus'])->name('staff.toggle');
    Route::delete('/staff/{staffMember}', [OwnerStaffController::class, 'destroy'])->name('staff.destroy');
    Route::post('/staff/attendance', [OwnerStaffController::class, 'markAttendance'])->name('staff.attendance');

    // Promo Coupons (Unlocked for all active owners)
    Route::get('/coupons', [OwnerCouponController::class, 'index'])->name('coupons.index');
    Route::post('/coupons', [OwnerCouponController::class, 'store'])->name('coupons.store');
    Route::put('/coupons/{coupon}', [OwnerCouponController::class, 'update'])->name('coupons.update');
    Route::patch('/coupons/{coupon}/toggle', [OwnerCouponController::class, 'toggle'])->name('coupons.toggle');
    Route::delete('/coupons/{coupon}', [OwnerCouponController::class, 'destroy'])->name('coupons.destroy');

    // Lead CRM Pipeline (Unlocked for all active owners)
    Route::get('/leads', [OwnerLeadController::class, 'index'])->name('leads.index');
    Route::post('/leads', [OwnerLeadController::class, 'store'])->name('leads.store');
    Route::put('/leads/{lead}', [OwnerLeadController::class, 'update'])->name('leads.update');
    Route::patch('/leads/{lead}/stage', [OwnerLeadController::class, 'updateStage'])->name('leads.stage');
    Route::post('/leads/{lead}/notes', [OwnerLeadController::class, 'addNote'])->name('leads.notes.store');
    Route::delete('/leads/{lead}', [OwnerLeadController::class, 'destroy'])->name('leads.destroy');

    // Analytics & CSV Export (Unlocked for all active owners)
    Route::get('/analytics', [OwnerAnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/export', [OwnerAnalyticsController::class, 'exportCsv'])->name('analytics.export');

    // Communications: SMTP Email & Templates
    Route::get('/communications', [OwnerCommunicationController::class, 'index'])->name('communications.index');
    Route::put('/communications/smtp', [OwnerCommunicationController::class, 'updateSmtp'])->name('communications.smtp');
    Route::post('/communications/test-email', [OwnerCommunicationController::class, 'sendTestEmail'])->name('communications.test-email');
    Route::put('/communications/templates/{template}', [OwnerCommunicationController::class, 'updateTemplate'])->name('communications.templates.update');
});

// Customer Panel & 5-Step Checkout Routes (Free Customer Account)
Route::prefix('customer')->name('customer.')->middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');

    // Multi-step Booking Checkout & Customer Bookings
    Route::get('/bookings/checkout/{booking}/details', [BookingFlowController::class, 'details'])->name('bookings.checkout.details');
    Route::post('/bookings/checkout/{booking}/details', [BookingFlowController::class, 'saveDetails'])->name('bookings.checkout.details.save');
    Route::get('/bookings/checkout/{booking}/payment', [BookingFlowController::class, 'payment'])->name('bookings.checkout.payment');
    Route::post('/bookings/checkout/{booking}/razorpay-order', [BookingFlowController::class, 'createRazorpayOrder'])->name('bookings.checkout.razorpay-order');
    Route::post('/bookings/checkout/{booking}/payment', [BookingFlowController::class, 'completePayment'])->name('bookings.checkout.payment.complete');
    Route::get('/bookings/{booking}/confirmation', [BookingFlowController::class, 'confirmation'])->name('bookings.confirmation');

    Route::get('/bookings', [CustomerBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [CustomerBookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/cancel', [CustomerBookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/repeat', [CustomerBookingController::class, 'repeat'])->name('bookings.repeat');

    // Saved / Favourite Turfs
    Route::get('/favourites', [CustomerFavouriteController::class, 'index'])->name('favourites.index');
    Route::post('/favourites/{turf}/toggle', [CustomerFavouriteController::class, 'toggle'])->name('favourites.toggle');

    // Venue Reviews & 5-Star Ratings
    Route::get('/reviews', [CustomerReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews', [CustomerReviewController::class, 'store'])->name('reviews.store');
    Route::put('/reviews/{review}', [CustomerReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/reviews/{review}', [CustomerReviewController::class, 'destroy'])->name('reviews.destroy');

    // Support Tickets & Conversation Thread
    Route::get('/support', [CustomerSupportController::class, 'index'])->name('support.index');
    Route::post('/support', [CustomerSupportController::class, 'store'])->name('support.store');
    Route::get('/support/{ticket}', [CustomerSupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [CustomerSupportController::class, 'reply'])->name('support.reply');
    Route::patch('/support/{ticket}/close', [CustomerSupportController::class, 'close'])->name('support.close');

    // Player Profile & Preferences
    Route::get('/profile', [CustomerProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');
});
