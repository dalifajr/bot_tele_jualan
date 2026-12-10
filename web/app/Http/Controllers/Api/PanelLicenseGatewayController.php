<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PanelLicense\PanelLicenseCryptoService;
use App\Services\PanelLicense\PanelLicenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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
        ]);

        $res = $this->licenseService->activate(
            (string) $validated['license_key'],
            (string) $request->ip(),
            (string) $validated['machine_id_hash'],
            $validated['panel_version'] ?? null,
            $request->userAgent()
        );

        return response()->json($res, (int) ($res['http_status'] ?? 200));
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'machine_id_hash' => ['required', 'string', 'min:16', 'max:64'],
            'panel_version' => ['nullable', 'string', 'max:40'],
        ]);

        $res = $this->licenseService->heartbeat(
            (string) $validated['license_key'],
            (string) $request->ip(),
            (string) $validated['machine_id_hash'],
            $validated['panel_version'] ?? null,
            $request->userAgent()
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
}
