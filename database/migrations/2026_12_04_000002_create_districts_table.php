<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('province_code', 10)->default('1300');
            $table->string('province_name', 100)->default('JAWA TIMUR');
            $table->string('city_code', 10)->default('1304');
            $table->string('city_name', 100)->default('KOTA PASURUAN');
            $table->string('name', 100)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('districts');
    }
};
