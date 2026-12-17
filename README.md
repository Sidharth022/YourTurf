# YourTurf — Multi-Tenant Sports Turf Booking & Business SaaS

Laravel 13 + MySQL + Bootstrap 5 SaaS platform connecting **Sports Venue Owners** (branded microsites, 24h/30-min multi-select slot engine, Razorpay auto-renewing plans, dynamic forms, Lead CRM, WhatsApp Cloud API, and revenue analytics) with **Players / Customers**.

---

## Requirements

* PHP **8.2+** (`ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo_mysql`, `session`, `tokenizer`, `xml`, `gd`)
* MySQL **8.0+** or MariaDB **10.6+**
* Composer **2.x**
* Supervisor & Linux Cron (required in production for background queues & automation)

---

## First-Time Deployment & Go-Live Checklist

### 1. Environment & Secret Configuration
Never deploy local `.env` values or personal Gmail passwords to production. Copy `.env.production.example` to `.env`:

```bash
cp .env.production.example .env
php artisan key:generate
```

Configure these mandatory `.env` keys before going live:
* `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`
* `DB_*`: Use a dedicated non-`root` MySQL user with a strong password
* `MAIL_*`: Use a transactional email service (Resend, Postmark, AWS SES, or Mailgun) rather than personal Gmail
* `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`, `RAZORPAY_MODE=live`
* `LOCATION_API_PROVIDER=countrystatecity`, `LOCATION_API_KEY=<your key>`, `LOCATION_API_HEADER=X-CSCAPI-KEY`
* `QUEUE_CONNECTION=database`

### 2. Install, Migrate & Link Storage
```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan db:seed --class=SettingSeeder --force
php artisan db:seed --class=PlanSeeder --force
php artisan storage:link
```

### 3. Build Caches for Production
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 4. Background Queue Worker (Supervisor — Required)
Transactional booking emails, subscription receipts, and WhatsApp Cloud notifications run asynchronously on Laravel's queue worker. Configure `/etc/supervisor/conf.d/yourturf-worker.conf`:

```ini
[program:yourturf-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/yourturf/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/yourturf/storage/logs/worker.log
stopwaitsecs=3600
```

Reload Supervisor:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start yourturf-worker:*
```

### 5. Cron Scheduler (Required Every Minute)
`app:process-automation` runs every 5 minutes via Laravel's scheduler (`routes/console.php`) to release expired payment holds, mark completed matches, expire lapsed owner subscriptions, retry failed Razorpay refunds, and send reminder emails.

Add this single entry to `crontab -e`:
```cron
* * * * * cd /var/www/yourturf && php artisan schedule:run >> /dev/null 2>&1
```

### 6. Razorpay Dashboard Setup
1. In **Razorpay Dashboard → Account & Settings → Webhooks**, point a webhook to:
   `https://your-domain.com/webhooks/razorpay`
2. Enable events: `payment.captured`, `payment.failed`, `order.paid`, `subscription.activated`, `subscription.charged`, `subscription.halted`, `subscription.cancelled`.
3. Paste the Webhook Secret into `RAZORPAY_WEBHOOK_SECRET` and Admin → **Payment Gateway**.
4. In Admin → **SaaS Plans**, click **Sync RZP** on each plan so monthly and yearly auto-renew plans exist on Razorpay.

---

## Automated Verification Suite

Run the full test suite locally:
```bash
php artisan test
```
