<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id')->unique();
            $table->string('ref_id');
            $table->string('order_id')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('remark')->nullable();
            $table->string('status')->default('INITIATED');
            $table->string('upi_id')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('upi_txn_id')->nullable();
            $table->string('cust_ref_no')->nullable();
            $table->string('mcc')->nullable();
            $table->timestamp('txn_time')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
