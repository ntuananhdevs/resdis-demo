<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Check indexes hiện có
        $userIndexes = $this->getIndexes('users');
        $invoiceIndexes = $this->getIndexes('invoices');

        Schema::table('users', function (Blueprint $table) use ($userIndexes) {
            if (!in_array('users_email_index', $userIndexes)) {
                $table->index('email');
            }
            if (!in_array('users_created_at_index', $userIndexes)) {
                $table->index('created_at');
            }
        });

        Schema::table('invoices', function (Blueprint $table) use ($invoiceIndexes) {
            // user_id đã có index từ foreign key, skip

            if (!in_array('invoices_status_index', $invoiceIndexes)) {
                $table->index('status');
            }
            if (!in_array('invoices_user_id_status_index', $invoiceIndexes)) {
                $table->index(['user_id', 'status']);
            }
            if (!in_array('invoices_user_id_created_at_index', $invoiceIndexes)) {
                $table->index(['user_id', 'created_at']);
            }
        });
    }

    private function getIndexes(string $table): array
    {
        $indexes = DB::select("SHOW INDEX FROM {$table}");
        return array_unique(array_column($indexes, 'Key_name'));
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['email']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['user_id', 'status']);
            $table->dropIndex(['user_id', 'created_at']);
        });
    }
};
