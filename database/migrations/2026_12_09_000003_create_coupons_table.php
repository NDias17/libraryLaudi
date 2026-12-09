<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_rule_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ebook_id')->constrained()->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->unsignedTinyInteger('percentage');
            $table->timestamp('valid_from');
            $table->timestamp('valid_until');
            // Null means available or expired; only reserved/used are persisted.
            $table->string('status', 20)->nullable()->default(null);
            $table->foreignId('purchase_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('reserved_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->unique(['coupon_rule_id', 'user_id', 'ebook_id'], 'coupons_rule_user_ebook_unique');
            // The design contract also forbids multiple coupons per reader/Ebook across rules.
            $table->unique(['user_id', 'ebook_id'], 'coupons_user_ebook_unique');
            $table->index(['user_id', 'status', 'valid_until']);
            $table->index(['ebook_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
