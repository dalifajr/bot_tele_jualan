<?php

namespace App\Services\Vpn;

use App\Models\VpnServer;
use Illuminate\Support\Facades\Http;

class CloudflareDnsService
{
    private const API_BASE = 'https://api.cloudflare.com/client/v4';

    public function verifyConfig(VpnServer $server): array
    {
        if (!$server->hasCloudflareConfig()) {
            return [
                'success' => false,
                'message' => 'Konfigurasi Cloudflare belum lengkap (API Token, Zone ID, dan minimal 1 DNS Record wajib diisi).',
                'records' => [],
            ];
        }

        $token = (string) $server->cf_api_token;
        $zoneId = trim((string) $server->cf_zone_id);
        $names = array_values(array_unique(array_filter(array_map('trim', (array) $server->cf_dns_records))));

        try {
            $zoneResp = Http::timeout(12)
                ->withToken($token)
                ->acceptJson()
                ->get(self::API_BASE . "/zones/{$zoneId}");

            if (!$zoneResp->successful() || !($zoneResp->json('success') === true)) {
                $cfErr = $zoneResp->json('errors.0.message') ?: ('HTTP ' . $zoneResp->status());
                return [
                    'success' => false,
                    'message' => "Gagal memverifikasi Zone Cloudflare: {$cfErr}",
                    'records' => [],
                ];
            }

            $zoneName = (string) ($zoneResp->json('result.name') ?? $zoneId);
            $found = [];
            $missing = [];

            foreach ($names as $recordName) {
                $recResp = Http::timeout(12)
                    ->withToken($token)
                    ->acceptJson()
                    ->get(self::API_BASE . "/zones/{$zoneId}/dns_records", [
                        'type' => 'A',
                        'name' => $recordName,
                    ]);

                $items = is_array($recResp->json('result')) ? $recResp->json('result') : [];
                if (empty($items)) {
                    $missing[] = $recordName;
                    continue;
                }

                foreach ($items as $item) {
                    $found[] = [
                        'id' => (string) ($item['id'] ?? ''),
                        'name' => (string) ($item['name'] ?? $recordName),
                        'content' => (string) ($item['content'] ?? ''),
                        'proxied' => (bool) ($item['proxied'] ?? false),
                        'ttl' => (int) ($item['ttl'] ?? 1),
                    ];
                }
            }

            if (empty($found)) {
                return [
                    'success' => false,
                    'zone' => $zoneName,
                    'message' => 'Zone valid (' . $zoneName . '), tetapi tidak ada A record yang cocok: ' . implode(', ', $missing),
                    'records' => [],
                ];
            }

            $msg = "Cloudflare Zone {$zoneName} terhubung (" . count($found) . ' A record siap failover).';
            if (!empty($missing)) {
                $msg .= ' Tidak ditemukan: ' . implode(', ', $missing) . '.';
            }

            return [
                'success' => true,
                'zone' => $zoneName,
                'message' => $msg,
                'records' => $found,
                'missing' => $missing,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Gagal menghubungi Cloudflare API: ' . $e->getMessage(),
                'records' => [],
            ];
        }
    }

    public function switchRecordsToIp(VpnServer $server, string $targetIp): array
    {
        if (!filter_var($targetIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return [
                'success' => false,
                'updated' => 0,
                'failed' => 0,
                'message' => "Target IP tidak valid untuk A record Cloudflare: {$targetIp}",
                'details' => [],
            ];
        }

        if (!$server->hasCloudflareConfig()) {
            return [
                'success' => false,
                'updated' => 0,
                'failed' => 0,
                'message' => 'Konfigurasi Cloudflare belum diisi pada server ini.',
                'details' => [],
            ];
        }

        $token = (string) $server->cf_api_token;
        $zoneId = trim((string) $server->cf_zone_id);
        $names = array_values(array_unique(array_filter(array_map('trim', (array) $server->cf_dns_records))));

        $updated = 0;
        $failed = 0;
        $details = [];

        foreach ($names as $recordName) {
            try {
                $recResp = Http::timeout(12)
                    ->withToken($token)
                    ->acceptJson()
                    ->get(self::API_BASE . "/zones/{$zoneId}/dns_records", [
                        'type' => 'A',
                        'name' => $recordName,
                    ]);

                $items = is_array($recResp->json('result')) ? $recResp->json('result') : [];
                if (empty($items)) {
                    $failed++;
                    $details[] = "{$recordName}: tidak ditemukan";
                    continue;
                }

                foreach ($items as $item) {
                    $recId = (string) ($item['id'] ?? '');
                    if ($recId === '') {
                        continue;
                    }

                    $patchResp = Http::timeout(12)
                        ->withToken($token)
                        ->acceptJson()
                        ->patch(self::API_BASE . "/zones/{$zoneId}/dns_records/{$recId}", [
                            'type' => 'A',
                            'name' => (string) ($item['name'] ?? $recordName),
                            'content' => $targetIp,
                            'ttl' => (int) ($item['ttl'] ?? 1),
                            'proxied' => (bool) ($item['proxied'] ?? false),
                        ]);

                    if ($patchResp->successful() && $patchResp->json('success') === true) {
                        $updated++;
                        $oldIp = (string) ($item['content'] ?? '?');
                        $details[] = "{$recordName}: {$oldIp} -> {$targetIp}";
                    } else {
                        $failed++;
                        $err = $patchResp->json('errors.0.message') ?: ('HTTP ' . $patchResp->status());
                        $details[] = "{$recordName}: gagal ({$err})";
                    }
                }
            } catch (\Throwable $e) {
                $failed++;
                $details[] = "{$recordName}: error ({$e->getMessage()})";
            }
        }

        return [
            'success' => $updated > 0 && $failed === 0,
            'partial' => $updated > 0 && $failed > 0,
            'updated' => $updated,
            'failed' => $failed,
            'message' => $updated > 0
                ? "DNS Cloudflare diperbarui ({$updated} sukses" . ($failed > 0 ? ", {$failed} gagal" : '') . ") ke {$targetIp}."
                : 'Gagal memperbarui DNS Cloudflare: ' . implode('; ', $details),
            'details' => $details,
        ];
    }
}
