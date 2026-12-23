<?php

/*
|--------------------------------------------------------------------------
| Owner panel feature switches
|--------------------------------------------------------------------------
|
| Modules that are fully built but hidden at launch to keep the owner panel
| simple. Switching one off hides its menu links and dashboard widgets and
| makes its pages return 404. Saved data is never deleted, so switching it
| back on (e.g. FEATURE_COUPONS=true in .env, then `php artisan config:clear`)
| restores everything as it was.
|
*/

return [
    'coupons' => (bool) env('FEATURE_COUPONS', false),
    'staff' => (bool) env('FEATURE_STAFF', false),
    'leads' => (bool) env('FEATURE_LEADS', false),
];
