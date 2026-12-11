<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('panel_releases', function (Blueprint $table) {
            if (!Schema::hasColumn('panel_releases', 'manifest_json')) {
                $table->longText('manifest_json')->nullable()->after('changelog');
            }
            if (!Schema::hasColumn('panel_releases', 'manifest_sig_b64')) {
                $table->text('manifest_sig_b64')->nullable()->after('manifest_json');
            }
        });
    }

    public function down(): void
    {
        Schema::table('panel_releases', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                'manifest_json',
                'manifest_sig_b64',
            ], fn (string $col) => Schema::hasColumn('panel_releases', $col)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
