<?php

use App\Models\Setting;

if (! function_exists('rp')) {
    function rp(int|float|null $n): string
    {
        return 'Rp'.number_format((int) $n, 0, ',', '.');
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('wa_link')) {
    /** WhatsApp click-to-chat. Consultation only: it opens a prefilled message and never creates a booking. */
    function wa_link(?string $product = null): string
    {
        $msg = "Halo Rainbase Outdoor! Saya ingin bertanya tentang penyewaan perlengkapan outdoor.\n\n";
        if ($product) $msg .= "Produk: {$product}\n\n";
        $msg .= 'Mohon informasi mengenai spesifikasi, ketersediaan, dan rekomendasi perlengkapan yang sesuai.';
        return 'https://wa.me/'.preg_replace('/\D/', '', setting('whatsapp_number')).'?text='.rawurlencode($msg);
    }
}

if (! function_exists('status_class')) {
    function status_class(string $status): string
    {
        return match ($status) {
            'completed', 'paid', 'available', 'resolved', 'held', 'delivered' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
            'confirmed', 'ready_for_pickup', 'rented', 'in_progress', 'repairing', 'reserved', 'on_the_way' => 'bg-moss/15 text-[#45523f] ring-moss/30',
            'pending', 'waiting_payment', 'unpaid', 'partial', 'scheduled', 'open', 'returned', 'waiting_dispatch', 'preparing' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'expired' => 'bg-zinc-100 text-zinc-700 ring-zinc-300',
            'refunded', 'refund' => 'bg-sky-50 text-sky-800 ring-sky-200',
            'cancelled', 'failed', 'damaged', 'lost' => 'bg-red-50 text-red-700 ring-red-200',
            default => 'bg-mist text-ink ring-black/10',
        };
    }
}
