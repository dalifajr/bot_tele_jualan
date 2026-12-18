<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Recover cleanly if a previous MySQL run created custom_payments but failed while adding FKs
        if (Schema::hasTable('custom_payments')) {
            if (DB::table('custom_payments')->count() === 0) {
                Schema::drop('custom_payments');
            } else {
                return;
            }
        }

        Schema::create('custom_payments', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_ref', 40)->unique();
            $table->string('public_token', 64)->unique();
            $this->addMatchingForeignColumn($table, 'created_by', 'users')->nullable();
            $this->addMatchingForeignColumn($table, 'customer_id', 'users')->nullable();
            $table->string('recipient_name', 120)->nullable();
            $table->string('recipient_contact', 120)->nullable();
            $table->string('title', 160);
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->unsignedBigInteger('amount');
            $table->unsignedSmallInteger('unique_code')->default(0);
            $table->unsignedBigInteger('total_pay')->index();
            $table->boolean('use_unique_code')->default(true);
            $table->string('status', 24)->default('pending')->index();
            $table->string('payment_method', 32)->default('qris');
            $table->string('verified_source', 120)->nullable();
            $this->addMatchingForeignColumn($table, 'verified_by', 'users')->nullable();
            $table->text('listener_payload')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'total_pay'], 'idx_custom_payments_status_total_pay');
            $table->index(['customer_id', 'status'], 'idx_custom_payments_customer_status');

            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('customer_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_payments');
    }

    private function addMatchingForeignColumn(Blueprint $table, string $columnName, string $referencedTable, string $referencedColumn = 'id')
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        $isBigInt = true;
        $isUnsigned = true;

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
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
