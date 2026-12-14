<?php

use App\Models\ErpSyncLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('erp_sync_logs')) {
            ErpSyncLog::pruneAll();
        }
    }

    public function down(): void
    {
        // Limpeza cíclica de logs não requer reversão.
    }
};
