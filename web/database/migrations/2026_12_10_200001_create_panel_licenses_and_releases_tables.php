<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Recover cleanly if a previous MySQL run created panel_licenses but failed adding FK
        if (Schema::hasTable('panel_licenses') && !Schema::hasTable('panel_releases')) {
            if (DB::table('panel_licenses')->count() === 0) {
                Schema::drop('panel_licenses');
            }
        }

        if (!Schema::hasTable('panel_licenses')) {
            Schema::create('panel_licenses', function (Blueprint $table) {
                $table->id();
                $this->addMatchingForeignColumn($table, 'user_id', 'users')->nullable();
                $table->string('label', 120);
                $table->string('license_key', 64)->unique();
                $table->string('allowed_ip', 45)->nullable()->index();
                $table->string('machine_id_hash', 64)->nullable()->index();
                $table->unsignedSmallInteger('max_ip_changes')->default(2);
                $table->unsignedSmallInteger('ip_change_count')->default(0);
                $table->unsignedSmallInteger('max_installs')->default(5);
                $table->unsignedSmallInteger('install_count')->default(0);
                $table->timestamp('expires_at')->nullable()->index(); // null = Lifetime
                $table->string('status', 20)->default('active')->index(); // active, suspended, revoked
                $table->string('watermark_code', 32)->unique();
                $table->timestamp('last_heartbeat_at')->nullable();
                $table->string('last_ip', 45)->nullable();
                $table->string('last_panel_version', 40)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('panel_releases')) {
            Schema::create('panel_releases', function (Blueprint $table) {
                $table->id();
                $table->string('version', 40)->unique();
                $table->string('download_url', 500);
                $table->string('enc_sha256', 64);
                $table->string('plain_sha256', 64);
                $table->text('aes_key_encrypted');
                $table->boolean('is_active')->default(false)->index();
                $table->text('changelog')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('panel_license_logs')) {
            Schema::create('panel_license_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('panel_license_id')->nullable()->constrained('panel_licenses')->cascadeOnDelete();
                $table->string('event', 40)->index();
                $table->string('ip_address', 45)->nullable();
                $table->string('machine_id_hash', 64)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('panel_license_logs');
        Schema::dropIfExists('panel_releases');
        Schema::dropIfExists('panel_licenses');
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
