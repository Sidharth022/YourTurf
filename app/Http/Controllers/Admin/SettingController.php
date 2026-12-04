<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = Setting::pluck('value', 'key')->toArray();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'company_name' => ['required', 'string', 'max:120'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'office_address' => ['nullable', 'string', 'max:500'],
            'currency_code' => ['required', 'string', 'max:10'],
            'currency_symbol' => ['required', 'string', 'max:5'],
            'timezone' => ['required', 'string', 'max:60'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'gst_percentage' => ['required', 'numeric', 'min:0', 'max:50'],
            'customer_registration_fee' => ['required', 'numeric', 'min:0'],
            'owner_registration_fee' => ['required', 'numeric', 'min:0'],
            'services_module_price' => ['required', 'numeric', 'min:0'],
            'analytics_leads_module_price' => ['required', 'numeric', 'min:0'],
        ]);

        $groupMap = [
            'site_name' => 'general',
            'company_name' => 'general',
            'site_tagline' => 'general',
            'footer_text' => 'general',
            'contact_email' => 'contact',
            'contact_phone' => 'contact',
            'office_address' => 'contact',
            'currency_code' => 'regional',
            'currency_symbol' => 'regional',
            'timezone' => 'regional',
            'gst_number' => 'tax',
            'gst_percentage' => 'tax',
            'customer_registration_fee' => 'pricing',
            'owner_registration_fee' => 'pricing',
            'services_module_price' => 'pricing',
            'analytics_leads_module_price' => 'pricing',
        ];

        foreach ($validated as $key => $val) {
            Setting::setValue($key, $val, $groupMap[$key] ?? 'general');
        }

        Setting::setValue('gst_enabled', $request->boolean('gst_enabled'), 'tax', 'boolean');

        activity_log('admin.settings.updated', 'Updated platform settings and pricing rules');

        return back()->with('success', 'Platform settings updated successfully.');
    }
}
