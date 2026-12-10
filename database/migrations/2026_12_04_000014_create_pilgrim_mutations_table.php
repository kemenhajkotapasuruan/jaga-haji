<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilgrim_mutations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hajj_season_id')->constrained('hajj_seasons')->cascadeOnDelete();
            $table->foreignId('pilgrim_id')->nullable()->constrained('pilgrims')->nullOnDelete();
            $table->string('no_porsi', 20)->index();
            $table->string('pilgrim_name', 150);
            $table->string('origin_city', 100)->default('KOTA PASURUAN');
            $table->string('origin_province', 100)->default('JAWA TIMUR');
            $table->string('origin_embarkation', 10)->default('SUB');
            $table->string('destination_city', 100);
            $table->string('destination_province', 100)->default('JAWA TIMUR');
            $table->string('destination_embarkation', 10)->default('SUB');
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_branch_name', 150)->nullable();
            $table->string('reason', 150)->default('PINDAH DOMISILI');
            $table->date('input_date')->nullable();
            $table->string('letter_no', 100)->nullable();
            $table->date('letter_date')->nullable();
            $table->string('letter_file_path', 255)->nullable();
            $table->enum('status', ['DIAJUKAN', 'DIPROSES', 'SELESAI', 'DITOLAK'])->default('DIAJUKAN')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilgrim_mutations');
    }
};
