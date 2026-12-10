<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('panel_licenses', function (Blueprint $table) {
            if (!Schema::hasColumn('panel_licenses', 'push_domain')) {
                $table->string('push_domain', 190)->nullable()->after('last_panel_version');
            }
            if (!Schema::hasColumn('panel_licenses', 'push_secret_encrypted')) {
                $table->text('push_secret_encrypted')->nullable()->after('push_domain');
            }
            if (!Schema::hasColumn('panel_licenses', 'push_agent_ready')) {
                $table->boolean('push_agent_ready')->default(false)->after('push_secret_encrypted');
            }
            if (!Schema::hasColumn('panel_licenses', 'last_push_sync_at')) {
                $table->timestamp('last_push_sync_at')->nullable()->after('push_agent_ready');
            }
            if (!Schema::hasColumn('panel_licenses', 'last_push_status')) {
                $table->string('last_push_status', 40)->nullable()->after('last_push_sync_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('panel_licenses', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                'push_domain',
                'push_secret_encrypted',
                'push_agent_ready',
                'last_push_sync_at',
                'last_push_status',
            ], fn (string $col) => Schema::hasColumn('panel_licenses', $col)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
