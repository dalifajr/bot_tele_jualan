<?php

namespace App\Http\Controllers\Auth;

use App\Models\BotSetting;
use App\Models\TelegramLoginToken;
use App\Models\User;
use App\Services\GeoIpService;
use App\Services\TelegramOidcService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Traits\LogsLogin;

class TelegramAuthController extends Controller
{
    use LogsLogin;
    /**
     * Show login page.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->homeRouteName());
        }

        $telegramOidc = app(TelegramOidcService::class);
        $telegramOidcEnabled = $telegramOidc->shouldUseOidc();
        $telegramShowLegacyFallback = $telegramOidc->shouldShowLegacyFallback();
        $googleOidcEnabled = app(\App\Services\GoogleOidcService::class)->isActive();

        return view('auth.login', compact('telegramOidcEnabled', 'telegramShowLegacyFallback', 'googleOidcEnabled'));
    }

    /**
     * Redirect guest user to official Sign in with Telegram (OAuth 2.0 / OIDC).
     */
    public function redirectToOidc(Request $request, TelegramOidcService $oidc)
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->homeRouteName());
        }

        if (Cache::has('blocked_ip:' . $request->ip())) {
            return redirect()->route('login')->with('error', __('Akses dari IP Anda telah diblokir sementara.'));
        }

        if (!$oidc->isConfigured()) {
            if ($oidc->driver() === 'auto' && trim((string) config('telegram.bot_username', '')) !== '') {
                return $this->requestLogin($request);
            }

            return redirect()->route('login')->with('error', __('Sign in with Telegram (OIDC) belum dikonfigurasi oleh admin.'));
        }

        $auth = $oidc->createAuthorizationRequest('login');
        $request->session()->put(TelegramOidcService::SESSION_KEY, $auth['session_payload']);

        return redirect()->away($auth['url']);
    }

    /**
     * Handle callback from official Sign in with Telegram (OAuth 2.0 / OIDC).
     * Supports both guest login/auto-register (intent=login) and authenticated profile linking (intent=link).
     */
    public function handleOidcCallback(Request $request, TelegramOidcService $oidc)
    {
        $sessionData = $request->session()->pull(TelegramOidcService::SESSION_KEY);
        $intent = is_array($sessionData) ? (string) ($sessionData['intent'] ?? 'login') : 'login';
        $failureUrl = $intent === 'link' ? route('profile') : route('login');

        if ($request->filled('error')) {
            $errorCode = (string) $request->query('error');
            $errorDesc = (string) $request->query('error_description', '');

            Log::info('Telegram OIDC returned provider error', [
                'intent' => $intent,
                'error' => $errorCode,
                'description' => $errorDesc,
            ]);

            if ($errorCode === 'access_denied') {
                return redirect($failureUrl)->with(
                    'error',
                    $intent === 'link'
                        ? __('Penautan akun Telegram dibatalkan.')
                        : __('Login dengan Telegram dibatalkan.')
                );
            }

            return redirect($failureUrl)->with('error', __('Otorisasi Telegram gagal. Silakan coba lagi.'));
        }

        $code = trim((string) $request->query('code', ''));
        $state = (string) $request->query('state', '');

        $expectedState = is_array($sessionData) ? (string) ($sessionData['state'] ?? '') : '';
        $codeVerifier = is_array($sessionData) ? (string) ($sessionData['code_verifier'] ?? '') : '';
        $expectedNonce = is_array($sessionData) ? (string) ($sessionData['nonce'] ?? '') : '';
        $redirectUri = is_array($sessionData) ? (string) ($sessionData['redirect_uri'] ?? '') : '';
        $expiresAt = is_array($sessionData) ? (int) ($sessionData['expires_at'] ?? 0) : 0;

        if (
            !is_array($sessionData)
            || $code === ''
            || $state === ''
            || $expectedState === ''
            || $codeVerifier === ''
            || $expiresAt < time()
            || !hash_equals($expectedState, $state)
        ) {
            Log::warning('Telegram OIDC callback state or session validation failed', [
                'intent' => $intent,
                'has_session' => is_array($sessionData),
                'has_code' => $code !== '',
                'expired' => $expiresAt > 0 && $expiresAt < time(),
            ]);

            if ($intent === 'login') {
                $this->recordLoginLog($request, 'TG_OIDC:invalid_state', false, 'Telegram OIDC');
            }

            return redirect($failureUrl)->with('error', __('Sesi login Telegram tidak valid atau kedaluwarsa. Silakan ulangi.'));
        }

        try {
            $tokens = $oidc->exchangeCodeForTokens($code, $codeVerifier, $redirectUri ?: null);
            $claims = $oidc->verifyIdToken((string) $tokens['id_token'], $expectedNonce ?: null);
            $profile = $oidc->extractUserProfile($claims);
        } catch (\Throwable $e) {
            Log::warning('Telegram OIDC verification failed', [
                'intent' => $intent,
                'message' => $e->getMessage(),
            ]);

            if ($intent === 'login') {
                $this->recordLoginLog($request, 'TG_OIDC:verify_failed', false, 'Telegram OIDC');
            }

            return redirect($failureUrl)->with('error', __('Verifikasi akun Telegram gagal. Silakan coba lagi.'));
        }

        if ($intent === 'link') {
            return $this->completeOidcProfileLink($request, $sessionData, $profile);
        }

        return $this->completeOidcLogin($request, $profile, $oidc);
    }

    /**
     * Complete authenticated profile Telegram linking after verified OIDC callback.
     *
     * @param  array<string, mixed>  $sessionData
     * @param  array{telegram_id: int, username: ?string, full_name: string, picture: ?string}  $profile
     */
    protected function completeOidcProfileLink(Request $request, array $sessionData, array $profile)
    {
        $expectedUserId = (int) ($sessionData['user_id'] ?? 0);
        $currentUser = Auth::user();

        if (!$currentUser || $expectedUserId <= 0 || (int) $currentUser->id !== $expectedUserId) {
            return redirect()->route('login')->with('error', __('Sesi akun tidak cocok. Silakan login kembali sebelum menautkan Telegram.'));
        }

        $telegramId = $profile['telegram_id'];

        $alreadyUsed = User::withTrashed()
            ->where('telegram_id', $telegramId)
            ->where('id', '!=', $currentUser->id)
            ->exists();

        if ($alreadyUsed) {
            return redirect()->route('profile')->with('error', __('Akun Telegram ini sudah tertaut ke akun pengguna lain.'));
        }

        $currentUser->telegram_id = $telegramId;
        $currentUser->save();

        return redirect()->route('profile')->with('success', __('Akun Telegram berhasil ditautkan secara aman!'));
    }

    /**
     * Complete guest login or auto-registration after verified OIDC callback.
     *
     * @param  array{telegram_id: int, username: ?string, full_name: string, picture: ?string}  $profile
     */
    protected function completeOidcLogin(Request $request, array $profile, TelegramOidcService $oidc)
    {
        $ip = $request->ip();
        $telegramId = $profile['telegram_id'];

        if (Cache::has('blocked_ip:' . $ip)) {
            $this->recordLoginLog($request, 'TG_ID:' . $telegramId, false, 'Telegram OIDC');
            return redirect()->route('login')->with('error', __('Akses dari IP Anda telah diblokir sementara.'));
        }

        // Strict lookup ONLY by verified telegram_id (never auto-match username to prevent Account Takeover).
        // Include soft-deleted users so unique telegram_id constraint never triggers an unhandled 500.
        $user = User::withTrashed()->where('telegram_id', $telegramId)->first();

        if ($user && $user->trashed()) {
            $this->recordLoginLog($request, $user->username ?: ('TG_ID:' . $telegramId), false, 'Telegram OIDC', $user->id);
            return redirect()->route('login')->with('error', __('Akun Telegram ini telah dinonaktifkan atau dihapus. Silakan hubungi admin.'));
        }

        $isMaintenance = BotSetting::where('key', 'maintenance_mode')->value('value') === '1';
        if ($isMaintenance && (!$user || $user->role !== 'admin')) {
            $identifier = $user ? $user->username : ('TG_ID:' . $telegramId);
            $this->recordLoginLog($request, $identifier, false, 'Telegram OIDC', $user?->id);
            $maintenanceMessage = __(BotSetting::where('key', 'maintenance_message')->value('value')
                ?: 'Website sedang dalam pemeliharaan sistem (Maintenance). Hanya Admin yang dapat login.');

            return redirect()->route('login')->with('error', $maintenanceMessage);
        }

        if ($user) {
            if ($user->role !== 'admin' && Cache::has('blocked_user_ip:' . $user->id . ':' . $ip)) {
                $this->recordLoginLog($request, $user->username, false, 'Telegram OIDC', $user->id);
                return redirect()->route('login')->with('error', __('Akses ke akun ini dari alamat IP Anda telah diblokir.'));
            }

            if ($user->is_suspended) {
                $this->recordLoginLog($request, $user->username, false, 'Telegram OIDC', $user->id);
                return redirect()->route('login')->with('error', __('Akun Anda telah disuspen.'));
            }
        } else {
            if (!$oidc->allowAutoRegister()) {
                $this->recordLoginLog($request, 'TG_ID:' . $telegramId, false, 'Telegram OIDC');
                return redirect()->route('login')->with('error', __('Akun Telegram belum terdaftar. Silakan daftar terlebih dahulu lalu tautkan akun Telegram di halaman Profil.'));
            }

            $threshold = intval(BotSetting::where('key', 'spam_registration_threshold')->value('value') ?? 5);
            $existingCount = User::where('registration_ip', $ip)
                ->where('created_at', '>=', now()->subHours(24))
                ->count();

            $shouldSuspend = $threshold > 0 && $existingCount >= ($threshold - 1);
            if ($shouldSuspend) {
                User::where('registration_ip', $ip)->update([
                    'is_suspended' => true,
                    'suspension_reason' => 'Spam registrasi terdeteksi dari IP ini.',
                ]);
            }

            $username = $this->generateUniqueTelegramUsername($profile['username'], $telegramId);

            // Never write external Telegram picture URL into users.avatar because Blade views use Storage::url().
            $user = new User([
                'telegram_id' => $telegramId,
                'username' => $username,
                'full_name' => $profile['full_name'],
                'password' => Hash::make(Str::random(32)),
                'registration_ip' => $ip,
                'last_seen_at' => now(),
                'has_custom_password' => false,
                'dismiss_set_password_prompt' => false,
            ]);
            $user->role = 'customer';
            $user->wallet_balance = 0;
            $user->is_suspended = $shouldSuspend;
            $user->suspension_reason = $shouldSuspend ? 'Spam registrasi terdeteksi dari IP ini.' : null;
            $user->save();

            if ($shouldSuspend) {
                $this->recordLoginLog($request, $user->username, false, 'Telegram OIDC', $user->id);
                return redirect()->route('login')->with('error', __('Registrasi ditolak. Aktivitas mencurigakan (spam) terdeteksi. Semua akun dari IP Anda telah ditangguhkan.'));
            }
        }

        // Enforce TOTP Authenticator 2FA when enabled (protects Admin/Seller accounts even on OIDC login)
        if ($oidc->requireTotp2fa() && $user->totp_enabled && !empty($user->totp_secret)) {
            $request->session()->put([
                '2fa_user_id' => $user->id,
                '2fa_remember' => true,
                '2fa_totp_only' => true,
                '2fa_login_browser' => 'Telegram OIDC',
                '2fa_telegram_welcome' => true,
            ]);

            return redirect()->route('auth.two-factor');
        }

        $rememberDays = (int) config('telegram.remember_me_days', 30);
        Auth::login($user, true);

        $this->recordLoginLog($request, $user->username, true, 'Telegram OIDC', $user->id);

        if (Schema::hasColumn('users', 'last_login_country')) {
            $geo = GeoIpService::resolve($ip, $request->header('CF-IPCountry'));
            $user->last_login_country = $geo['country'] ?? 'Local / Unknown';
            $user->save();
        }

        config(['session.lifetime' => $rememberDays * 24 * 60]);
        $request->session()->regenerate();
        $request->session()->flash('show_telegram_welcome_modal', true);

        return redirect()->intended($user->homeUrl());
    }

    protected function generateUniqueTelegramUsername(?string $preferredUsername, int $telegramId): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9_.-]/', '', (string) ($preferredUsername ?? '')) ?? '';
        $baseUsername = $sanitized !== '' ? substr($sanitized, 0, 48) : ('tg_' . $telegramId);

        $candidate = $baseUsername;
        $counter = 1;
        while (User::withTrashed()->where('username', $candidate)->exists()) {
            $candidate = substr($baseUsername, 0, 42) . '_' . $counter;
            $counter++;
        }

        return $candidate;
    }

    /**
     * Generate a login token and redirect user to Telegram bot deep-link.
     */
    public function requestLogin(Request $request)
    {
        $botUsername = config('telegram.bot_username');

        if (empty($botUsername)) {
            return back()->with('error', __('Bot Telegram belum dikonfigurasi.'));
        }

        // Create pending login token (must be < 64 chars total with prefix for Telegram start param)
        $ttlMinutes = config('telegram.login_token_ttl_minutes', 5);

        // Generate shorter token (8 chars) so Telegram deep link doesn't reject it
        $token = Str::random(8);

        TelegramLoginToken::create([
            'token' => $token,
            'status' => 'pending',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'expires_at' => Carbon::now('UTC')->addMinutes($ttlMinutes),
        ]);

        // Redirect to Telegram deep-link using ?start= for automatic trigger
        $telegramUrl = "https://t.me/{$botUsername}?start=weblogin_{$token}";

        return redirect()->away($telegramUrl);
    }

    /**
     * Handle callback from the one-time login link sent by the bot.
     */
    public function callback(Request $request)
    {
        $linkToken = $request->query('token');

        if (empty($linkToken)) {
            return redirect()->route('login')->with('error', __('Token login tidak valid.'));
        }

        $nowUtc = Carbon::now('UTC');

        // Find verified, non-expired, unused token.
        // Carbon formats as 'Y-m-d H:i:s' (no microseconds), which compares
        // correctly against both MySQL DATETIME and SQLite text columns.
        $record = TelegramLoginToken::where('link_token', $linkToken)
            ->where('status', 'verified')
            ->where('link_expires_at', '>', $nowUtc->format('Y-m-d H:i:s'))
            ->whereNull('used_at')
            ->first();

        if (!$record) {
            // Log debug info for diagnosis
            $debugRecord = TelegramLoginToken::where('link_token', $linkToken)->first();
            if ($debugRecord) {
                Log::warning('Telegram login callback failed', [
                    'link_token' => substr($linkToken, 0, 10) . '...',
                    'status' => $debugRecord->status,
                    'link_expires_at' => $debugRecord->link_expires_at,
                    'used_at' => $debugRecord->used_at,
                    'now_utc' => $nowUtc->toDateTimeString(),
                    'is_expired' => $debugRecord->link_expires_at ? Carbon::parse($debugRecord->link_expires_at)->lt($nowUtc) : 'null',
                ]);
            } else {
                Log::warning('Telegram login callback: link_token not found in DB', [
                    'link_token_prefix' => substr($linkToken, 0, 10) . '...',
                ]);
            }

            $this->recordLoginLog($request, 'TG_Link:' . substr($linkToken, 0, 8), false, 'Telegram Browser');
            return redirect()->route('login')->with('error', __('Link login sudah kedaluwarsa atau sudah digunakan. Silakan coba lagi.'));
        }

        // Mark token as used
        $record->update([
            'status' => 'used',
            'used_at' => $nowUtc,
        ]);

        // Find or create user
        $user = User::where('telegram_id', $record->telegram_id)->first();

        if (!$user) {
            $this->recordLoginLog($request, 'TG_ID:' . $record->telegram_id, false, 'Telegram Browser');
            return redirect()->route('login')->with('error', __('Akun Telegram tidak ditemukan. Pastikan Anda sudah pernah berinteraksi dengan bot.'));
        }

        if ($user->is_suspended) {
            $this->recordLoginLog($request, $user->username, false, 'Telegram Browser');
            return redirect()->route('login')->with('error', __('Akun Anda telah disuspen.'));
        }

        $isMaintenance = \App\Models\BotSetting::where('key', 'maintenance_mode')->value('value') === '1';
        if ($isMaintenance && $user->role !== 'admin') {
            $this->recordLoginLog($request, $user->username, false, 'Telegram Browser');
            $maintenanceMessage = __(\App\Models\BotSetting::where('key', 'maintenance_message')->value('value')
                ?: 'Website sedang dalam pemeliharaan sistem (Maintenance). Hanya Admin yang dapat login.');
            return redirect()->route('login')->with('error', $maintenanceMessage);
        }

        // Login with remember_me (30 days)
        $rememberDays = (int) config('telegram.remember_me_days', 30);
        Auth::login($user, true);
        
        $this->recordLoginLog($request, $user->username, true, 'Telegram Browser');

        // Set custom cookie lifetime
        config(['session.lifetime' => $rememberDays * 24 * 60]);

        $request->session()->regenerate();
        $request->session()->flash('show_telegram_welcome_modal', true);

        return redirect()->intended($user->homeUrl());
    }

    /**
     * Logout.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', __('Anda berhasil logout.'));
    }

    /**
     * Authenticate session from Telegram WebApp initData.
     */
    public function webAppLogin(Request $request)
    {
        $initData = $request->input('init_data');
        if (empty($initData)) {
            return response()->json(['success' => false, 'message' => 'Init data kosong.'], 400);
        }

        $botToken = config('telegram.bot_token');
        if (empty($botToken)) {
            return response()->json(['success' => false, 'message' => 'Token bot belum dikonfigurasi di server.'], 500);
        }

        // Parse query string
        parse_str($initData, $params);
        if (!isset($params['hash'])) {
            return response()->json(['success' => false, 'message' => 'Hash tidak ditemukan.'], 400);
        }
        
        $hash = $params['hash'];
        unset($params['hash']);

        // Sort keys alphabetically
        ksort($params);
        $dataCheckArr = [];
        foreach ($params as $key => $value) {
            $dataCheckArr[] = "{$key}={$value}";
        }
        $dataCheckString = implode("\n", $dataCheckArr);

        // Verification signature key is HMAC-SHA256 of botToken with key "WebAppData"
        $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $signature = hash_hmac('sha256', $dataCheckString, $secretKey);

        if (!hash_equals($signature, $hash)) {
            return response()->json(['success' => false, 'message' => 'Verifikasi signature Telegram gagal.'], 403);
        }

        // Verify auth date (limit to 30 days to prevent replay attacks)
        if (isset($params['auth_date'])) {
            $authDate = (int) $params['auth_date'];
            if (time() - $authDate > 86400 * 30) {
                return response()->json(['success' => false, 'message' => 'Sesi Telegram WebApp kedaluwarsa.'], 403);
            }
        }

        // Parse user field
        if (!isset($params['user'])) {
            return response()->json(['success' => false, 'message' => 'Data user Telegram tidak lengkap.'], 400);
        }

        $telegramUser = json_decode($params['user'], true);
        if (!$telegramUser || !isset($telegramUser['id'])) {
            return response()->json(['success' => false, 'message' => 'Data user Telegram tidak valid.'], 400);
        }

        $telegramId = $telegramUser['id'];

        $isMaintenance = \App\Models\BotSetting::where('key', 'maintenance_mode')->value('value') === '1';

        // Find or create user
        $user = User::where('telegram_id', $telegramId)->first();
        if (!$user && !empty($telegramUser['username'])) {
            $user = User::where('username', $telegramUser['username'])->first();
        }

        if ($isMaintenance && ($user ? $user->role !== 'admin' : true)) {
            $identifier = $user ? $user->username : ('TG_ID:' . $telegramId);
            $this->recordLoginLog($request, $identifier, false, 'Telegram WebApp');
            $maintenanceMessage = __(\App\Models\BotSetting::where('key', 'maintenance_message')->value('value')
                ?: 'Website sedang dalam pemeliharaan sistem (Maintenance Mode).');
            return response()->json([
                'success' => false,
                'maintenance' => true,
                'message' => $maintenanceMessage,
            ], 503);
        }

        if (!$user) {
            $rawUsername = $telegramUser['username'] ?? null;

            if ($user) {
                // Safely link telegram_id to existing account preserving their role (seller/admin/customer)
                $user->telegram_id = $telegramId;
                $user->save();
            } else {
                $baseUsername = $rawUsername ?: ('tg_' . $telegramId);
                $fullName = trim(($telegramUser['first_name'] ?? '') . ' ' . ($telegramUser['last_name'] ?? ''));
                if (empty($fullName)) {
                    $fullName = $baseUsername;
                }

                // Ensure username uniqueness
                $username = $baseUsername;
                $counter = 1;
                while (User::where('username', $username)->exists()) {
                    $username = $baseUsername . $counter;
                    $counter++;
                }

                $user = new User([
                    'telegram_id' => $telegramId,
                    'username' => $username,
                    'full_name' => $fullName,
                    'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(16)),
                    'last_seen_at' => now(),
                ]);
                $user->role = 'customer';
                $user->wallet_balance = 0;
                $user->save();
            }
        }

        if ($user->is_suspended) {
            $this->recordLoginLog($request, $user->username, false, 'Telegram WebApp');
            return response()->json(['success' => false, 'message' => 'Akun Anda ditangguhkan oleh Admin.'], 403);
        }

        // Idempotent shortcut: if this session is already authenticated as the same user, skip duplicate login log & session churn
        if (Auth::check() && (int) Auth::id() === (int) $user->id) {
            return response()->json([
                'success' => true,
                'already_authenticated' => true,
                'redirect_url' => $request->session()->pull('url.intended', $user->homeUrl()),
            ]);
        }

        // Login session
        Auth::login($user, true);
        
        $this->recordLoginLog($request, $user->username, true, 'Telegram WebApp');
        
        $intendedUrl = $request->session()->pull('url.intended', $user->homeUrl());

        $rememberDays = (int) config('telegram.remember_me_days', 30);
        config(['session.lifetime' => $rememberDays * 24 * 60]);
        $request->session()->regenerate();
        $request->session()->flash('show_telegram_welcome_modal', true);

        return response()->json([
            'success' => true,
            'redirect_url' => $intendedUrl,
        ]);
    }
}
