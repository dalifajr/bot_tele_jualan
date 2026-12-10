<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vpn_servers')) {
            Schema::table('vpn_servers', function (Blueprint $table) {
                if (!Schema::hasColumn('vpn_servers', 'public_ip')) {
                    $table->string('public_ip', 45)->nullable()->after('region');
                }
                if (!Schema::hasColumn('vpn_servers', 'fallback_server_id')) {
                    $this->addMatchingForeignColumn($table, 'fallback_server_id', 'vpn_servers')->nullable()->after('is_default');
                    $table->foreign('fallback_server_id')->references('id')->on('vpn_servers')->nullOnDelete();
                }
                if (!Schema::hasColumn('vpn_servers', 'failover_mode')) {
                    $table->string('failover_mode', 24)->default('manual')->after('fallback_server_id');
                }
                if (!Schema::hasColumn('vpn_servers', 'failover_threshold')) {
                    $table->unsignedTinyInteger('failover_threshold')->default(3)->after('failover_mode');
                }
                if (!Schema::hasColumn('vpn_servers', 'consecutive_failures')) {
                    $table->unsignedSmallInteger('consecutive_failures')->default(0)->after('failover_threshold');
                }
                if (!Schema::hasColumn('vpn_servers', 'is_failed_over')) {
                    $table->boolean('is_failed_over')->default(false)->after('consecutive_failures');
                }
                if (!Schema::hasColumn('vpn_servers', 'failed_over_at')) {
                    $table->timestamp('failed_over_at')->nullable()->after('is_failed_over');
                }
                if (!Schema::hasColumn('vpn_servers', 'failed_over_to_server_id')) {
                    $this->addMatchingForeignColumn($table, 'failed_over_to_server_id', 'vpn_servers')->nullable()->after('failed_over_at');
                    $table->foreign('failed_over_to_server_id')->references('id')->on('vpn_servers')->nullOnDelete();
                }
                if (!Schema::hasColumn('vpn_servers', 'last_down_notified_at')) {
                    $table->timestamp('last_down_notified_at')->nullable()->after('failed_over_to_server_id');
                }
                if (!Schema::hasColumn('vpn_servers', 'cf_api_token')) {
                    $table->text('cf_api_token')->nullable()->after('last_down_notified_at');
                }
                if (!Schema::hasColumn('vpn_servers', 'cf_zone_id')) {
                    $table->string('cf_zone_id', 64)->nullable()->after('cf_api_token');
                }
                if (!Schema::hasColumn('vpn_servers', 'cf_dns_records')) {
                    $table->json('cf_dns_records')->nullable()->after('cf_zone_id');
                }
            });
        }

        if (Schema::hasTable('vpn_accounts')) {
            Schema::table('vpn_accounts', function (Blueprint $table) {
                if (!Schema::hasColumn('vpn_accounts', 'subscription_token')) {
                    $table->string('subscription_token', 48)->nullable()->unique()->after('uuid');
                }
                if (!Schema::hasColumn('vpn_accounts', 'origin_server_id')) {
                    $this->addMatchingForeignColumn($table, 'origin_server_id', 'vpn_servers')->nullable()->after('vpn_server_id');
                    $table->foreign('origin_server_id')->references('id')->on('vpn_servers')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vpn_accounts')) {
            Schema::table('vpn_accounts', function (Blueprint $table) {
                if (Schema::hasColumn('vpn_accounts', 'origin_server_id')) {
                    $table->dropForeign(['origin_server_id']);
                    $table->dropColumn('origin_server_id');
                }
                if (Schema::hasColumn('vpn_accounts', 'subscription_token')) {
                    $table->dropUnique(['subscription_token']);
                    $table->dropColumn('subscription_token');
                }
            });
        }

        if (Schema::hasTable('vpn_servers')) {
            Schema::table('vpn_servers', function (Blueprint $table) {
                foreach (['fallback_server_id', 'failed_over_to_server_id'] as $fkCol) {
                    if (Schema::hasColumn('vpn_servers', $fkCol)) {
                        $table->dropForeign([$fkCol]);
                    }
                }
                $cols = array_filter([
                    'public_ip',
                    'fallback_server_id',
                    'failover_mode',
                    'failover_threshold',
                    'consecutive_failures',
                    'is_failed_over',
                    'failed_over_at',
                    'failed_over_to_server_id',
                    'last_down_notified_at',
                    'cf_api_token',
                    'cf_zone_id',
                    'cf_dns_records',
                ], fn ($col) => Schema::hasColumn('vpn_servers', $col));

                if (!empty($cols)) {
                    $table->dropColumn(array_values($cols));
                }
            });
        }
    }

    private function addMatchingForeignColumn(Blueprint $table, string $columnName, string $referencedTable, string $referencedColumn = 'id')
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        $isBigInt = true;
        $isUnsigned = true;

        if ($driver === 'mysql') {
            $database = $connection->getDatabaseName();
            $row = DB::selectOne(
                'SELECT DATA_TYPE, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$database, $referencedTable, $referencedColumn]
            );
            if ($row) {
                $dataType = strtolower((string) $row->DATA_TYPE);
                $columnType = strtolower((string) $row->COLUMN_TYPE);
                $isBigInt = str_contains($dataType, 'bigint');
                $isUnsigned = str_contains($columnType, 'unsigned');
            }
        } elseif ($driver === 'sqlite') {
            $rows = DB::select("PRAGMA table_info({$referencedTable})");
            foreach ($rows as $row) {
                if ($row->name === $referencedColumn) {
                    $type = strtolower((string) $row->type);
                    $isBigInt = str_contains($type, 'bigint') || str_contains($type, 'integer') || $type === '';
                    $isUnsigned = str_contains($type, 'unsigned');
                    break;
                }
            }
        }

        if ($isBigInt) {
            return $isUnsigned
                ? $table->unsignedBigInteger($columnName)
                : $table->bigInteger($columnName);
        }

        return $isUnsigned
            ? $table->unsignedInteger($columnName)
            : $table->integer($columnName);
    }
};
