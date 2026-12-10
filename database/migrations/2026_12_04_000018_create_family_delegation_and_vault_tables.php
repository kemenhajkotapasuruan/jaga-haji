<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_groups', function (Blueprint $table) {
            $table->id();
            $table->string('group_code', 30)->unique();
            $table->string('name', 150);
            $table->string('phone_reference', 30)->nullable();
            $table->text('address_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('pilgrims', function (Blueprint $table) {
            $table->foreignId('family_group_id')->nullable()->after('district_id')->constrained('family_groups')->nullOnDelete();
            $table->string('family_role', 40)->nullable()->after('family_group_id')->comment('KEPALA_KELUARGA, PASANGAN, ANAK, ORANGTUA, LAINNYA');
        });

        Schema::create('pilgrim_delegations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pilgrim_id')->constrained('pilgrims')->cascadeOnDelete();
            $table->string('previous_holder_name', 150);
            $table->string('new_holder_name', 150);
            $table->enum('reason', ['WAFAT', 'SAKIT_PERMANEN', 'LAINNYA'])->default('WAFAT');
            $table->string('relationship', 80)->nullable();
            $table->date('delegated_at')->nullable();
            $table->string('letter_no', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('pilgrim_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pilgrim_id')->constrained('pilgrims')->cascadeOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained('pilgrim_enrollments')->nullOnDelete();
            $table->enum('document_type', [
                'KTP',
                'KK',
                'PASPOR_ID',
                'ENDORSEMENT',
                'BUKTI_LUNAS',
                'SUKET_KANWIL',
                'FOTO_PASPOR',
                'DOKUMEN_MAHRAM',
                'SURAT_MUTASI',
                'LAINNYA',
            ])->index();
            $table->string('title', 150);
            $table->string('file_path', 255);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilgrim_files');
        Schema::dropIfExists('pilgrim_delegations');
        Schema::table('pilgrims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('family_group_id');
            $table->dropColumn('family_role');
        });
        Schema::dropIfExists('family_groups');
    }
};
