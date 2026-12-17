# Turf Management SaaS – Revised 10-Phase Development Plan

**Technology Stack:** Laravel 13 + MySQL + Bootstrap 5 + Blade + Vanilla JavaScript  
**Architecture:** Single-Database Multi-Tenant SaaS (Owner-Isolated)  
**User Roles:** Admin, Owner, Customer *(+ Optional Owner Staff Sub-role in Phase 08)*  
**Development Style:** Simple, readable, standard Laravel (Controllers, Eloquent Models, Helpers, focused Services, Blade Templates). **No Tailwind CSS, no Livewire/Inertia/React/Vue, no heavy over-engineered patterns.**

---

## 1. Core Architectural Decisions (Locked Before Phase 01)

| Area | Decision |
| :--- | :--- |
| **Multi-Tenancy** | **Single Database with `owner_id` isolation.** Every tenant-owned table (`turfs`, `services`, `bookings`, `booking_slots`, `payments`, `staff`, `leads`, `coupons`) carries an indexed `owner_id` column, protected by an Eloquent `BelongsToOwner` trait/scope and route middleware. |
| **Frontend & UI** | **100% Blade Templates + Bootstrap 5 + Vanilla JavaScript (`fetch`).** Zero Tailwind CSS, zero React/Vue/Livewire. Clean custom Laravel Auth views (do not install Breeze/Jetstream with Tailwind). |
| **Public Website & Discovery** | Public static pages (Home, About, Contact, Pricing) + **Dynamic Turf Listing** (search/filter) + **Turf Detail Page with integrated Booking Process**. Guests browse freely and only **login/register as a Customer at booking confirmation/payment time**. |
| **Booking Timing Engine** | **24-hour clock with 30-minute minimum slot granularity** (up to 48 slots/day, supporting 24x7 turfs). **Multi-select slot picking** allows customers to choose any duration (e.g., 2 hours = 4 slots, 3 hours = 6 slots, 5 hours = 10 slots) with live pricing per 30-min block. |
| **Payment Gateway** | **Single Payment Gateway** (e.g., **Razorpay**) across the platform. Platform Subscription payments and Customer Booking payments are tracked in **separate tables/ledgers** (`subscription_payments` vs `booking_payments`), with encrypted credentials and mandatory webhook verification. |
| **Plan-Based Access** | Owners subscribe to Admin-defined SaaS Plans. Feature flags and resource caps (`max_turfs`, `max_staff`, `max_services`, `whatsapp_enabled`, `custom_forms_enabled`) are checked via simple helper functions (`plan_limit_reached()`, `plan_allows()`). |
| **Data Safety & Queues** | `SoftDeletes` on core models (`users`, `owners`, `turfs`, `services`, `bookings`, `plans`). Database queue driver (`jobs` table) configured in Phase 01 for emails/WhatsApp/webhooks. Consistent timezone handling (`Asia/Kolkata` default + per-turf timezone support). |

---

## 2. Recommended Laravel 13 Project Structure

Keep the codebase clean and easy for any Laravel developer to maintain:

```text
app/
├── Helpers/
│   ├── common_helper.php        # settings(), format_currency(), activity_log()
│   ├── plan_helper.php          # plan_allows(), plan_remaining_limit()
│   └── slot_helper.php          # generate_30min_slots(), format_24h_range()
├── Http/
│   ├── Controllers/
│   │   ├── Auth/                # Login, Register, Forgot/Reset Password
│   │   ├── Frontend/            # Static pages, Turf Listing, Turf Detail, Checkout
│   │   ├── Admin/               # Admin Dashboard, Users, Plans, Turfs, Settings
│   │   ├── Owner/               # Wizard, Turfs, Services, Forms, Bookings, Staff, Reports
│   │   └── Customer/            # Customer Dashboard, My Bookings, Profile, Reviews
│   └── Middleware/
│       ├── RoleMiddleware.php
│       ├── EnsureOwnerActive.php
│       └── CheckPlanLimit.php
├── Models/                      # Standard Eloquent Models + BelongsToOwner trait
└── Services/                    # Only where business logic is complex:
    ├── AvailabilityService.php  # 30-min 24h slot calculation + overlap check
    ├── PricingService.php       # Base / Peak / Weekend / Offer calculation
    ├── PaymentService.php       # Single gateway API & webhook verification
    └── NotificationService.php  # Email & WhatsApp queued dispatches

resources/views/
├── layouts/
│   ├── frontend.blade.php       # Public website layout (Bootstrap 5)
│   ├── auth.blade.php           # Clean Bootstrap 5 Auth layout
│   └── dashboard.blade.php      # Common Admin/Owner/Customer layout (header, sidebar, footer)
├── frontend/                    # Home, About, Contact, Turf Listing, Turf Detail + Booking UI
├── admin/
├── owner/
├── customer/
└── partials/                    # Reusable Bootstrap 5 modals, alerts, navbar, sidebar
```

---

## 3. Detailed Phase-by-Phase Execution Plan

---

### PHASE 01 – Project Foundation, Multi-Tenancy & Authentication

**Objective:** Set up the Laravel 13 codebase, MySQL database, Bootstrap 5 layouts, multi-tenant data isolation, and clean custom authentication.

**Key Tables:** `users`, `owners` (tenant profiles), `activity_logs`, `jobs`, `password_reset_tokens`

**Tasks:**
- Install **Laravel 13**, configure `.env`, MySQL connection, app timezone, and `php artisan storage:link`.
- Enable Laravel `database` queue driver (`jobs` table) and `SoftDeletes` convention.
- Autoload custom helper files (`app/Helpers/*.php`) in `composer.json`.
- Set up **Bootstrap 5** (CSS/JS bundle + Bootstrap Icons) with clean Blade layouts:
  - `layouts/frontend.blade.php` (Public website header & footer)
  - `layouts/auth.blade.php` (Login/Register layout)
  - `layouts/dashboard.blade.php` (Common header, dynamic role-based sidebar, footer, flash toast alerts)
- Build standard **Authentication Controllers & Blade Views** (NO Tailwind/Breeze):
  - Login, Register (Customer & Owner registration flows), Forgot/Reset Password.
- Implement Role-Based Access Control (`admin`, `owner`, `customer`) and route protection middleware (`role:admin`, `role:owner`, `role:customer`).
- Create **Multi-Tenancy Foundation**:
  - `owners` table linked to `users`.
  - `BelongsToOwner` model trait + `current_owner()` helper so Owners strictly read/write only their own records.
- Implement User Profile Management (name, email, phone, avatar upload, password change).
- Set up `activity_log()` helper to log key actions (logins, approvals, bookings, payments).
- Create starter dashboards for Admin, Owner, and Customer.

**Deliverables:**
- Working Laravel 13 + Bootstrap 5 application.
- Clean custom authentication & 3 separate dashboards.
- Multi-tenant `owner_id` isolation architecture ready for all future modules.

---

### PHASE 02 – Admin Panel, Platform Settings & Turf Approval

**Objective:** Build the centralized SaaS Admin control panel to manage users, roles/permissions, platform branding, and turf approvals.

**Key Tables:** `roles`, `permissions`, `role_permissions`, `settings`

**Modules:**
1. **Admin Dashboard:**
   - Total users, total owners, total customers, total registered turfs (pending/approved), active subscriptions, total bookings, platform revenue summary.
2. **User Management:**
   - List, search, and filter users by role and status.
   - Add, edit, view details, activate/deactivate, and soft-delete users.
3. **Role & Module Permission Management:**
   - Simple database-backed permissions (`role_permissions`) for Admin, Owner, and Customer modules.
   - Clean `$user->hasPermission('module.action')` helper & middleware check.
4. **Platform Settings:**
   - Website name, logo, favicon, contact email/phone, address, footer text, default currency, GST/tax settings.
   - Cached `setting('key')` helper.
5. **Central Turf Oversight:**
   - View all registered turfs across all owners.
   - Approve / Reject / Suspend owner-submitted turfs (with rejection reason).
   - Admin ability to edit or manage any turf directly.
6. **Activity Log Viewer:**
   - Searchable audit log list in Admin Panel showing who did what and when.

**Deliverables:**
- Fully functional Admin Panel.
- Centralized user, permission, settings, and turf governance.

---

### PHASE 03 – SaaS Plans, Owner Subscriptions & Single Payment Gateway

**Objective:** Build SaaS monetization first so every Owner operates under an active Plan with enforced feature & resource limits before onboarding their turfs.

**Key Tables:** `plans`, `subscriptions`, `subscription_payments`, `payment_gateway_settings`

**Modules:**
1. **Plans Management (Admin):**
   - Create/Edit/Toggle active subscription plans.
   - Monthly & Yearly pricing, trial period (days).
   - Numeric resource limits: `max_turfs`, `max_grounds`, `max_staff`, `max_services`.
   - Feature flags: `custom_forms_enabled`, `whatsapp_enabled`, `advanced_reports_enabled`, `coupons_enabled`.
2. **Single Payment Gateway Setup (Admin):**
   - Configure the **single platform payment gateway** (e.g., Razorpay: Key ID, Secret Key encrypted via Laravel `Crypt`, Webhook Secret, Test/Live mode toggle).
   - Build reusable `PaymentService` for order creation, signature verification, and webhook handling.
3. **Owner Subscription Management:**
   - Plan selection & checkout page for Owners (Free Trial / Paid Plan).
   - Subscription lifecycle: `trialing`, `active`, `expired`, `cancelled`.
   - Upgrade/downgrade, manual Admin plan assignment, renewal, and expiry reminders.
   - Build `plan_allows('feature')` and `plan_limit_reached('turfs')` helpers + middleware.
4. **Platform Billing & Invoices:**
   - `subscription_payments` ledger (strictly separate from customer booking payments).
   - Printable Bootstrap 5 subscription invoices & payment receipts.
   - Failed payment tracking & webhook event logs.

**Deliverables:**
- Complete SaaS Plans & Owner Subscription system.
- Working Single Payment Gateway integration + Plan Limit Enforcement helpers.

---

### PHASE 04 – Owner Panel & Turf Setup Wizard

**Objective:** Allow subscribed Owners to configure their business and submit turfs for Admin approval through a resumable multi-step Bootstrap 5 wizard.

**Key Tables:** `turfs`, `turf_images`, `turf_operating_hours`, `turf_holidays`, `turf_pricing_rules`

**Owner Setup Wizard (Supports "Save Draft & Continue Later" via `wizard_step`):**

- **Step 1 – Business Information:**
  - Business name, owner contact details, email, phone, address, city/state, business logo.
- **Step 2 – Turf Information:**
  - Checked against Plan's `max_turfs` limit.
  - Turf name, slug, description, gallery images, full address/city/Google Map link, amenities (parking, floodlights, washroom, etc.), available sports, ground type (5v5, 7v7, box cricket, etc.), capacity.
- **Step 3 – Operating Hours & 30-Min Slot Configuration:**
  - Day-wise opening & closing times in **24-hour format** (e.g., `06:00` to `23:00`, or `00:00` to `24:00` for 24x7 operation).
  - Minimum slot duration locked/defaulted to **30 minutes** (48 slots max per 24 hours).
  - Weekly holidays & custom date closures (maintenance/festivals).
- **Step 4 – Pricing Configuration:**
  - Base rate per **30-min slot** (and hourly display equivalent).
  - Peak-hour pricing rules (e.g., `18:00–22:00` higher rate).
  - Weekend pricing rules (Saturday/Sunday rates).
  - Custom date/slot override pricing & special offers.
- **Step 5 – Booking Rules & Policies:**
  - Payment mode allowed: Full payment, Partial/Advance payment (% or fixed amount), or Pay at Turf (if enabled).
  - Cancellation policy & cutoff hours before slot start.
  - Auto-confirm vs Manual Owner approval setting.
  - Maximum days in advance a customer can book.
- **Step 6 – Review & Submit for Approval:**
  - Preview turf summary & public page preview.
  - Save as Draft, or **Submit for Admin Approval** (`pending_approval` -> Admin approves -> `published`).

*(Note: Services, Staff, and Email/WhatsApp notifications are managed in their dedicated phases below instead of being duplicated or blocked inside this wizard.)*

**Deliverables:**
- Resumable 6-step Owner Onboarding Wizard.
- Clean Turf, Operating Hours (24h/30-min), and Dynamic Pricing database structure.

---

### PHASE 05 – Services, Dynamic Booking Forms & Lead Capture

**Objective:** Enable Owners to manage Turf Services and build custom Bootstrap 5 enquiry/booking forms (gated by Plan features).

**Key Tables:** `services`, `booking_forms`, `booking_form_fields`, `form_submissions`

**Modules:**
1. **Services Management (Standard CRUD Entity):**
   - Checked against Plan's `max_services` limit.
   - Fields: Title, unique slug, description, featured image, gallery, base/override price per 30-min slot, minimum duration (in multiples of 30 mins, e.g., 30, 60, 90, 120 mins), assigned turf(s), SEO meta title & description, publish/draft status.
2. **Dynamic Booking Form Builder (Plan-Gated: `custom_forms_enabled`):**
   - Pure Blade + Bootstrap 5 + Vanilla JS form builder (reorderable fields).
   - Supported fields: Text, Email, Phone, Dropdown, Radio buttons, Checkboxes, Date picker, Time/Notes, Number of Players, Special Requirements.
   - Configure required/optional rules, custom success message, and assign forms to specific Services or Turfs.
   - Live form preview in Bootstrap 5.
3. **Form Submissions / Enquiries:**
   - Capture public form submissions tagged with `owner_id` and `turf_id`.
   - Owner view of all incoming submissions & enquiry details.

**Deliverables:**
- Complete Services module.
- Reusable Dynamic Booking Form Builder + Submission storage.

---

### PHASE 06 – Public Website, 30-Min Multi-Select Availability Engine & Bookings

**Objective:** Launch the customer-facing static & dynamic website, implement the 24-hour 30-minute multi-select slot booking engine with double-booking prevention, and give Owners full booking management.

**Key Tables:** `bookings`, `booking_slots`, `booking_form_answers`

**Modules:**
1. **Public Frontend Website (Blade + Bootstrap 5 + Vanilla JS):**
   - **Static Pages:** Home (hero search, featured turfs, how it works, owner CTA), About Us, Contact Us (enquiry form), Pricing Plans (for prospective owners), Terms & Privacy Policy.
   - **Dynamic Turf Listing Page:** Displays all Admin-approved, active turfs. Search & filter by City/Location, Sport, Ground Type, Price Range, and Amenities.
   - **Turf Detail Page + Embedded Booking Process:**
     - Turf gallery, amenities, sports, operating hours, location, services, and reviews.
     - **Interactive Date & 30-Min Multi-Select Slot Picker (24-Hour Format):**
       - Select Date + Service (optional/required per turf).
       - AJAX `fetch()` loads real-time availability in **30-minute intervals** (`00:00–00:30` through `23:30–24:00` within operating hours).
       - Color-coded slots: Available, Booked, Closed/Past, Selected.
       - **Multi-Select Support:** Customers click multiple 30-min slots (e.g., 4 slots = 2 hours, 6 slots = 3 hours, 10 slots = 5 hours — configurable option to require contiguous blocks or allow multiple ranges).
       - Live summary panel calculates total hours/minutes and exact breakdown price (base + peak + weekend pricing).
       - Renders attached dynamic form fields (if configured).
     - **Login-at-Booking Flow:** Customers browse & pick slots as guests; clicking "Confirm & Proceed to Book" checks auth — if not logged in, prompts a clean Bootstrap 5 Login/Quick-Register modal (or redirects back preserving selected slots in session) so they authenticate as a Customer smoothly.
2. **Availability & Concurrency Engine (`AvailabilityService`):**
   - Evaluates: Turf operating hours, 30-min intervals, weekly holidays, custom closure dates, advance booking window, existing active bookings, and (once Phase 08 is added) staff availability.
   - **Bulletproof Double-Booking Prevention:**
     - Every booked 30-min block is stored as an individual row in `booking_slots` (`turf_id`, `booking_date`, `slot_start`, `slot_end`, `active_lock` flag).
     - MySQL **Unique Index** on `(turf_id, booking_date, slot_start, active_lock)` where `active_lock = 1` (set to `NULL` on cancelled/refunded bookings).
     - Checkout runs inside `DB::transaction()` with `lockForUpdate()`, guaranteeing zero race-condition double-bookings even under simultaneous clicks.
3. **Owner Booking Management:**
   - List view + Calendar view (Day / Week / Month views built cleanly with Bootstrap 5 + Vanilla JS).
   - Filter by Turf, Service, Date, and Booking Status.
   - Create manual/walk-in bookings using the exact same 30-min multi-select slot engine.
   - Approve/reject pending bookings, edit notes, cancel bookings (automatically releases `booking_slots` locks).
   - **Booking Statuses:** `pending`, `confirmed`, `paid`, `partially_paid`, `cancelled`, `completed`, `refunded`.

**Deliverables:**
- Live Public Website (Static + Dynamic Turf Listing + Detail-Page Booking).
- Real-time 24h / 30-min multi-select booking engine with DB-level overlap protection.
- Complete Owner booking dashboard & calendar.

---

### PHASE 07 – Booking Payments, Offline Collections & Financial Reports

**Objective:** Process customer booking payments through the single payment gateway, record offline cash/UPI payments, and provide Owner financial reporting.

**Key Tables:** `booking_payments`, `refunds`

**Modules:**
1. **Customer Online Booking Checkout (Single Gateway):**
   - Integrates with `PaymentService` (configured in Phase 03) — supporting **Full Payment** or **Advance/Partial Payment** based on the turf's booking policy.
   - Server-side payment signature & webhook verification (never trust frontend payment callbacks alone).
   - Temporary slot hold (e.g., 10-minute checkout lock) released automatically via scheduled command if payment is abandoned.
   - Clear separation of Platform Subscription ledger (`subscription_payments`) vs Customer Booking ledger (`booking_payments`), plus platform commission / owner payout tracking if platform collects centrally.
2. **Offline & Balance Payment Recording (Owner):**
   - Record Cash, UPI, or Card-at-Turf payments.
   - Collect remaining balance on `partially_paid` bookings.
   - Track refunds (`refunds` table) and generate printable Bootstrap 5 HTML/PDF receipts.
3. **Owner Financial Dashboard & Reports (`advanced_reports_enabled` for deeper analytics):**
   - Total revenue, Daily & Monthly revenue charts/tables.
   - Pending balance collections & refund summary.
   - Turf-wise and Service-wise revenue breakdown + CSV export.

**Deliverables:**
- End-to-end online + offline booking payment system.
- Financial reports & printable payment receipts.

---

### PHASE 08 – Staff Management, Lead CRM & Automated Communications

**Objective:** Add operational tools for Owners: staff scheduling, enquiry-to-booking lead conversion, and queued Email/WhatsApp notifications.

**Key Tables:** `staff`, `staff_shifts`, `staff_attendance`, `leads`, `lead_notes`, `communication_logs`

**Modules:**
1. **Staff Management (Plan-Gated: `max_staff`):**
   - Add/edit staff members, assign to specific turf(s).
   - Configure shifts, working days, and availability (optionally linked to Availability Engine if a turf requires staff presence).
   - Basic staff attendance log & restricted staff booking view access.
   - Staff-wise handled booking reports.
2. **Lead Management CRM:**
   - Turns Phase 05 form submissions into manageable Leads.
   - Status pipeline: `new`, `contacted`, `interested`, `converted`, `lost`.
   - Internal notes, assign lead to staff member, **1-click Convert Lead to Booking**.
3. **Email Notifications & Integration (Queued via Laravel Jobs):**
   - Automated booking confirmation, cancellation, payment receipt, and reminder emails via standard Laravel Mail (SMTP / customizable Blade email templates per owner).
   - Optional Gmail OAuth/SMTP connection for owner-branded replies + email history log.
4. **WhatsApp Business Cloud API Integration (Plan-Gated: `whatsapp_enabled`):**
   - Connect Owner/Platform WhatsApp Cloud API credentials (encrypted).
   - Approved template notifications: Booking confirmation, Booking reminder (via Laravel Scheduler cron), Cancellation alert, New enquiry notification.
   - Delivery status tracking (`sent`, `delivered`, `failed`) & unified Communication History timeline per customer.

*(Note: Meta WhatsApp Business verification can take 1–3 weeks; start template submission before reaching Phase 08.)*

**Deliverables:**
- Staff scheduling & lead conversion CRM.
- Automated Email & WhatsApp notification system with logs.

---

### PHASE 09 – Customer Portal & Retention Features

**Objective:** Provide Customers with a clean self-service portal and retention tools. Split cleanly into **9A (Core Portal)** and **9B (Retention Add-ons)** so core launch isn't delayed.

**Key Tables:** `reviews`, `coupons`, `coupon_usages`, `support_tickets` *(+ `memberships`, `loyalty_points` in 9B)*

**Part 9A – Core Customer Portal (Included in MVP Launch):**
1. **Customer Dashboard:**
   - Upcoming bookings count, completed bookings, pending balance dues, quick "Book Again" shortcuts.
2. **My Bookings & Details:**
   - Filterable tabs: All, Upcoming, Completed, Cancelled.
   - Booking detail page: Reference ID, turf info, exact 30-min slots booked, payment breakdown, downloadable receipt, and Cancellation request (respecting Owner's cutoff policy).
3. **Customer Profile:**
   - Update name, email, phone, profile picture, and password.
4. **Booking Rescheduling & Repeat Booking:**
   - Reschedule upcoming booking (subject to Owner cutoff rule & live Availability Engine check).
   - 1-click Repeat Booking pre-fills the turf & preferred time slots.
5. **Reviews & Ratings:**
   - Customers rate & review completed bookings; verified ratings appear on the public Turf Detail page.

**Part 9B – Retention & Growth Add-ons (Post-MVP / v1.1):**
- **Coupons & Promo Codes:** Owner-created discount codes (% or flat, expiry, usage limits) applied during Phase 06/07 checkout.
- **Customer Support Tickets:** Simple ticket system between Customer <-> Owner/Admin.
- **Turf Memberships & Loyalty Points:** Monthly/quarterly customer passes and reward points on completed bookings.

**Deliverables:**
- Complete Customer Portal.
- Rescheduling, verified reviews, coupons, and retention tools.

---

### PHASE 10 – Testing, Security Hardening, Performance & Launch

**Objective:** Validate tenant isolation, booking concurrency, payment integrity, and deploy the SaaS platform cleanly to production.

**Tasks:**
1. **Automated & Manual Testing (PHPUnit):**
   - Role & Permission tests (Admin, Owner, Customer boundaries).
   - **Tenant Data Isolation tests** (Owner A cannot view/edit/delete Owner B's turfs, bookings, leads, or payments).
   - **30-Min Multi-Select Availability & Concurrency tests** (24h boundaries, peak/weekend pricing math, simultaneous request double-booking prevention).
   - Payment signature & webhook verification tests.
   - Responsive UI QA across Desktop, Tablet, and Mobile using Bootstrap 5 breakpoints.
2. **Security Hardening:**
   - CSRF tokens on all forms & AJAX requests, XSS protection via Blade `{{ }}` escaping.
   - File upload MIME/size validation, encrypted API credentials (`Crypt` / `encrypted` model cast).
   - Rate limiting on login, registration, slot availability API, and payment endpoints.
3. **Performance & Server Setup:**
   - Verify MySQL composite indexes (`(owner_id, status)`, `(turf_id, booking_date, slot_start)`).
   - Eliminate N+1 queries with Eloquent `with()` eager loading.
   - Run `php artisan config:cache`, `route:cache`, `view:cache`.
   - Configure production SSL, Supervisor for Laravel Queue Workers, Cron (`schedule:run`) for slot-hold cleanup & booking reminders, and automated daily MySQL backups.
4. **Launch Readiness:**
   - Seed default Admin, SaaS Plans, and demo Turfs.
   - Run real end-to-end test bookings (guest browse -> 30-min multi-select -> customer login -> single gateway pay -> receipt -> owner dashboard).

**Deliverables:**
- Production-ready, security-audited Laravel 13 Multi-Tenant SaaS.
- Live Public Turf Website + Admin, Owner, and Customer Portals.

---

## 4. Phase Summary & Recommended Release Milestones

| Phase | Milestone | Release Stage |
| :--- | :--- | :--- |
| **01** | Laravel 13 Foundation, Multi-Tenancy & Custom Bootstrap Auth | Foundation |
| **02** | Admin Panel, Permissions, Settings & Turf Oversight | Foundation |
| **03** | SaaS Plans, Subscriptions & Single Payment Gateway | Foundation |
| **04** | Owner Panel & 6-Step Resumable Turf Setup Wizard | Core MVP |
| **05** | Services, Dynamic Booking Forms & Submissions | Core MVP |
| **06** | Public Website, Turf Listing & 30-Min Multi-Select Booking Engine | Core MVP |
| **07** | Single Gateway Booking Checkout, Offline Payments & Reports | Core MVP |
| **09A** | Core Customer Portal (Bookings, Reschedule, Reviews, Profile) | Core MVP (**v1.0 Launch**) |
| **08** | Staff Scheduling, Lead CRM & Email/WhatsApp Automation | **v1.1 Expansion** |
| **09B** | Coupons, Support Tickets, Memberships & Loyalty Points | **v1.1 Expansion** |
| **10** | Full Testing, Security Hardening, Optimization & Production Launch | **Go-Live Gate** |

> **Development Rule:** Complete each phase, test thoroughly (especially tenant isolation and 30-min slot locking), commit cleanly to Git, and only then start the next phase.
