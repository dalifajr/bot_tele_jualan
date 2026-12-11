<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\PanelLicense\PanelLicenseCryptoService;
use App\Services\PanelLicense\PanelLicenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PanelLicenseGatewayController extends Controller
{
    public function __construct(
        protected PanelLicenseService $licenseService,
        protected PanelLicenseCryptoService $crypto
    ) {}

    public function publicKey(): Response|JsonResponse
    {
        $pem = $this->crypto->getPublicKeyPem();
        if ($pem === '') {
            $keys = $this->crypto->ensureKeysExist();
            $pem = $keys['public_key'];
        }

        return response($pem, 200, [
            'Content-Type' => 'application/x-pem-file; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    public function activate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'machine_id_hash' => ['required', 'string', 'min:16', 'max:64'],
            'panel_version' => ['nullable', 'string', 'max:40'],
            'panel_domain' => ['nullable', 'string', 'max:190'],
            'push_agent_ready' => ['nullable', 'boolean'],
        ]);

        $res = $this->licenseService->activate(
            (string) $validated['license_key'],
            (string) $request->ip(),
            (string) $validated['machine_id_hash'],
            $validated['panel_version'] ?? null,
            $request->userAgent(),
            $validated['panel_domain'] ?? null,
            array_key_exists('push_agent_ready', $validated) ? (bool) $validated['push_agent_ready'] : null
        );

        return response()->json($res, (int) ($res['http_status'] ?? 200));
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'machine_id_hash' => ['required', 'string', 'min:16', 'max:64'],
            'panel_version' => ['nullable', 'string', 'max:40'],
            'panel_domain' => ['nullable', 'string', 'max:190'],
            'push_agent_ready' => ['nullable', 'boolean'],
            'manifest_version' => ['nullable', 'string', 'max:40'],
            'tamper_files' => ['nullable', 'array', 'max:25'],
            'tamper_files.*' => ['string', 'max:200'],
        ]);

        $res = $this->licenseService->heartbeat(
            (string) $validated['license_key'],
            (string) $request->ip(),
            (string) $validated['machine_id_hash'],
            $validated['panel_version'] ?? null,
            $request->userAgent(),
            $validated['panel_domain'] ?? null,
            array_key_exists('push_agent_ready', $validated) ? (bool) $validated['push_agent_ready'] : null,
            $validated['tamper_files'] ?? [],
            $validated['manifest_version'] ?? null
        );

        return response()->json($res, (int) ($res['http_status'] ?? 200));
    }

    public function releaseKey(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'machine_id_hash' => ['required', 'string', 'min:16', 'max:64'],
            'version' => ['nullable', 'string', 'max:40'],
        ]);

        $res = $this->licenseService->issueReleaseKey(
            (string) $validated['license_key'],
            (string) $request->ip(),
            (string) $validated['machine_id_hash'],
            $validated['version'] ?? null,
            $request->userAgent()
        );

        return response()->json($res, (int) ($res['http_status'] ?? 200));
    }

    public function storeRelease(Request $request): JsonResponse
    {
        $auth = $this->crypto->verifyPublishSignature(
            (string) $request->bearerToken(),
            (string) $request->header('X-Release-Timestamp', ''),
            (string) $request->header('X-Release-Signature', ''),
            (string) $request->getContent()
        );

        if (empty($auth['ok'])) {
            return response()->json($auth, (int) ($auth['http_status'] ?? 401));
        }

        $validated = $request->validate([
            'version' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
            'download_url' => [
                'required',
                'url',
                'max:500',
                'regex:/^https:\/\/(raw\.githubusercontent\.com|github\.com)\//i',
            ],
            'enc_sha256' => ['required', 'string', 'size:64', 'regex:/^[a-fA-F0-9]{64}$/'],
            'plain_sha256' => ['required', 'string', 'size:64', 'regex:/^[a-fA-F0-9]{64}$/'],
            'aes_key' => ['required', 'string', 'min:32', 'max:128'],
            'changelog' => ['nullable', 'string', 'max:2000'],
            'manifest_json' => ['nullable'],
            'set_active' => ['nullable', 'boolean'],
        ]);

        $release = $this->licenseService->upsertRelease($validated);

        try {
            DB::table('audit_logs')->insert([
                'action' => 'panel_release_auto_published',
                'actor_id' => null,
                'entity_type' => 'panel_release',
                'entity_id' => $release->id,
                'detail' => AuditLog::maskSensitiveData(
                    "version={$release->version}; active=" . ($release->is_active ? '1' : '0') . "; ip={$request->ip()}"
                ),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Non-blocking audit log
        }

        return response()->json([
            'ok' => true,
            'message' => "Rilis {$release->version} berhasil didaftarkan" . ($release->is_active ? ' dan diaktifkan.' : '.'),
            'release' => [
                'id' => $release->id,
                'version' => $release->version,
                'download_url' => $release->download_url,
                'enc_sha256' => $release->enc_sha256,
                'plain_sha256' => $release->plain_sha256,
                'is_active' => (bool) $release->is_active,
                'has_signed_manifest' => $release->hasSignedManifest(),
                'manifest_file_count' => $release->manifestFileCount(),
                'changelog' => $release->changelog,
                'released_at' => $release->released_at?->toIso8601String(),
            ],
        ], 201);
    }
}
