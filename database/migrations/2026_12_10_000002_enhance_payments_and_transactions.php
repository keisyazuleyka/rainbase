<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $t) {
            $t->string('kind', 20)->default('full')->after('channel'); // dp|settlement|full|penalty|damage
            $t->dateTime('expires_at')->nullable()->after('amount')->index();
            $t->string('proof_path')->nullable()->after('note');
            $t->foreignId('verified_by')->nullable()->after('recorded_by')->constrained('users')->nullOnDelete();
            $t->timestamp('verified_at')->nullable()->after('paid_at');
        });

        Schema::create('payment_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::table('transactions', function (Blueprint $t) {
            $t->string('code', 40)->nullable()->unique()->after('id');
            $t->string('kind', 30)->nullable()->after('type');
            $t->string('method', 20)->nullable()->after('kind');
            $t->string('status', 20)->default('paid')->after('method')->index();
            $t->foreignId('recorded_by')->nullable()->after('note')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $t) {
            $t->dropConstrainedForeignId('recorded_by');
            $t->dropColumn(['code', 'kind', 'method', 'status']);
        });
        Schema::dropIfExists('payment_status_histories');
        Schema::table('payments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('verified_by');
            $t->dropColumn(['kind', 'expires_at', 'proof_path', 'verified_at']);
        });
    }
};
