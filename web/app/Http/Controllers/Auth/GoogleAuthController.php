<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BotSetting;
use App\Models\User;
use App\Services\GeoIpService;
use App\Services\GoogleOidcService;
use App\Traits\LogsLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    use LogsLogin;

    /**
     * Redirect guest user to Google OAuth 2.0 / OIDC authorization page.
     */
    public function redirectToOidc(Request $request, GoogleOidcService $oidc)
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->homeRouteName());
        }

        if (Cache::has('blocked_ip:' . $request->ip())) {
            return redirect()->route('login')->with('error', __('Akses dari IP Anda telah diblokir sementara.'));
        }

        if (!$oidc->isActive()) {
            return redirect()->route('login')->with('error', __('Login dengan Google sedang tidak aktif atau belum dikonfigurasi oleh admin.'));
        }

        $auth = $oidc->createAuthorizationRequest('login');
        $request->session()->put(GoogleOidcService::SESSION_KEY, $auth['session_payload']);

        return redirect()->away($auth['url']);
    }

    /**
     * Handle callback from Google OAuth 2.0 / OIDC.
     * Supports both guest login/auto-register (intent=login) and authenticated profile linking (intent=link).
     */
    public function handleOidcCallback(Request $request, GoogleOidcService $oidc)
    {
        $sessionData = $request->session()->pull(GoogleOidcService::SESSION_KEY);
        $intent = is_array($sessionData) ? (string) ($sessionData['intent'] ?? 'login') : 'login';
        $failureUrl = $intent === 'link' ? route('profile') : route('login');

        if ($request->filled('error')) {
            $errorCode = (string) $request->query('error');
            $errorDesc = (string) $request->query('error_description', '');

            Log::info('Google OIDC returned provider error', [
                'intent' => $intent,
                'error' => $errorCode,
                'description' => $errorDesc,
            ]);

            if ($errorCode === 'access_denied') {
                return redirect($failureUrl)->with(
                    'error',
                    $intent === 'link'
                        ? __('Penautan akun Google dibatalkan.')
                        : __('Login dengan Google dibatalkan.')
                );
            }

            return redirect($failureUrl)->with('error', __('Otorisasi Google gagal. Silakan coba lagi.'));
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
            Log::warning('Google OIDC callback state or session validation failed', [
                'intent' => $intent,
                'has_session' => is_array($sessionData),
                'has_code' => $code !== '',
                'expired' => $expiresAt > 0 && $expiresAt < time(),
            ]);

            if ($intent === 'login') {
                $this->recordLoginLog($request, 'GOOGLE_OIDC:invalid_state', false, 'Google OIDC');
            }

            return redirect($failureUrl)->with('error', __('Sesi login Google tidak valid atau kedaluwarsa. Silakan ulangi.'));
        }

        try {
            $tokens = $oidc->exchangeCodeForTokens($code, $codeVerifier, $redirectUri ?: null);
            $claims = $oidc->verifyIdToken((string) $tokens['id_token'], $expectedNonce ?: null);
            $profile = $oidc->extractUserProfile($claims);
        } catch (\Throwable $e) {
            Log::warning('Google OIDC verification failed', [
                'intent' => $intent,
                'message' => $e->getMessage(),
            ]);

            if ($intent === 'login') {
                $this->recordLoginLog($request, 'GOOGLE_OIDC:verify_failed', false, 'Google OIDC');
            }

            return redirect($failureUrl)->with('error', __('Verifikasi akun Google gagal: :reason', ['reason' => $e->getMessage()]));
        }

        if ($intent === 'link') {
            return $this->completeOidcProfileLink($sessionData, $profile);
        }

        return $this->completeOidcLogin($request, $profile, $oidc);
    }

    /**
     * Complete authenticated profile Google linking after verified OIDC callback.
     *
     * @param  array<string, mixed>  $sessionData
     * @param  array{google_id: string, email: string, email_verified: bool, full_name: string, picture: ?string}  $profile
     */
    protected function completeOidcProfileLink(array $sessionData, array $profile)
    {
        $expectedUserId = (int) ($sessionData['user_id'] ?? 0);
        $currentUser = Auth::user();

        if (!$currentUser || $expectedUserId <= 0 || (int) $currentUser->id !== $expectedUserId) {
            return redirect()->route('login')->with('error', __('Sesi akun tidak cocok. Silakan login kembali sebelum menautkan Google.'));
        }

        $googleId = $profile['google_id'];
        $googleEmail = $profile['email'];

        $alreadyUsed = User::withTrashed()
            ->where('google_id', $googleId)
            ->where('id', '!=', $currentUser->id)
            ->exists();

        if ($alreadyUsed) {
            return redirect()->route('profile')->with('error', __('Akun Google ini sudah tertaut ke akun pengguna lain.'));
        }

        $currentUser->google_id = $googleId;
        $currentUser->google_email = $googleEmail;

        // If this legacy/Telegram-only account has no email yet and this Google email is unused, populate it safely.
        if (empty($currentUser->email)) {
            $emailTaken = User::withTrashed()
                ->whereRaw('LOWER(email) = ?', [strtolower($googleEmail)])
                ->where('id', '!=', $currentUser->id)
                ->exists();

            if (!$emailTaken) {
                $currentUser->email = $googleEmail;
                $currentUser->email_verified_at = now();
            }
        } elseif (strtolower((string) $currentUser->email) === strtolower($googleEmail) && empty($currentUser->email_verified_at)) {
            $currentUser->email_verified_at = now();
        }

        $currentUser->save();

        return redirect()->route('profile')->with('success', __('Akun Google (:email) berhasil ditautkan secara aman!', ['email' => $googleEmail]));
    }

    /**
     * Complete guest login or auto-registration after verified Google OIDC callback.
     *
     * @param  array{google_id: string, email: string, email_verified: bool, full_name: string, picture: ?string}  $profile
     */
    protected function completeOidcLogin(Request $request, array $profile, GoogleOidcService $oidc)
    {
        $ip = $request->ip();
        $googleId = $profile['google_id'];
        $googleEmail = $profile['email'];

        if (Cache::has('blocked_ip:' . $ip)) {
            $this->recordLoginLog($request, $googleEmail, false, 'Google OIDC');

            return redirect()->route('login')->with('error', __('Akses dari IP Anda telah diblokir sementara.'));
        }

        // 1. Primary strict lookup by immutable Google sub (google_id), including soft-deleted rows.
        $user = User::withTrashed()->where('google_id', $googleId)->first();
        $pendingAutoLink = false;

        if ($user && $user->trashed()) {
            $this->recordLoginLog($request, $user->username ?: $googleEmail, false, 'Google OIDC', $user->id);

            return redirect()->route('login')->with('error', __('Akun Google ini telah dinonaktifkan atau dihapus. Silakan hubungi admin.'));
        }

        // 2. If not linked yet, check whether an existing account already owns this email.
        if (!$user) {
            $emailMatch = User::withTrashed()
                ->whereRaw('LOWER(email) = ?', [strtolower($googleEmail)])
                ->first();

            if ($emailMatch) {
                if ($emailMatch->trashed()) {
                    $this->recordLoginLog($request, $emailMatch->username ?: $googleEmail, false, 'Google OIDC', $emailMatch->id);

                    return redirect()->route('login')->with('error', __('Akun dengan email ini telah dinonaktifkan atau dihapus. Silakan hubungi admin.'));
                }

                // Security: Admin & Seller accounts NEVER auto-link by email (prevents Pre-Account Takeover).
                // Default policy (require_manual_link) also protects customer accounts unless admin explicitly enables auto_link_customer.
                $canAutoLink = $oidc->existingEmailPolicy() === GoogleOidcService::POLICY_AUTO_LINK_CUSTOMER
                    && $emailMatch->role === 'customer'
                    && $profile['email_verified'] === true
                    && empty($emailMatch->google_id);

                if (!$canAutoLink) {
                    $this->recordLoginLog($request, $emailMatch->username ?: $googleEmail, false, 'Google OIDC', $emailMatch->id);

                    return redirect()->route('login')->with(
                        'error',
                        __('Email :email sudah terdaftar pada akun yang ada. Silakan masuk dengan Username/Password atau Telegram terlebih dahulu, lalu tautkan akun Google di menu Profil → Akun Tertaut.', [
                            'email' => $googleEmail,
                        ])
                    );
                }

                $user = $emailMatch;
                $pendingAutoLink = true;
            }
        }

        // 3. Enforce Maintenance Mode (only Admin may log in).
        $isMaintenance = BotSetting::where('key', 'maintenance_mode')->value('value') === '1';
        if ($isMaintenance && (!$user || $user->role !== 'admin')) {
            $identifier = $user ? $user->username : $googleEmail;
            $this->recordLoginLog($request, $identifier, false, 'Google OIDC', $user?->id);
            $maintenanceMessage = __(BotSetting::where('key', 'maintenance_message')->value('value')
                ?: 'Website sedang dalam pemeliharaan sistem (Maintenance). Hanya Admin yang dapat login.');

            return redirect()->route('login')->with('error', $maintenanceMessage);
        }

        $isNewAccount = false;

        if ($user) {
            if ($user->role !== 'admin' && Cache::has('blocked_user_ip:' . $user->id . ':' . $ip)) {
                $this->recordLoginLog($request, $user->username, false, 'Google OIDC', $user->id);

                return redirect()->route('login')->with('error', __('Akses ke akun ini dari alamat IP Anda telah diblokir.'));
            }

            if ($user->is_suspended) {
                $this->recordLoginLog($request, $user->username, false, 'Google OIDC', $user->id);

                return redirect()->route('login')->with('error', __('Akun Anda telah disuspen.'));
            }

            // Persist Google link or refreshed google_email only after passing all access/suspension guards.
            $needsSave = false;
            if ($pendingAutoLink && empty($user->google_id)) {
                $user->google_id = $googleId;
                $user->google_email = $googleEmail;
                if (empty($user->email_verified_at)) {
                    $user->email_verified_at = now();
                }
                $needsSave = true;
            } elseif ((string) $user->google_email !== $googleEmail) {
                $user->google_email = $googleEmail;
                $needsSave = true;
            }

            if ($needsSave) {
                $user->save();
            }
        } else {
            // 4. New account auto-registration flow.
            if (!$oidc->allowAutoRegister()) {
                $this->recordLoginLog($request, $googleEmail, false, 'Google OIDC');

                return redirect()->route('login')->with('error', __('Akun Google belum terdaftar. Silakan daftar terlebih dahulu lalu tautkan akun Google di halaman Profil.'));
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

            $username = $this->generateUniqueGoogleUsername($googleEmail, $googleId);

            // Never write external Google picture URL into users.avatar because Blade views use Storage::url().
            $user = new User([
                'username' => $username,
                'full_name' => $profile['full_name'],
                'email' => $googleEmail,
                'password' => Hash::make(Str::random(32)),
                'registration_ip' => $ip,
                'last_seen_at' => now(),
                'has_custom_password' => false,
                'dismiss_set_password_prompt' => false,
            ]);
            $user->google_id = $googleId;
            $user->google_email = $googleEmail;
            $user->email_verified_at = now();
            $user->role = 'customer';
            $user->wallet_balance = 0;
            $user->customer_wallet_balance = 0;
            $user->is_suspended = $shouldSuspend;
            $user->suspension_reason = $shouldSuspend ? 'Spam registrasi terdeteksi dari IP ini.' : null;
            $user->save();
            $isNewAccount = true;

            if ($shouldSuspend) {
                $this->recordLoginLog($request, $user->username, false, 'Google OIDC', $user->id);

                return redirect()->route('login')->with('error', __('Registrasi ditolak. Aktivitas mencurigakan (spam) terdeteksi. Semua akun dari IP Anda telah ditangguhkan.'));
            }
        }

        // 5. Enforce TOTP Authenticator 2FA when enabled (protects Admin/Seller & security-hardened accounts).
        if ($oidc->requireTotp2fa() && $user->totp_enabled && !empty($user->totp_secret)) {
            $request->session()->put([
                '2fa_user_id' => $user->id,
                '2fa_remember' => true,
                '2fa_totp_only' => true,
                '2fa_login_browser' => 'Google OIDC',
                '2fa_social_welcome_provider' => 'google',
            ]);

            return redirect()->route('auth.two-factor');
        }

        $rememberDays = (int) config('telegram.remember_me_days', 30);
        Auth::login($user, true);

        $this->recordLoginLog($request, $user->username, true, 'Google OIDC', $user->id);

        if (Schema::hasColumn('users', 'last_login_country')) {
            $geo = GeoIpService::resolve($ip, $request->header('CF-IPCountry'));
            $user->last_login_country = $geo['country'] ?? 'Local / Unknown';
            $user->save();
        }

        config(['session.lifetime' => $rememberDays * 24 * 60]);
        $request->session()->regenerate();
        $request->session()->flash('show_social_welcome_modal', 'google');

        $redirect = redirect()->intended($user->homeUrl());
        if ($pendingAutoLink) {
            $redirect->with('success', __('Akun Google (:email) berhasil ditautkan otomatis ke akun Anda.', ['email' => $googleEmail]));
        } elseif ($isNewAccount) {
            $redirect->with('success', __('Selamat datang! Akun baru Anda berhasil dibuat menggunakan Google.'));
        }

        return $redirect;
    }

    protected function generateUniqueGoogleUsername(string $email, string $googleId): string
    {
        $localPart = strstr($email, '@', true) ?: '';
        $sanitized = preg_replace('/[^A-Za-z0-9_.-]/', '', $localPart) ?? '';
        $sanitized = trim($sanitized, '._-');
        $baseUsername = strlen($sanitized) >= 3
            ? substr($sanitized, 0, 48)
            : ('g_' . substr(preg_replace('/[^A-Za-z0-9]/', '', $googleId) ?: bin2hex(random_bytes(4)), 0, 14));

        $candidate = $baseUsername;
        $counter = 1;
        while (User::withTrashed()->where('username', $candidate)->exists()) {
            $candidate = substr($baseUsername, 0, 42) . '_' . $counter;
            $counter++;
        }

        return $candidate;
    }
}
