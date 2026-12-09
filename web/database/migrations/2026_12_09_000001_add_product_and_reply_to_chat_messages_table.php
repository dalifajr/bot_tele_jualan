<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('chat_messages')) {
            return;
        }

        Schema::table('chat_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('chat_messages', 'product_id')) {
                $table->unsignedBigInteger('product_id')->nullable()->after('attachment_type')->index();
            }
            if (!Schema::hasColumn('chat_messages', 'reply_to_message_id')) {
                $table->unsignedBigInteger('reply_to_message_id')->nullable()->after('product_id')->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('chat_messages')) {
            return;
        }

        Schema::table('chat_messages', function (Blueprint $table) {
            $dropCols = [];
            if (Schema::hasColumn('chat_messages', 'reply_to_message_id')) {
                $dropCols[] = 'reply_to_message_id';
            }
            if (Schema::hasColumn('chat_messages', 'product_id')) {
                $dropCols[] = 'product_id';
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
