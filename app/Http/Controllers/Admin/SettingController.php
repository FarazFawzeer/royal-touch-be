<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    use HandlesUploads;

    public function edit()
    {
        $settings = collect(Setting::DEFAULTS)->map(fn ($default, $key) => Setting::get($key, $default));

        return view('settings.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'business_name' => 'required|string|max:120',
            'business_phone' => 'nullable|string|max:40',
            'business_email' => 'nullable|email|max:150',
            'business_address' => 'nullable|string|max:300',
            'business_reg_no' => 'nullable|string|max:60',
            'business_website' => 'nullable|string|max:120',
            'signatory_name' => 'nullable|string|max:120',
            'whatsapp_number' => ['nullable', 'regex:/^\+?[0-9 ]{9,16}$/'],
            'currency_symbol' => 'required|string|max:6',
            'low_stock_default' => 'required|integer|min:0',
            'expiry_alert_days' => 'required|integer|min:1|max:730',
            'default_delivery_fee' => 'required|numeric|min:0',
            'receipt_footer' => 'nullable|string|max:300',
            'invoice_terms' => 'nullable|string|max:1500',
            'logo' => $this->imageRule(),
        ], ['whatsapp_number.regex' => 'Enter the WhatsApp number with country code, e.g. +94 77 123 4567']);

        if ($request->hasFile('logo')) {
            $this->deleteUpload(Setting::get('logo'));
            $data['logo'] = $this->storeUpload($request->file('logo'), 'branding');
        } else {
            unset($data['logo']);
        }

        Setting::put($data);

        return back()->with('success', 'Settings saved.');
    }
}
