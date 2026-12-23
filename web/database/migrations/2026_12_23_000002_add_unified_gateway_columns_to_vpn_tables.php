<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vpn_servers')) {
            Schema::table('vpn_servers', function (Blueprint $table) {
                if (!Schema::hasColumn('vpn_servers', 'gateway_role')) {
                    $table->string('gateway_role', 24)->default('standalone')->after('is_default');
                }
                if (!Schema::hasColumn('vpn_servers', 'relay_outbound_tag')) {
                    $table->string('relay_outbound_tag', 40)->nullable()->after('gateway_role');
                }
                if (!Schema::hasColumn('vpn_servers', 'relay_protocol')) {
                    $table->string('relay_protocol', 16)->default('vless')->after('relay_outbound_tag');
                }
                if (!Schema::hasColumn('vpn_servers', 'relay_host')) {
                    $table->string('relay_host', 180)->nullable()->after('relay_protocol');
                }
                if (!Schema::hasColumn('vpn_servers', 'relay_port')) {
                    $table->unsignedSmallInteger('relay_port')->default(443)->after('relay_host');
                }
                if (!Schema::hasColumn('vpn_servers', 'relay_uuid')) {
                    $table->text('relay_uuid')->nullable()->after('relay_port');
                }
                if (!Schema::hasColumn('vpn_servers', 'relay_network')) {
                    $table->string('relay_network', 16)->default('ws')->after('relay_uuid');
                }
                if (!Schema::hasColumn('vpn_servers', 'relay_path')) {
                    $table->string('relay_path', 128)->nullable()->after('relay_network');
                }
                if (!Schema::hasColumn('vpn_servers', 'relay_sni')) {
                    $table->string('relay_sni', 180)->nullable()->after('relay_path');
                }
                if (!Schema::hasColumn('vpn_servers', 'relay_allow_insecure')) {
                    $table->boolean('relay_allow_insecure')->default(false)->after('relay_sni');
                }
            });
        }

        if (Schema::hasTable('vpn_accounts')) {
            Schema::table('vpn_accounts', function (Blueprint $table) {
                if (!Schema::hasColumn('vpn_accounts', 'gateway_server_id')) {
                    $table->unsignedBigInteger('gateway_server_id')->nullable()->after('origin_server_id')->index();
                }
                if (!Schema::hasColumn('vpn_accounts', 'routed_server_id')) {
                    $table->unsignedBigInteger('routed_server_id')->nullable()->after('gateway_server_id')->index();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vpn_accounts')) {
            Schema::table('vpn_accounts', function (Blueprint $table) {
                foreach (['routed_server_id', 'gateway_server_id'] as $col) {
                    if (Schema::hasColumn('vpn_accounts', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('vpn_servers')) {
            Schema::table('vpn_servers', function (Blueprint $table) {
                $cols = [
                    'relay_allow_insecure',
                    'relay_sni',
                    'relay_path',
                    'relay_network',
                    'relay_uuid',
                    'relay_port',
                    'relay_host',
                    'relay_protocol',
                    'relay_outbound_tag',
                    'gateway_role',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('vpn_servers', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
