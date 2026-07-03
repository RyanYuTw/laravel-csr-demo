<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('order_no')->unique();
            $table->enum('status', ['pending', 'paid', 'shipped', 'completed', 'cancelled'])->default('pending');
            $table->unsignedInteger('total_amount');
            $table->timestamps();

            $table->index(['user_id', 'status']); // 會員訂單列表常用查詢
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
