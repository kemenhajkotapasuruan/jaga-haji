<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pilgrim_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('pilgrim_payments', 'dam_status')) {
                $table->enum('dam_status', ['BELUM', 'SUDAH'])
                    ->default('BELUM')
                    ->after('is_reserve_payment')
                    ->index();
            }
            if (! Schema::hasColumn('pilgrim_payments', 'dam_confirm_code')) {
                $table->string('dam_confirm_code', 40)->nullable()->after('dam_status');
            }
            if (! Schema::hasColumn('pilgrim_payments', 'dam_type')) {
                $table->string('dam_type', 120)->nullable()->after('dam_confirm_code')->index();
            }
            if (! Schema::hasColumn('pilgrim_payments', 'dam_bank_name')) {
                $table->string('dam_bank_name', 100)->nullable()->after('dam_type');
            }
            if (! Schema::hasColumn('pilgrim_payments', 'dam_depositor_name')) {
                $table->string('dam_depositor_name', 150)->nullable()->after('dam_bank_name');
            }
            if (! Schema::hasColumn('pilgrim_payments', 'dam_reference_note')) {
                $table->string('dam_reference_note', 255)->nullable()->after('dam_depositor_name');
            }
            if (! Schema::hasColumn('pilgrim_payments', 'dam_paid_at')) {
                $table->date('dam_paid_at')->nullable()->after('dam_reference_note');
            }
            if (! Schema::hasColumn('pilgrim_payments', 'dam_handed_to_laz_at')) {
                $table->date('dam_handed_to_laz_at')->nullable()->after('dam_paid_at');
            }
            if (! Schema::hasColumn('pilgrim_payments', 'dam_distributed_by_laz_at')) {
                $table->date('dam_distributed_by_laz_at')->nullable()->after('dam_handed_to_laz_at');
            }
            if (! Schema::hasColumn('pilgrim_payments', 'dam_receipt_no')) {
                $table->string('dam_receipt_no', 120)->nullable()->after('dam_distributed_by_laz_at');
            }
            if (! Schema::hasColumn('pilgrim_payments', 'dam_source_file')) {
                $table->string('dam_source_file', 150)->nullable()->after('dam_receipt_no');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pilgrim_payments', function (Blueprint $table) {
            $cols = [
                'dam_status',
                'dam_confirm_code',
                'dam_type',
                'dam_bank_name',
                'dam_depositor_name',
                'dam_reference_note',
                'dam_paid_at',
                'dam_handed_to_laz_at',
                'dam_distributed_by_laz_at',
                'dam_receipt_no',
                'dam_source_file',
            ];

            foreach ($cols as $col) {
                if (Schema::hasColumn('pilgrim_payments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
