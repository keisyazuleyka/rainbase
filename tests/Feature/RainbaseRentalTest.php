<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Delivery;
use App\Models\DeliveryZone;
use App\Models\Maintenance;
use App\Models\Package;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\CartService;
use App\Services\PaymentService;
use App\Services\PenaltyCalculator;
use App\Services\RentalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class RainbaseRentalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_render_successfully(): void
    {
        foreach (['/', '/katalog', '/kategori', '/kategori/tenda-perlengkapan-tidur', '/produk/tenda-keluarga-4p', '/paket-camping', '/paket-camping/camping-keluarga', '/lokasi', '/keranjang', '/masuk', '/daftar'] as $url) {
            $this->get($url)->assertStatus(200);
        }
    }

    public function test_role_authorization_boundaries(): void
    {
        $customer = User::where('role', User::CUSTOMER)->first();
        $staff = User::where('role', User::STAFF)->first();
        $admin = User::where('role', User::ADMIN)->first();

        // Guest redirected to login
        $this->get('/akun')->assertRedirect('/masuk');
        $this->get('/staff')->assertRedirect('/masuk');
        $this->get('/admin')->assertRedirect('/masuk');

        // Customer blocked from staff & admin
        $this->actingAs($customer)->get('/akun')->assertOk();
        $this->actingAs($customer)->get('/staff')->assertForbidden();
        $this->actingAs($customer)->get('/admin')->assertForbidden();

        // Staff allowed in staff, blocked from admin
        $this->actingAs($staff)->get('/staff')->assertOk();
        $this->actingAs($staff)->get('/staff/booking')->assertOk();
        $this->actingAs($staff)->get('/staff/jadwal-pickup')->assertOk();
        $this->actingAs($staff)->get('/staff/jadwal-return')->assertOk();
        $this->actingAs($staff)->get('/admin')->assertForbidden();
        $this->actingAs($staff)->get('/admin/pengaturan')->assertForbidden();

        // Admin allowed everywhere in admin & staff
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/analitik')->assertOk();
        $this->actingAs($admin)->get('/admin/laporan')->assertOk();
        $this->actingAs($admin)->get('/admin/produk')->assertOk();
        $this->actingAs($admin)->get('/admin/inventori')->assertOk();
        $this->actingAs($admin)->get('/admin/deposit')->assertOk();
        $this->actingAs($admin)->get('/admin/kerusakan')->assertOk();
        $this->actingAs($admin)->get('/admin/maintenance')->assertOk();
        $this->actingAs($admin)->get('/admin/voucher')->assertOk();
        $this->actingAs($admin)->get('/admin/paket')->assertOk();
        $this->actingAs($admin)->get('/admin/staff')->assertOk();
        $this->actingAs($admin)->get('/admin/pengaturan')->assertOk();
    }

    public function test_registration_always_assigns_customer_role(): void
    {
        $this->post('/daftar', [
            'name' => 'Test User',
            'email' => 'newcust@example.com',
            'phone' => '081234567899',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertRedirect('/');

        $user = User::where('email', 'newcust@example.com')->firstOrFail();
        $this->assertSame(User::CUSTOMER, $user->role);
    }

    public function test_late_return_penalty_calculation_rounds_up_partial_hours(): void
    {
        $this->assertSame(0, PenaltyCalculator::forMinutes(0, 10000));
        $this->assertSame(10000, PenaltyCalculator::forMinutes(30, 10000));
        $this->assertSame(10000, PenaltyCalculator::forMinutes(60, 10000));
        $this->assertSame(20000, PenaltyCalculator::forMinutes(75, 10000));
        $this->assertSame(30000, PenaltyCalculator::forMinutes(180, 10000));
        $this->assertSame(50000, PenaltyCalculator::forMinutes(300, 10000));
    }

    public function test_inventory_availability_prevents_double_booking_and_releases_on_expiry(): void
    {
        $product = Product::where('slug', 'tenda-besar-6p')->firstOrFail(); // 3 units
        $availSvc = app(AvailabilityService::class);
        $cart = app(CartService::class);
        $bookingSvc = app(BookingService::class);

        $from = now()->addDays(5)->setTime(9, 0);
        $to = now()->addDays(7)->setTime(9, 0);
        $this->assertSame(3, $availSvc->forProduct($product->id, $from, $to));

        $c1 = User::where('email', 'customer@rainbase.id')->firstOrFail();
        $cart->setPeriod($from->format('Y-m-d H:i'), $to->format('Y-m-d H:i'));
        $cart->add('product', $product->id, 2);
        $b1 = $bookingSvc->create($c1, $cart->summary(), [
            'customer_name' => $c1->name, 'customer_phone' => '081200000003', 'customer_email' => $c1->email,
            'customer_address' => 'Bogor', 'fulfillment' => 'pickup', 'payment_method' => 'bank_transfer', 'payment_option' => 'full',
        ]);
        $this->assertSame(1, $availSvc->forProduct($product->id, $from, $to));

        // Second customer tries to reserve 2 units when only 1 remains -> must fail
        $this->expectException(RuntimeException::class);
        $cart->clear();
        $cart->setPeriod($from->format('Y-m-d H:i'), $to->format('Y-m-d H:i'));
        $cart->add('product', $product->id, 2);
        try {
            $bookingSvc->create($c1, $cart->summary(), [
                'customer_name' => $c1->name, 'customer_phone' => '081200000003', 'customer_email' => $c1->email,
                'customer_address' => 'Bogor', 'fulfillment' => 'pickup', 'payment_method' => 'bank_transfer', 'payment_option' => 'full',
            ]);
        } finally {
            // Expire b1 and verify stock is released back to 3
            $b1->update(['expires_at' => now()->subMinute()]);
            $this->assertSame(1, $bookingSvc->expireOverdue());
            $this->assertSame(Booking::EXPIRED, $b1->fresh()->status);
            $this->assertSame(3, $availSvc->forProduct($product->id, $from, $to));
        }
    }

    public function test_end_to_end_rental_lifecycle_with_webhook_and_return_settlement(): void
    {
        $customer = User::where('email', 'customer@rainbase.id')->firstOrFail();
        $staff = User::where('role', User::STAFF)->firstOrFail();
        $product = Product::where('slug', 'tenda-dome-2p')->firstOrFail(); // 60k/day, 100k deposit

        $cart = app(CartService::class);
        $from = now()->addDays(10)->setTime(9, 0);
        $to = now()->addDays(12)->setTime(9, 0); // 2 days -> rental 120k, deposit 100k
        $cart->setPeriod($from->format('Y-m-d H:i'), $to->format('Y-m-d H:i'));
        $cart->add('product', $product->id, 1);

        $booking = app(BookingService::class)->create($customer, $cart->summary(), [
            'customer_name' => $customer->name, 'customer_phone' => '081200000003', 'customer_email' => $customer->email,
            'customer_address' => 'Bogor', 'fulfillment' => 'pickup', 'payment_method' => 'qris', 'payment_option' => 'full',
        ]);

        // Reject invalid webhook signature
        $paymentSvc = app(PaymentService::class);
        $payment = $paymentSvc->createOnline($booking);
        $this->postJson('/webhooks/payment', [
            'order_id' => $payment->reference, 'status_code' => '200', 'gross_amount' => (string) $payment->amount,
            'transaction_status' => 'settlement', 'signature_key' => 'invalid',
        ])->assertStatus(403);

        // Valid webhook confirms booking and separates rental & deposit transactions
        $gross = (string) $payment->amount;
        $this->postJson('/webhooks/payment', [
            'order_id' => $payment->reference, 'status_code' => '200', 'gross_amount' => $gross,
            'transaction_status' => 'settlement', 'signature_key' => PaymentService::signature($payment->reference, '200', $gross),
        ])->assertOk();

        $booking->refresh();
        $this->assertSame(Booking::CONFIRMED, $booking->status);
        $this->assertSame('paid', $booking->payment_status);
        $this->assertSame(120000, (int) Transaction::where('booking_id', $booking->id)->where('type', 'rental')->sum('amount'));
        $this->assertSame(100000, (int) Transaction::where('booking_id', $booking->id)->where('type', 'deposit_in')->sum('amount'));

        // Staff prepares, hands over, processes 75-min late return (Rp20k penalty), deducts from deposit & refunds Rp80k
        $rentalSvc = app(RentalService::class);
        $rentalSvc->prepare($booking, $staff);
        $this->assertSame(Booking::READY, $booking->fresh()->status);

        $checklist = $booking->checklists()->where('stage', 'pickup')->firstOrFail();
        $rentalSvc->pickup($booking, [$checklist->id => ['condition' => 'Sangat Baik', 'accessories' => 'pasak 10', 'notes' => '']], $staff);
        $this->assertSame(Booking::RENTED, $booking->fresh()->status);
        $this->assertSame('rented', $checklist->unit->fresh()->status);

        $rentalSvc->processReturn($booking, [
            'returned_at' => $to->copy()->addMinutes(75)->format('Y-m-d H:i:s'),
            'units' => [$checklist->id => ['result' => 'good', 'condition' => 'Baik', 'charge' => 0]],
        ], $staff);
        $booking->refresh();
        $this->assertSame(Booking::RETURNED, $booking->status);
        $this->assertSame(20000, $booking->penalty_amount);
        $this->assertSame('available', $checklist->unit->fresh()->status);

        $rentalSvc->settle($booking, 20000, 'Denda keterlambatan 75 menit', $staff);
        $booking->refresh();
        $this->assertSame(Booking::COMPLETED, $booking->status);
        $this->assertSame(20000, $booking->deposit->deducted);
        $this->assertSame(80000, $booking->deposit->refunded);
        $this->assertSame('partial', $booking->deposit->status);
    }

    public function test_package_availability_depends_on_lowest_component_stock(): void
    {
        $pkg = Package::where('slug', 'camping-keluarga')->firstOrFail();
        $avail = app(AvailabilityService::class)->forPackage($pkg, now()->addDays(20), now()->addDays(22));
        // Kursi Lipat has 12 units, Family Camping needs 4 -> 3; Tenda 4P has 6 units (1 in maintenance) -> 5. Min = 3.
        $this->assertSame(3, $avail);
    }

    public function test_customer_cannot_access_another_customers_booking(): void
    {
        $c1 = User::where('email', 'customer@rainbase.id')->firstOrFail();
        $c2 = User::where('role', User::CUSTOMER)->where('id', '!=', $c1->id)->firstOrFail();
        $booking = Booking::where('user_id', $c2->id)->firstOrFail();

        $this->actingAs($c1)->get('/akun/booking/'.$booking->code)->assertNotFound();
        $this->actingAs($c1)->get('/akun/booking/'.$booking->code.'/invoice')->assertNotFound();
    }

    public function test_admin_can_manage_products_vouchers_packages_staff_and_settings(): void
    {
        $admin = User::where('role', User::ADMIN)->firstOrFail();
        $cat = Category::firstOrFail();

        // Create product with 2 physical units
        $this->actingAs($admin)->post('/admin/produk', [
            'category_id' => $cat->id, 'name' => 'Matras Foil', 'price_per_day' => 15000,
            'deposit' => 30000, 'condition' => 'Baik', 'initial_units' => 2, 'is_visible' => '1',
        ])->assertRedirect('/admin/produk');
        $prod = Product::where('name', 'Matras Foil')->firstOrFail();
        $this->assertSame(2, $prod->units()->count());

        // Create voucher
        $this->actingAs($admin)->post('/admin/voucher', [
            'code' => 'CAMP20', 'title' => 'Diskon 20%', 'type' => 'percent', 'value' => 20,
            'min_transaction' => 50000, 'is_active' => '1',
        ])->assertRedirect('/admin/voucher');
        $this->assertDatabaseHas('vouchers', ['code' => 'CAMP20']);

        // Create package
        $this->actingAs($admin)->post('/admin/paket', [
            'name' => 'Paket Ringan', 'category' => 'camping', 'price_per_day' => 25000, 'deposit' => 50000,
            'product_ids' => [$prod->id], 'quantities' => [1], 'is_visible' => '1',
        ])->assertRedirect('/admin/paket');
        $this->assertDatabaseHas('packages', ['name' => 'Paket Ringan']);

        // Create staff account
        $this->actingAs($admin)->post('/admin/staff', [
            'name' => 'Staff Baru', 'email' => 'staff2@rainbase.id', 'phone' => '081234567800', 'password' => 'password123',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'staff2@rainbase.id', 'role' => User::STAFF]);

        // Update Google Maps & business settings
        $this->actingAs($admin)->put('/admin/pengaturan', [
            'business_name' => 'Rainbase Outdoor', 'business_phone' => '081200000000',
            'business_email' => 'halo@rainbaseoutdoor.id', 'whatsapp_number' => '6281200000000',
            'address' => 'Jl. Baru Bogor No. 9', 'map_lat' => '-6.5950', 'map_lng' => '106.8100',
            'operating_hours' => '08.00 - 20.00', 'open_hour' => 8, 'close_hour' => 20,
            'service_coverage' => 'Bogor & Jabodetabek', 'late_fee_per_hour' => 10000,
            'payment_deadline_minutes' => 120,
            'deadline_qris_minutes' => 15, 'deadline_debit_minutes' => 15, 'deadline_va_minutes' => 60,
            'deadline_bank_transfer_minutes' => 30, 'deadline_cash_minutes' => 120,
            'delivery_max_km' => 30, 'delivery_enabled' => '1',
            'rental_policies' => 'Bawa KTP asli', 'bank_info' => 'BCA', 'qris_info' => 'QRIS',
        ])->assertRedirect();
        $this->assertSame('-6.5950', Setting::get('map_lat'));

        // CSV report export
        $this->actingAs($admin)->get('/admin/laporan/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_reminder_notifications_for_upcoming_and_late_rentals(): void
    {
        $customer = User::where('email', 'customer@rainbase.id')->firstOrFail();
        $booking = Booking::create([
            'code' => 'RB-20261210-999', 'user_id' => $customer->id, 'status' => Booking::RENTED,
            'payment_status' => 'paid', 'customer_name' => $customer->name, 'customer_phone' => '081200000003',
            'customer_email' => $customer->email, 'pickup_at' => now()->subDays(2), 'return_at' => now()->subHour(),
            'fulfillment' => 'pickup', 'payment_method' => 'cash', 'payment_option' => 'full',
            'duration_days' => 2, 'rental_subtotal' => 100000, 'deposit_total' => 50000,
        ]);

        $sent = app(BookingService::class)->sendReminders();
        $this->assertGreaterThanOrEqual(1, $sent);
        $this->assertDatabaseHas('notifications', ['user_id' => $customer->id, 'type' => 'late_return']);
        $this->assertDatabaseHas('notifications', ['audience' => 'admin', 'type' => 'late_return']);
        // Calling again does not duplicate
        $this->assertSame(0, app(BookingService::class)->sendReminders());
    }

    public function test_rainbase_delivery_zones_radius_limit_and_return_pickup_transactions(): void
    {
        $customer = User::where('email', 'customer@rainbase.id')->firstOrFail();
        $staff = User::where('role', User::STAFF)->firstOrFail();
        $admin = User::where('role', User::ADMIN)->firstOrFail();

        // Within 5 km from Bogor origin -> Rp10.000
        $this->getJson('/delivery/quote?lat=-6.5971&lng=106.8060')
            ->assertOk()
            ->assertJson(['available' => true, 'fee' => 10000]);

        // Outside 30 km (Monas Jakarta) -> unavailable
        $this->getJson('/delivery/quote?lat=-6.1754&lng=106.8272')
            ->assertOk()
            ->assertJson(['available' => false]);

        // Admin updates first zone fee to Rp12.000
        $zone = DeliveryZone::orderBy('min_km')->firstOrFail();
        $this->actingAs($admin)->put('/admin/pengaturan/zona-delivery', [
            'zones' => [$zone->id => ['min_km' => 0, 'max_km' => 5, 'fee' => 12000, 'is_active' => '1']],
        ])->assertRedirect();

        $this->getJson('/delivery/quote?lat=-6.5971&lng=106.8060')
            ->assertOk()
            ->assertJson(['available' => true, 'fee' => 12000]);

        // Checkout with Delivery Rainbase + Pickup oleh Rainbase
        $product = Product::where('slug', 'tenda-dome-2p')->firstOrFail(); // 60k/day, 100k deposit
        $cart = app(CartService::class);
        $from = now()->addDays(15)->setTime(9, 0);
        $to = now()->addDays(16)->setTime(9, 0); // 1 day = 60k rental + 100k deposit + 12k delivery + 12k return_pickup = 184k
        $cart->setPeriod($from->format('Y-m-d H:i'), $to->format('Y-m-d H:i'));
        $cart->add('product', $product->id, 1);

        $booking = app(BookingService::class)->create($customer, $cart->summary(), [
            'customer_name' => $customer->name, 'customer_phone' => '081200000003', 'customer_email' => $customer->email,
            'customer_address' => 'Jl. Pajajaran No. 5, Bogor', 'fulfillment' => 'delivery', 'return_method' => 'rainbase_pickup',
            'delivery_lat' => -6.5971, 'delivery_lng' => 106.8060,
            'payment_method' => 'qris', 'payment_option' => 'full',
        ]);

        $this->assertSame(12000, $booking->delivery_fee);
        $this->assertSame(12000, $booking->return_pickup_fee);
        $this->assertSame(2, $booking->deliveries()->count());

        // Pay via webhook and verify separate transaction types
        $payment = app(PaymentService::class)->createOnline($booking);
        $gross = (string) $payment->amount;
        $this->postJson('/webhooks/payment', [
            'order_id' => $payment->reference, 'status_code' => '200', 'gross_amount' => $gross,
            'transaction_status' => 'settlement', 'signature_key' => PaymentService::signature($payment->reference, '200', $gross),
        ])->assertOk();

        $this->assertSame(60000, (int) Transaction::where('booking_id', $booking->id)->where('type', 'rental')->sum('amount'));
        $this->assertSame(12000, (int) Transaction::where('booking_id', $booking->id)->where('type', 'delivery')->sum('amount'));
        $this->assertSame(12000, (int) Transaction::where('booking_id', $booking->id)->where('type', 'return_pickup')->sum('amount'));
        $this->assertSame(100000, (int) Transaction::where('booking_id', $booking->id)->where('type', 'deposit_in')->sum('amount'));

        // Staff updates delivery status
        $outbound = $booking->outboundDelivery;
        $this->actingAs($staff)->get('/staff/delivery')->assertOk();
        $this->actingAs($staff)->put('/staff/delivery/'.$outbound->id, [
            'status' => Delivery::ON_THE_WAY, 'staff_id' => $staff->id, 'note' => 'Kurir berangkat',
        ])->assertRedirect();

        $this->assertSame(Delivery::ON_THE_WAY, $outbound->fresh()->status);
        $this->assertSame($staff->id, $outbound->fresh()->staff_id);
    }

    public function test_json_login_modal_and_guest_checkout_access(): void
    {
        $this->postJson('/masuk', [
            'email' => 'customer@rainbase.id', 'password' => 'password',
        ])->assertOk()->assertJsonStructure(['redirect']);

        $this->post('/keluar');
        $product = Product::firstOrFail();
        $cart = app(CartService::class);
        $cart->setPeriod(now()->addDay()->setTime(9, 0)->format('Y-m-d H:i'), now()->addDays(2)->setTime(9, 0)->format('Y-m-d H:i'));
        $cart->add('product', $product->id, 1);

        $this->get('/checkout')->assertOk()->assertSee('Masuk / Daftar');
    }

    public function test_payment_deadlines_expiration_and_transaction_detail(): void
    {
        $customer = User::where('email', 'customer@rainbase.id')->firstOrFail();
        $staff = User::where('role', User::STAFF)->firstOrFail();
        $product = Product::where('slug', 'tenda-dome-2p')->firstOrFail();

        $this->assertSame(15, PaymentService::deadlineMinutesFor('qris'));
        $this->assertSame(60, PaymentService::deadlineMinutesFor('virtual_account'));
        $this->assertSame(30, PaymentService::deadlineMinutesFor('bank_transfer'));

        $cart = app(CartService::class);
        $from = now()->addDays(22)->setTime(9, 0);
        $to = now()->addDays(23)->setTime(9, 0);
        $cart->setPeriod($from->format('Y-m-d H:i'), $to->format('Y-m-d H:i'));
        $cart->add('product', $product->id, 1);

        $booking = app(BookingService::class)->create($customer, $cart->summary(), [
            'customer_name' => $customer->name, 'customer_phone' => '081200000003', 'customer_email' => $customer->email,
            'customer_address' => 'Bogor', 'fulfillment' => 'pickup', 'payment_method' => 'bank_transfer', 'payment_option' => 'dp',
        ]);
        $payment = app(PaymentService::class)->createOnline($booking);
        $this->assertSame('dp', $payment->kind);
        $this->assertNotNull($payment->expires_at);

        // Staff views Riwayat Transaksi & Detail Transaksi & verifies manual payment
        $this->actingAs($staff)->get('/staff/pembayaran')->assertOk();
        $this->actingAs($staff)->get('/staff/pembayaran/'.$payment->reference)->assertOk();
        $this->actingAs($staff)->post('/staff/booking/'.$booking->code.'/pembayaran/'.$payment->id.'/verifikasi')->assertRedirect();

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertSame($staff->id, $payment->verified_by);
        $this->assertSame(Booking::CONFIRMED, $booking->fresh()->status);

        // Staff delivery tabs render cleanly
        foreach (['all', 'outbound', 'return_pickup', 'on_the_way', 'delivered', 'failed'] as $tab) {
            $this->actingAs($staff)->get('/staff/delivery?tab='.$tab)->assertOk();
        }
    }

    public function test_fulfillment_rules_undecided_edit_method_and_google_oauth_guard(): void
    {
        $customer = User::where('email', 'customer@rainbase.id')->firstOrFail();
        $staff = User::where('role', User::STAFF)->firstOrFail();
        $product = Product::where('slug', 'tenda-dome-2p')->firstOrFail();

        // Google OAuth without env keys returns honest notice, never fake login
        $this->get('/auth/google/redirect')->assertRedirect()->assertSessionHas('error');

        $cart = app(CartService::class);
        $from = now()->addDays(26)->setTime(9, 0);
        $to = now()->addDays(27)->setTime(9, 0);
        $cart->setPeriod($from->format('Y-m-d H:i'), $to->format('Y-m-d H:i'));
        $cart->add('product', $product->id, 1);

        // Cash is forbidden when fulfillment is undecided or delivery
        try {
            app(BookingService::class)->create($customer, $cart->summary(), [
                'customer_name' => $customer->name, 'customer_phone' => '081200000003', 'customer_email' => $customer->email,
                'fulfillment' => 'undecided', 'payment_method' => 'cash', 'payment_option' => 'full',
            ]);
            $this->fail('Expected RuntimeException for cash + undecided.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Ambil Sendiri', $e->getMessage());
        }

        // Create undecided booking with QRIS, confirm payment, verify Staff cannot prepare until method is chosen
        $booking = app(BookingService::class)->create($customer, $cart->summary(), [
            'customer_name' => $customer->name, 'customer_phone' => '081200000003', 'customer_email' => $customer->email,
            'fulfillment' => 'undecided', 'payment_method' => 'qris', 'payment_option' => 'full',
        ]);
        $this->assertSame('undecided', $booking->fulfillment);
        $this->assertSame(0, $booking->deliveries()->count());

        $pay = app(PaymentService::class)->createOnline($booking);
        app(PaymentService::class)->markPaid($pay, $staff);
        $this->assertSame(Booking::CONFIRMED, $booking->fresh()->status);

        try {
            app(RentalService::class)->prepare($booking, $staff);
            $this->fail('Expected RuntimeException when preparing undecided booking.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('belum ditentukan', $e->getMessage());
        }

        // Customer switches undecided -> delivery via HTTP endpoint
        $this->actingAs($customer)->post('/akun/booking/'.$booking->code.'/metode', [
            'fulfillment' => 'delivery',
            'customer_address' => 'Jl. Raya Pajajaran No. 12, Bogor',
            'recipient_name' => 'Rani Penerima',
            'recipient_phone' => '081200000003',
            'delivery_landmark' => 'Depan Taman',
            'delivery_lat' => -6.5971,
            'delivery_lng' => 106.8060,
            'reason' => 'Ingin diantar ke rumah',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertSame('delivery', $booking->fulfillment);
        $this->assertSame(10000, $booking->delivery_fee);
        $this->assertSame('partial', $booking->payment_status); // new delivery fee creates 10k balance
        $this->assertSame(1, $booking->deliveries()->where('type', 'outbound')->where('status', '!=', 'cancelled')->count());
        $this->assertSame(2, $booking->fulfillmentHistories()->count());

        // Customer switches delivery -> pickup: cancels outbound delivery task (no duplicates!) & resets fee to 0
        $this->actingAs($customer)->post('/akun/booking/'.$booking->code.'/metode', [
            'fulfillment' => 'pickup',
            'reason' => 'Ambil sendiri saja',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertSame('pickup', $booking->fulfillment);
        $this->assertSame(0, $booking->delivery_fee);
        $this->assertSame('paid', $booking->payment_status);
        $this->assertSame(0, $booking->deliveries()->where('type', 'outbound')->where('status', '!=', 'cancelled')->count());
        $this->assertSame(3, $booking->fulfillmentHistories()->count());
    }

    public function test_catalog_has_exactly_eight_categories_with_photos(): void
    {
        $categories = \App\Models\Category::orderBy('sort_order')->get();
        $this->assertCount(8, $categories);
        $this->assertSame([
            'Tenda & Perlengkapan Tidur',
            'Tas & Perlengkapan Bawaan',
            'Peralatan Memasak & Makan',
            'Penerangan & Kelistrikan',
            'Pakaian & Alas Kaki',
            'Peralatan Camping & Pendakian',
            'Keselamatan & P3K',
            'Perlengkapan Minum & Aksesori',
        ], $categories->pluck('name')->all());

        foreach (Product::where('is_visible', true)->get() as $p) {
            $img = $p->images[0] ?? null;
            $this->assertNotEmpty($img, "Product {$p->slug} missing image");
            $this->assertFileExists(public_path($img), "Product {$p->slug} image file missing: {$img}");
        }
    }

    public function test_clothing_and_footwear_require_size_and_isolate_stock_per_size(): void
    {
        $jacket = Product::where('slug', 'jaket-hiking-tahan-air')->firstOrFail();
        $boots = Product::where('slug', 'sepatu-hiking')->firstOrFail();
        $this->assertTrue($jacket->has_sizes);
        $this->assertSame('clothing', $jacket->size_type);
        $this->assertSame(Product::CLOTHING_SIZES, $jacket->sizeOptions());
        $this->assertSame(Product::FOOTWEAR_SIZES, $boots->sizeOptions());

        // Adding sized product without size fails validation
        $this->post('/keranjang/tambah', [
            'kind' => 'product',
            'id' => $jacket->id,
            'qty' => 1,
            'pickup_date' => now()->addDays(40)->format('Y-m-d'),
            'pickup_time' => '09:00',
            'return_date' => now()->addDays(41)->format('Y-m-d'),
            'return_time' => '09:00',
        ])->assertSessionHasErrors();

        $from = now()->addDays(40)->setTime(9, 0);
        $to = now()->addDays(41)->setTime(9, 0);
        $availSvc = app(AvailabilityService::class);
        $sizeMap = $availSvc->sizesForProduct($jacket, $from, $to);
        $this->assertSame(2, $sizeMap['S']);
        $this->assertSame(2, $sizeMap['M']);

        // Book all 2 units of size S
        $customer = User::where('email', 'customer@rainbase.id')->firstOrFail();
        $cart = app(CartService::class);
        $cart->clear();
        $cart->setPeriod($from->format('Y-m-d H:i'), $to->format('Y-m-d H:i'));
        $cart->add('product', $jacket->id, 2, 'S');
        $booking = app(BookingService::class)->create($customer, $cart->summary(), [
            'customer_name' => $customer->name, 'customer_phone' => '081200000003', 'customer_email' => $customer->email,
            'customer_address' => 'Bogor', 'fulfillment' => 'pickup', 'payment_method' => 'bank_transfer', 'payment_option' => 'full',
        ]);
        $this->assertSame('S', $booking->items()->first()->size);

        // Size S is now 0, while Size M remains 2
        $this->assertSame(0, $availSvc->forProduct($jacket->id, $from, $to, null, 'S'));
        $this->assertSame(2, $availSvc->forProduct($jacket->id, $from, $to, null, 'M'));

        // Attempting to add out-of-stock size S fails
        $this->post('/keranjang/tambah', [
            'kind' => 'product',
            'id' => $jacket->id,
            'size' => 'S',
            'qty' => 1,
            'pickup_date' => $from->format('Y-m-d'),
            'pickup_time' => '09:00',
            'return_date' => $to->format('Y-m-d'),
            'return_time' => '09:00',
        ])->assertSessionHasErrors();
    }

    public function test_tektok_and_camping_packages_render_and_tektok_has_no_overnight_gear(): void
    {
        $res = $this->get('/paket-camping');
        $res->assertStatus(200)
            ->assertSee('Solo Camping')
            ->assertSee('Camping Musim Hujan')
            ->assertSee('Tektok Solo')
            ->assertSee('Tektok Berdua')
            ->assertSee('Pendakian Pemula');

        $tektokPackages = Package::with('items.product')->where('category', 'tektok')->get();
        $this->assertCount(3, $tektokPackages);
        foreach ($tektokPackages as $pkg) {
            foreach ($pkg->items as $item) {
                $name = strtolower($item->product->name);
                $this->assertStringNotContainsString('tenda', $name);
                $this->assertStringNotContainsString('kantong tidur', $name);
                $this->assertStringNotContainsString('matras', $name);
            }
            $avail = app(AvailabilityService::class)->forPackage($pkg, now()->addDays(45), now()->addDays(46));
            $this->assertGreaterThan(0, $avail, "Tektok package {$pkg->slug} should be available");
        }
    }

    public function test_brand_marquee_catalog_filters_and_product_detail_work_from_database(): void
    {
        $brands = \App\Models\Brand::active()->get();
        $this->assertCount(14, $brands);
        $this->assertCount(4, \App\Models\Brand::active()->featured()->get());
        foreach ($brands as $b) {
            $this->assertNotEmpty($b->logo);
            $this->assertFileExists(public_path($b->logo));
        }

        // Brand without products must NOT appear on homepage marquee
        \App\Models\Brand::create([
            'name' => 'Brand Kosong Demo',
            'slug' => 'brand-kosong-demo',
            'is_active' => true,
            'is_featured' => true,
            'show_in_marquee' => true,
            'sort_order' => 99,
        ]);

        $home = $this->get('/')->assertStatus(200)
            ->assertSee('Brand Pilihan')
            ->assertSee('Eiger')
            ->assertSee('Naturehike')
            ->assertSee('Consina')
            ->assertSee('The North Face')
            ->assertSee('Salomon')
            ->assertDontSee('Brand Kosong Demo');

        $home->assertSeeInOrder([
            'Brand Pilihan',
            'Kategori Produk',
            'Produk Rekomendasi',
            'Produk Terbaru',
            'Paket Camping &amp; Tektok',
        ], false);

        // Multi-brand catalog filter
        $this->get('/katalog?brand[]=salomon&brand[]=deuter')
            ->assertStatus(200)
            ->assertSee('Sepatu Hiking')
            ->assertSee('Tas Carrier 60L')
            ->assertDontSee('Tenda Keluarga 4P');

        // Product type filter
        $this->get('/katalog?jenis[]=sepatu-hiking')
            ->assertStatus(200)
            ->assertSee('Sepatu Hiking')
            ->assertDontSee('Tas Carrier 60L');

        // Size filter
        $this->get('/katalog?ukuran=42')
            ->assertStatus(200)
            ->assertSee('Sepatu Hiking')
            ->assertDontSee('produk/kompor-portable');

        // Product detail shows brand logo, brand name, and product type
        $this->get('/produk/sepatu-hiking')
            ->assertStatus(200)
            ->assertSee('Salomon')
            ->assertSee('images/brands/salomon.svg')
            ->assertSee('Sepatu Hiking');
    }

    public function test_admin_can_manage_brands_product_types_and_custom_size_options(): void
    {
        $admin = User::where('role', User::ADMIN)->firstOrFail();

        // Cannot exceed 4 featured brands
        $this->actingAs($admin)->post('/admin/brand', [
            'name' => 'Kelima Test',
            'is_active' => '1',
            'is_featured' => '1',
        ])->assertSessionHas('error');

        $this->actingAs($admin)->post('/admin/brand', [
            'name' => 'Osprey Test',
            'sort_order' => 15,
            'is_active' => '1',
            'show_in_marquee' => '1',
        ])->assertRedirect();
        $brand = \App\Models\Brand::where('slug', 'osprey-test')->firstOrFail();

        $cat = \App\Models\Category::where('slug', 'tas-perlengkapan-bawaan')->firstOrFail();
        $this->actingAs($admin)->post('/admin/jenis-produk', [
            'category_id' => $cat->id,
            'name' => 'Tas Ultraringan Test',
            'sort_order' => 20,
            'is_active' => '1',
        ])->assertRedirect();
        $pt = \App\Models\ProductType::where('slug', 'tas-ultraringan-test')->firstOrFail();

        $this->actingAs($admin)->post('/admin/produk', [
            'category_id' => $cat->id,
            'brand_id' => $brand->id,
            'product_type_id' => $pt->id,
            'name' => 'Tas Multi Kapasitas',
            'price_per_day' => 55000,
            'deposit' => 100000,
            'condition' => 'Baik',
            'initial_units' => 2,
            'is_visible' => '1',
            'has_sizes' => '1',
            'size_type' => 'bag',
            'size_options_text' => '20L, 35L, 45L',
        ])->assertRedirect('/admin/produk');

        $product = Product::where('slug', 'tas-multi-kapasitas')->firstOrFail();
        $this->assertSame($brand->id, $product->brand_id);
        $this->assertSame($pt->id, $product->product_type_id);
        $this->assertSame(['20L', '35L', '45L'], $product->sizeOptions());

        // Inline JSON brand creation for product form
        $this->actingAs($admin)->postJson('/admin/brand', [
            'name' => 'Inline Brand Test',
            'is_active' => '1',
        ])->assertStatus(200)->assertJsonPath('brand.name', 'Inline Brand Test');

        // Deactivated brand cannot be assigned to a new product
        $inactive = \App\Models\Brand::create(['name' => 'Nonaktif Brand', 'slug' => 'nonaktif-brand', 'is_active' => false]);
        $this->actingAs($admin)->post('/admin/produk', [
            'category_id' => $cat->id,
            'brand_id' => $inactive->id,
            'name' => 'Produk Gagal Brand',
            'price_per_day' => 25000,
            'deposit' => 50000,
            'condition' => 'Baik',
            'initial_units' => 1,
        ])->assertSessionHasErrors('brand_id');
    }

    public function test_customer_can_track_order_and_payment_confirmation_keeps_confirmed_status(): void
    {
        $customer = User::where('email', 'customer@rainbase.id')->firstOrFail();
        $staff = User::where('role', User::STAFF)->firstOrFail();
        $product = Product::where('slug', 'tenda-dome-2p')->firstOrFail();

        $cart = app(CartService::class);
        $from = now()->addDays(50)->setTime(9, 0);
        $to = now()->addDays(52)->setTime(9, 0);
        $cart->clear();
        $cart->setPeriod($from->format('Y-m-d H:i'), $to->format('Y-m-d H:i'));
        $cart->add('product', $product->id, 1);

        $booking = app(BookingService::class)->create($customer, $cart->summary(), [
            'customer_name' => $customer->name, 'customer_phone' => '081200000003', 'customer_email' => $customer->email,
            'customer_address' => 'Jl. Raya Pajajaran No. 12, Bogor', 'fulfillment' => 'delivery',
            'delivery_lat' => -6.5971, 'delivery_lng' => 106.8060,
            'payment_method' => 'qris', 'payment_option' => 'full',
        ]);

        // Confirming payment moves booking to CONFIRMED (NOT ready_for_pickup) and delivery stays pending
        $pay = app(PaymentService::class)->createOnline($booking);
        app(PaymentService::class)->markPaid($pay);
        $booking->refresh();
        $this->assertSame(Booking::CONFIRMED, $booking->status);
        $this->assertSame(\App\Models\Delivery::PENDING, $booking->outboundDelivery->status);

        // Staff prepares equipment -> now booking becomes READY and outbound delivery becomes waiting_dispatch
        app(\App\Services\RentalService::class)->prepare($booking, $staff);
        $booking->refresh();
        $this->assertSame(Booking::READY, $booking->status);
        $this->assertSame(\App\Models\Delivery::WAITING_DISPATCH, $booking->outboundDelivery->status);

        // Guest tracking requires matching contact
        $this->get('/lacak?kode='.$booking->code.'&kontak=salah@example.com')
            ->assertStatus(200)
            ->assertSee('Masukkan email atau nomor WhatsApp')
            ->assertDontSee('Progres Pesanan');

        // Guest tracking with matching phone succeeds
        $this->get('/lacak?kode='.$booking->code.'&kontak=081200000003')
            ->assertStatus(200)
            ->assertSee($booking->code)
            ->assertSee('Menunggu pengantaran')
            ->assertSee('Lunas');

        // Authenticated owner can track directly by code and view booking detail
        $this->actingAs($customer)->get('/lacak?kode='.$booking->code)
            ->assertStatus(200)
            ->assertSee($booking->code)
            ->assertSee('Buka Detail Lengkap');

        $this->actingAs($customer)->get('/akun/booking/'.$booking->code)
            ->assertStatus(200)
            ->assertSee('Status Delivery')
            ->assertSee('Menunggu pengantaran');
    }

    public function test_register_password_toggle_and_overdue_whatsapp_warning_work(): void
    {
        // Register & login pages include password visibility toggle
        $this->get('/daftar')->assertStatus(200)->assertSee('Lihat kata sandi');
        $this->get('/masuk')->assertStatus(200)->assertSee('Lihat kata sandi');

        $customer = User::where('email', 'customer@rainbase.id')->firstOrFail();
        $staff = User::where('role', User::STAFF)->firstOrFail();
        $booking = Booking::where('user_id', $customer->id)->firstOrFail();
        $booking->update(['status' => Booking::RENTED, 'return_at' => now()->subHours(2), 'customer_phone' => '081200000003']);

        $this->assertTrue($booking->fresh()->isLate());
        $this->assertStringContainsString('wa.me/6281200000003', $booking->fresh()->overdueWaUrl());

        // Customer sees overdue warning & receives late_return notification
        $this->actingAs($customer)->get('/akun/booking/'.$booking->code)
            ->assertStatus(200)
            ->assertSee('Peringatan Terlambat Pengembalian!')
            ->assertSee('081200000003');
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'late_return',
        ]);

        // Staff sees WhatsApp reminder button to customer number
        $this->actingAs($staff)->get('/staff/booking/'.$booking->code)
            ->assertStatus(200)
            ->assertSee('Kirim Peringatan WA')
            ->assertSee('wa.me/6281200000003');
    }
}
