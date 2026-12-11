<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->boolean('has_sizes')->default(false)->after('condition');
            $t->string('size_type', 20)->nullable()->after('has_sizes'); // clothing|footwear
        });

        Schema::table('product_units', function (Blueprint $t) {
            $t->string('size', 15)->nullable()->after('code')->index();
        });

        Schema::table('booking_items', function (Blueprint $t) {
            $t->string('size', 15)->nullable()->after('name');
        });

        Schema::table('packages', function (Blueprint $t) {
            $t->string('category', 20)->default('camping')->after('slug')->index(); // camping|tektok
        });

        Schema::table('package_items', function (Blueprint $t) {
            $t->string('size', 15)->nullable()->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('package_items', fn (Blueprint $t) => $t->dropColumn('size'));
        Schema::table('packages', fn (Blueprint $t) => $t->dropColumn('category'));
        Schema::table('booking_items', fn (Blueprint $t) => $t->dropColumn('size'));
        Schema::table('product_units', fn (Blueprint $t) => $t->dropColumn('size'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['has_sizes', 'size_type']));
    }
};
