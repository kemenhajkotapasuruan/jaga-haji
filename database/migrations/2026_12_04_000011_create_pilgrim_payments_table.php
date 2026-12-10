<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilgrim_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->unique()->constrained('pilgrim_enrollments')->cascadeOnDelete();
            $table->enum('payment_status', ['BELUM_LUNAS', 'LUNAS'])->default('BELUM_LUNAS')->index();
            $table->enum('siskohat_pay_code', ['C', 'L'])->default('C');
            $table->decimal('initial_deposit', 15, 2)->default(0);
            $table->decimal('bpih_cost', 15, 2)->nullable();
            $table->decimal('previous_deposit', 15, 2)->nullable();
            $table->decimal('repayment_amount', 15, 2)->nullable();
            $table->decimal('visa_fee', 15, 2)->default(0);
            $table->decimal('benefit_value', 15, 2)->nullable();
            $table->date('paid_at')->nullable()->index();
            $table->string('delayed_paid_year', 20)->nullable();
            $table->string('ex_bank', 100)->nullable();
            $table->boolean('is_reserve_payment')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilgrim_payments');
    }
};
