<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 40)->default('operator_phu')->after('password');
            $table->foreignId('kbihu_id')->nullable()->after('role')->constrained('kbihus')->nullOnDelete();
            $table->foreignId('district_id')->nullable()->after('kbihu_id')->constrained('districts')->nullOnDelete();
            $table->string('phone', 30)->nullable()->after('district_id');
            $table->boolean('is_active')->default(true)->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kbihu_id');
            $table->dropConstrainedForeignId('district_id');
            $table->dropColumn(['role', 'phone', 'is_active']);
        });
    }
};
