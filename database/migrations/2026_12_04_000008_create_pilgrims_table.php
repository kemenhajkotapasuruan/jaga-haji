<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilgrims', function (Blueprint $table) {
            $table->id();
            $table->string('no_porsi', 20)->unique();
            $table->string('no_spph', 30)->nullable()->index();
            $table->string('nik', 30)->nullable()->index();
            $table->boolean('nik_is_valid')->default(false)->index();
            $table->string('full_name', 150)->index();
            $table->string('father_name', 150)->nullable();
            $table->string('passport_name', 150)->nullable();
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('blood_type', ['A', 'B', 'AB', 'O', 'X'])->nullable();
            $table->string('occupation_code', 10)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('education_code', 10)->nullable();
            $table->string('education', 50)->nullable();
            $table->text('address')->nullable();
            $table->string('rt', 10)->nullable();
            $table->string('rw', 10)->nullable();
            $table->foreignId('subdistrict_id')->nullable()->constrained('subdistricts')->nullOnDelete();
            $table->string('raw_subdistrict', 100)->nullable();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->string('postal_code', 10)->nullable();
            $table->string('city_name', 100)->default('KOTA PASURUAN');
            $table->string('province_name', 100)->default('JAWA TIMUR');
            $table->string('phone_home', 30)->nullable();
            $table->string('phone_mobile', 30)->nullable();
            $table->boolean('phone_is_valid')->default(false)->index();
            $table->date('registered_at')->nullable();
            $table->date('delegated_at')->nullable();
            $table->enum('hajj_history_status', ['BELUM', 'SUDAH'])->default('BELUM');
            $table->string('siskohat_active_status', 20)->default('ACTIVE');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilgrims');
    }
};
