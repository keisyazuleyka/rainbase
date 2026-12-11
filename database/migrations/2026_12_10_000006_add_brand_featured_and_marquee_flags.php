<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $t) {
            $t->boolean('is_featured')->default(false)->after('is_active');
            $t->unsignedInteger('featured_order')->default(0)->after('is_featured');
            $t->boolean('show_in_marquee')->default(true)->after('featured_order');
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $t) {
            $t->dropColumn(['is_featured', 'featured_order', 'show_in_marquee']);
        });
    }
};
