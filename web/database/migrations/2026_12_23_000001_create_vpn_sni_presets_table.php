<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vpn_sni_presets')) {
            Schema::create('vpn_sni_presets', function (Blueprint $table) {
                $table->id();
                $table->string('key', 40)->unique();
                $table->string('name', 80);
                $table->string('short_label', 120);
                $table->string('tag', 40)->default('');
                $table->string('type', 20)->default('wildcard'); // default | wildcard | sni_only
                $table->string('host', 180)->nullable();
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_system')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(100);
                $table->timestamps();
            });
        }

        // Auto-seed canonical default presets (100% backward-compatible with legacy keys 1..7)
        $now = now();
        $defaults = [
            [
                'key' => '3',
                'name' => 'Tanpa Konfigurasi (Default SNI)',
                'short_label' => 'Default SNI',
                'tag' => '',
                'type' => 'default',
                'host' => null,
                'description' => 'Menggunakan domain server asli tanpa bug host custom.',
                'is_active' => true,
                'is_system' => true,
                'sort_order' => 1,
            ],
            [
                'key' => '1',
                'name' => 'Zoom (support.zoom.us — Wildcard)',
                'short_label' => 'Zoom (support.zoom.us)',
                'tag' => 'Zoom',
                'type' => 'wildcard',
                'host' => 'support.zoom.us',
                'description' => 'Bug host wildcard Zoom.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 10,
            ],
            [
                'key' => '2',
                'name' => 'Iflix (live.iflix.com)',
                'short_label' => 'Iflix (live.iflix.com)',
                'tag' => 'Iflix',
                'type' => 'sni_only',
                'host' => 'live.iflix.com',
                'description' => 'SNI only Iflix.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 20,
            ],
            [
                'key' => '4',
                'name' => 'TikTok (api24-normal-alisg.tiktokv.com — Wildcard)',
                'short_label' => 'TikTok (api24-normal-alisg.tiktokv.com)',
                'tag' => 'TikTok',
                'type' => 'wildcard',
                'host' => 'api24-normal-alisg.tiktokv.com',
                'description' => 'Bug host wildcard TikTok.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 30,
            ],
            [
                'key' => '5',
                'name' => 'Naver Ava (ava.game.naver.com — Wildcard)',
                'short_label' => 'Naver Ava (ava.game.naver.com)',
                'tag' => 'Naver Ava',
                'type' => 'wildcard',
                'host' => 'ava.game.naver.com',
                'description' => 'Bug host wildcard Naver Ava.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 40,
            ],
            [
                'key' => '6',
                'name' => 'Naver DF (df.game.naver.com — Wildcard)',
                'short_label' => 'Naver DF (df.game.naver.com)',
                'tag' => 'Naver DF',
                'type' => 'wildcard',
                'host' => 'df.game.naver.com',
                'description' => 'Bug host wildcard Naver DF.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 50,
            ],
            [
                'key' => '7',
                'name' => 'Naver Plus Store (plus-store.game.naver.com — Wildcard)',
                'short_label' => 'Naver Plus Store (plus-store.game.naver.com)',
                'tag' => 'Naver Plus',
                'type' => 'wildcard',
                'host' => 'plus-store.game.naver.com',
                'description' => 'Bug host wildcard Naver Plus Store.',
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 60,
            ],
        ];

        foreach ($defaults as $row) {
            if (!DB::table('vpn_sni_presets')->where('key', $row['key'])->exists()) {
                DB::table('vpn_sni_presets')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vpn_sni_presets');
    }
};
