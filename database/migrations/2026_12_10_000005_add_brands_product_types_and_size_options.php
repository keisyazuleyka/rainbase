<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('logo')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('product_types', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::table('products', function (Blueprint $t) {
            $t->foreignId('brand_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            $t->foreignId('product_type_id')->nullable()->after('brand_id')->constrained('product_types')->nullOnDelete();
            $t->json('size_options')->nullable()->after('size_type');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('product_type_id');
            $t->dropConstrainedForeignId('brand_id');
            $t->dropColumn('size_options');
        });
        Schema::dropIfExists('product_types');
        Schema::dropIfExists('brands');
    }
};
