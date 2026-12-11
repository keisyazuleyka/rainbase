<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->decimal('weight_kg', 6, 2)->nullable()->after('condition');
            $t->string('dimensions', 100)->nullable()->after('weight_kg');
            $t->text('included_items')->nullable()->after('dimensions');
        });

        Schema::table('bookings', function (Blueprint $t) {
            $t->string('return_method', 20)->default('self_return')->after('fulfillment'); // self_return|rainbase_pickup
            $t->unsignedInteger('return_pickup_fee')->default(0)->after('delivery_fee');
            $t->decimal('delivery_distance_km', 6, 2)->nullable()->after('return_pickup_fee');
            $t->decimal('delivery_lat', 10, 7)->nullable()->after('delivery_distance_km');
            $t->decimal('delivery_lng', 10, 7)->nullable()->after('delivery_lat');
        });

        Schema::create('delivery_zones', function (Blueprint $t) {
            $t->id();
            $t->decimal('min_km', 6, 2);
            $t->decimal('max_km', 6, 2);
            $t->unsignedInteger('fee');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20)->default('outbound'); // outbound|return_pickup
            $t->text('address');
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->decimal('distance_km', 6, 2)->default(0);
            $t->unsignedInteger('fee')->default(0);
            $t->dateTime('scheduled_at')->index();
            $t->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 25)->default('pending')->index(); // pending|preparing|on_the_way|delivered|failed|cancelled
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['booking_id', 'type']);
        });

        Schema::create('delivery_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $t->string('from_status', 25)->nullable();
            $t->string('to_status', 25);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_status_histories');
        Schema::dropIfExists('deliveries');
        Schema::dropIfExists('delivery_zones');
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn(['return_method', 'return_pickup_fee', 'delivery_distance_km', 'delivery_lat', 'delivery_lng']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['weight_kg', 'dimensions', 'included_items']));
    }
};
