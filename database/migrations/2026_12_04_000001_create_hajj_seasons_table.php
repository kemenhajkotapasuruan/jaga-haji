<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hajj_seasons', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('hijri_year')->unique();
            $table->unsignedSmallInteger('gregorian_year');
            $table->string('name', 100);
            $table->decimal('default_bpih_amount', 15, 2)->default(0);
            $table->date('repayment_deadline')->nullable();
            $table->date('passport_deadline')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hajj_seasons');
    }
};
