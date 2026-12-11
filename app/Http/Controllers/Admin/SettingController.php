<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            's' => Setting::all_(),
            'zones' => DeliveryZone::orderBy('min_km')->get(),
        ]);
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'business_name' => 'required|string|max:100',
            'business_phone' => 'required|string|max:30',
            'business_email' => 'required|email|max:120',
            'whatsapp_number' => 'required|string|max:30',
            'address' => 'required|string|max:500',
            'map_lat' => 'required|numeric|between:-90,90',
            'map_lng' => 'required|numeric|between:-180,180',
            'operating_hours' => 'required|string|max:500',
            'open_hour' => 'required|integer|min:0|max:23',
            'close_hour' => 'required|integer|min:1|max:23|gt:open_hour',
            'service_coverage' => 'required|string|max:255',
            'late_fee_per_hour' => 'required|integer|min:0',
            'payment_deadline_minutes' => 'required|integer|min:15',
            'deadline_qris_minutes' => 'required|integer|min:5|max:1440',
            'deadline_debit_minutes' => 'required|integer|min:5|max:1440',
            'deadline_va_minutes' => 'required|integer|min:5|max:1440',
            'deadline_bank_transfer_minutes' => 'required|integer|min:5|max:1440',
            'deadline_cash_minutes' => 'required|integer|min:15|max:2880',
            'delivery_max_km' => 'required|numeric|min:1|max:200',
            'rental_policies' => 'required|string',
            'bank_info' => 'required|string',
            'qris_info' => 'required|string',
        ]);
        foreach ($d as $k => $v) Setting::set($k, (string) $v);
        Setting::set('address_is_temporary', $r->boolean('address_is_temporary') ? '1' : '0');
        Setting::set('delivery_enabled', $r->boolean('delivery_enabled') ? '1' : '0');

        return back()->with('success', 'Pengaturan bisnis, lokasi Maps, dan konfigurasi delivery disimpan.');
    }

    public function updateZones(Request $r)
    {
        $r->validate([
            'zones' => 'required|array|min:1',
            'zones.*.min_km' => 'required|numeric|min:0',
            'zones.*.max_km' => 'required|numeric|gt:zones.*.min_km',
            'zones.*.fee' => 'required|integer|min:0',
        ]);

        foreach ($r->input('zones', []) as $id => $z) {
            DeliveryZone::where('id', $id)->update([
                'min_km' => $z['min_km'],
                'max_km' => $z['max_km'],
                'fee' => $z['fee'],
                'is_active' => ! empty($z['is_active']),
            ]);
        }

        if ($r->filled('new_max_km') && $r->filled('new_fee')) {
            DeliveryZone::create([
                'min_km' => (float) $r->input('new_min_km', 0),
                'max_km' => (float) $r->input('new_max_km'),
                'fee' => (int) $r->input('new_fee'),
                'is_active' => true,
            ]);
        }

        return back()->with('success', 'Tarif zona jarak delivery diperbarui.');
    }
}
