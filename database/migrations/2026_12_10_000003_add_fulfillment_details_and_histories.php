<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('oauth_provider', 30)->nullable()->after('role');
            $t->string('oauth_id', 100)->nullable()->after('oauth_provider');
        });

        Schema::table('bookings', function (Blueprint $t) {
            $t->string('recipient_name', 120)->nullable()->after('customer_address');
            $t->string('recipient_phone', 30)->nullable()->after('recipient_name');
            $t->string('delivery_landmark', 255)->nullable()->after('recipient_phone');
            $t->dateTime('delivery_schedule')->nullable()->after('delivery_lng');
            $t->text('return_pickup_address')->nullable()->after('return_method');
            $t->dateTime('return_pickup_schedule')->nullable()->after('return_pickup_address');
        });

        Schema::create('booking_fulfillment_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->string('from_method', 20)->nullable();
            $t->string('to_method', 20);
            $t->text('from_address')->nullable();
            $t->text('to_address')->nullable();
            $t->unsignedInteger('old_fee')->default(0);
            $t->unsignedInteger('new_fee')->default(0);
            $t->string('reason')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_fulfillment_histories');
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn([
            'recipient_name', 'recipient_phone', 'delivery_landmark',
            'delivery_schedule', 'return_pickup_address', 'return_pickup_schedule',
        ]));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['oauth_provider', 'oauth_id']));
    }
};
