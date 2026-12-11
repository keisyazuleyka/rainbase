@props(['status', 'type' => null])
@php
    $paymentLabels = [
        'paid' => 'Lunas',
        'partial' => 'DP / Sebagian',
        'unpaid' => 'Belum Bayar',
        'pending' => 'Pending',
        'failed' => 'Gagal',
        'expired' => 'Expired',
        'refunded' => 'Refund',
    ];
    $label = match ($type) {
        'delivery' => \App\Models\Delivery::LABELS[$status] ?? ucwords(str_replace('_', ' ', $status)),
        'payment' => $paymentLabels[$status] ?? ucwords(str_replace('_', ' ', $status)),
        default => \App\Models\Booking::LABELS[$status] ?? $paymentLabels[$status] ?? \App\Models\Delivery::LABELS[$status] ?? ucwords(str_replace('_', ' ', $status)),
    };
@endphp
<span class="badge {{ status_class($status) }}">{{ $label }}</span>
