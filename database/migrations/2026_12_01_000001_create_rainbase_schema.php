<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('customer')->after('password')->index();
            $t->string('phone', 30)->nullable()->after('email');
            $t->text('address')->nullable();
            $t->string('city', 60)->nullable();
            $t->boolean('is_active')->default(true);
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('slug', 100)->unique();
            $t->string('image')->nullable();
            $t->string('icon', 40)->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('name', 120);
            $t->string('slug', 140)->unique();
            $t->text('description')->nullable();
            $t->unsignedInteger('price_per_day');
            $t->unsignedInteger('deposit')->default(0);
            $t->json('specifications')->nullable();
            $t->json('images')->nullable();
            $t->string('condition', 40)->default('Sangat Baik');
            $t->text('terms')->nullable();
            $t->boolean('is_visible')->default(true)->index();
            $t->boolean('is_featured')->default(false);
            $t->unsignedInteger('rent_count')->default(0)->index();
            $t->softDeletes();
            $t->timestamps();
            $t->index(['category_id', 'is_visible']);
        });

        Schema::create('product_units', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('code', 40)->unique();
            $t->string('condition', 40)->default('Baik');
            // available, reserved, rented, maintenance, damaged, lost
            $t->string('status', 20)->default('available')->index();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['product_id', 'status']);
        });

        Schema::create('packages', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('slug', 120)->unique();
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->unsignedInteger('price_per_day');
            $t->unsignedInteger('deposit')->default(0);
            $t->boolean('is_visible')->default(true);
            $t->timestamps();
        });

        Schema::create('package_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('package_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('quantity')->default(1);
            $t->unique(['package_id', 'product_id']);
        });

        Schema::create('vouchers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('title', 120);
            $t->text('description')->nullable();
            $t->string('type', 10); // percent|fixed
            $t->unsignedInteger('value');
            $t->unsignedInteger('max_discount')->nullable();
            $t->unsignedInteger('min_transaction')->default(0);
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('used_count')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('status', 20)->index();
            $t->string('payment_status', 20)->default('unpaid')->index(); // unpaid|partial|paid|refunded
            $t->string('customer_name', 120);
            $t->string('customer_phone', 30);
            $t->string('customer_email', 150);
            $t->text('customer_address')->nullable();
            $t->dateTime('pickup_at')->index();
            $t->dateTime('return_at')->index();
            $t->dateTime('actual_return_at')->nullable();
            $t->string('fulfillment', 10)->default('pickup'); // pickup|delivery
            $t->string('payment_method', 20); // bank_transfer|qris|debit|cash
            $t->string('payment_option', 10)->default('full'); // dp|full
            $t->unsignedSmallInteger('duration_days');
            $t->unsignedInteger('rental_subtotal');
            $t->unsignedInteger('discount')->default(0);
            $t->unsignedInteger('delivery_fee')->default(0);
            $t->unsignedInteger('deposit_total')->default(0);
            $t->unsignedInteger('penalty_amount')->default(0);
            $t->unsignedInteger('damage_amount')->default(0);
            $t->foreignId('voucher_id')->nullable()->constrained()->nullOnDelete();
            $t->dateTime('expires_at')->nullable()->index();
            $t->text('notes')->nullable();
            $t->text('cancel_reason')->nullable();
            $t->timestamps();
            $t->index(['status', 'pickup_at']);
            $t->index(['status', 'return_at']);
        });

        Schema::create('booking_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            // Package bookings: one priced row (product_id null) + zero-priced component rows holding inventory.
            $t->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 140)->nullable();
            $t->unsignedSmallInteger('quantity');
            $t->unsignedInteger('unit_price');
            $t->unsignedInteger('unit_deposit')->default(0);
            $t->index('product_id');
        });

        Schema::create('booking_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->string('reference', 60)->unique();
            $t->string('method', 20);
            $t->string('channel', 10)->default('online'); // online|offline
            $t->string('status', 12)->default('pending')->index(); // pending|paid|failed
            $t->unsignedInteger('amount');
            $t->string('note')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->json('gateway_payload')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('number', 40)->unique();
            $t->timestamp('issued_at')->useCurrent();
        });

        // One deposit record per booking. Refund/deduction history lives in `transactions`.
        Schema::create('deposits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedInteger('amount');
            $t->unsignedInteger('received')->default(0);
            $t->unsignedInteger('deducted')->default(0);
            $t->unsignedInteger('refunded')->default(0);
            $t->string('status', 12)->default('pending'); // pending|held|refunded|deducted|partial
            $t->string('deduction_reason')->nullable();
            $t->timestamps();
        });

        Schema::create('rental_checklists', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('booking_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_unit_id')->constrained()->restrictOnDelete();
            $t->string('stage', 10); // pickup|return
            $t->string('condition', 40);
            $t->json('accessories')->nullable();
            $t->boolean('accessories_complete')->default(true);
            $t->text('notes')->nullable();
            $t->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['booking_id', 'stage']);
        });

        Schema::create('rental_returns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $t->dateTime('returned_at');
            $t->unsignedInteger('late_minutes')->default(0);
            $t->unsignedInteger('penalty')->default(0);
            $t->unsignedInteger('damage_charge')->default(0);
            $t->text('notes')->nullable();
            $t->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('damage_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_unit_id')->constrained()->restrictOnDelete();
            $t->string('type', 10)->default('damage'); // damage|lost
            $t->text('description');
            $t->json('images')->nullable();
            $t->date('inspected_on');
            $t->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('charge')->default(0);
            $t->string('status', 12)->default('open'); // open|repairing|resolved
            $t->timestamps();
        });

        Schema::create('maintenance', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_unit_id')->constrained()->cascadeOnDelete();
            $t->string('reason');
            $t->date('starts_on');
            $t->date('ends_on');
            $t->date('completed_on')->nullable();
            $t->unsignedInteger('cost')->default(0);
            $t->string('status', 12)->default('scheduled'); // scheduled|in_progress|completed
            $t->timestamps();
            $t->index(['status', 'starts_on', 'ends_on']);
        });

        Schema::create('transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            // rental|deposit_in|deposit_refund|deposit_deduction|penalty|damage|maintenance
            $t->string('type', 20)->index();
            $t->bigInteger('amount'); // positive = income / cash in, refunds & costs are stored positive with own type
            $t->string('note')->nullable();
            $t->timestamp('occurred_at')->index();
            $t->timestamps();
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // null = admin broadcast
            $t->string('audience', 10)->default('customer'); // customer|admin
            $t->string('type', 30);
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('url')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['user_id', 'read_at']);
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->text('value')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'notifications', 'transactions', 'maintenance', 'damage_reports', 'rental_returns', 'rental_checklists', 'deposits', 'invoices', 'payments', 'booking_status_histories', 'booking_items', 'bookings', 'vouchers', 'package_items', 'packages', 'product_units', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'phone', 'address', 'city', 'is_active']));
    }
};
