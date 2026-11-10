<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedSmallInteger('unique_code')->default(0)->after('amount');
            $table->decimal('total_amount', 12, 2)->default(0)->after('unique_code');

            $table->string('payment_proof_path')->nullable()->after('payment_method');
            $table->string('payment_reference')->nullable()->after('payment_proof_path');
            $table->text('payment_note')->nullable()->after('payment_reference');

            $table->timestamp('confirmed_at')->nullable()->after('paid_at');
            $table->foreignId('verified_by')->nullable()->after('confirmed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->text('rejection_reason')->nullable()->after('verified_at');

            $table->index(['payment_method', 'status']);
        });

        // Status manual: pending (PENDING_PAYMENT), waiting_verification,
        // success (PAID), rejected, failed, expired.
        // ENUM hanya ada di MySQL; sqlite/testing memakai varchar.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE transactions MODIFY status ENUM('pending','waiting_verification','success','rejected','failed','expired') NOT NULL DEFAULT 'pending'");
        }

        DB::statement('UPDATE transactions SET total_amount = amount WHERE total_amount = 0');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE transactions MODIFY status ENUM('pending','success','failed','expired') NOT NULL DEFAULT 'pending'");
        }

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropIndex(['payment_method', 'status']);
            $table->dropColumn([
                'unique_code', 'total_amount', 'payment_proof_path', 'payment_reference',
                'payment_note', 'confirmed_at', 'verified_by', 'verified_at', 'rejection_reason',
            ]);
        });
    }
};
