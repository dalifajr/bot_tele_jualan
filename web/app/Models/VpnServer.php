<?php

namespace App\Models;

use App\Traits\HasSystemTimezone;
use Illuminate\Database\Eloquent\Model;

class VpnServer extends Model
{
    use HasSystemTimezone;

    public const DRIVER_VPNXRAY_API = 'vpnxray_api';
    public const DRIVER_LEGACY_SSH = 'legacy_ssh';

    public const FAILOVER_MANUAL = 'manual';
    public const FAILOVER_AUTO_CHECKOUT = 'auto_checkout';
    public const FAILOVER_AUTO_FULL = 'auto_full';

    public const GATEWAY_ROLE_STANDALONE = 'standalone';
    public const GATEWAY_ROLE_PRIMARY = 'gateway_primary';
    public const GATEWAY_ROLE_STANDBY = 'gateway_standby';
    public const GATEWAY_ROLE_EXIT = 'exit_node';

    protected $table = 'vpn_servers';

    protected $fillable = [
        'name',
        'code',
        'region',
        'public_ip',
        'driver',
        'base_url',
        'api_token',
        'hmac_secret',
        'timeout_seconds',
        'verify_ssl',
        'ssh_host',
        'ssh_port',
        'ssh_username',
        'ssh_private_key',
        'is_active',
        'is_default',
        'gateway_role',
        'relay_outbound_tag',
        'relay_protocol',
        'relay_host',
        'relay_port',
        'relay_uuid',
        'relay_network',
        'relay_path',
        'relay_sni',
        'relay_allow_insecure',
        'fallback_server_id',
        'failover_mode',
        'failover_threshold',
        'consecutive_failures',
        'is_failed_over',
        'failed_over_at',
        'failed_over_to_server_id',
        'last_down_notified_at',
        'cf_api_token',
        'cf_zone_id',
        'cf_dns_records',
        'last_ping_at',
        'last_ping_ms',
        'last_status',
        'last_error',
    ];

    protected $hidden = [
        'api_token',
        'hmac_secret',
        'ssh_private_key',
        'cf_api_token',
        'relay_uuid',
    ];

    protected $casts = [
        'api_token' => 'encrypted',
        'hmac_secret' => 'encrypted',
        'ssh_private_key' => 'encrypted',
        'cf_api_token' => 'encrypted',
        'relay_uuid' => 'encrypted',
        'relay_port' => 'integer',
        'relay_allow_insecure' => 'boolean',
        'cf_dns_records' => 'array',
        'timeout_seconds' => 'integer',
        'verify_ssl' => 'boolean',
        'ssh_port' => 'integer',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'failover_threshold' => 'integer',
        'consecutive_failures' => 'integer',
        'is_failed_over' => 'boolean',
        'failed_over_at' => 'datetime',
        'last_down_notified_at' => 'datetime',
        'last_ping_at' => 'datetime',
        'last_ping_ms' => 'float',
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'vpn_server_id');
    }

    public function vpnAccounts()
    {
        return $this->hasMany(VpnAccount::class, 'vpn_server_id');
    }

    public function fallbackServer()
    {
        return $this->belongsTo(self::class, 'fallback_server_id');
    }

    public function failedOverToServer()
    {
        return $this->belongsTo(self::class, 'failed_over_to_server_id');
    }

    public function hasCloudflareConfig(): bool
    {
        $records = is_array($this->cf_dns_records) ? array_filter($this->cf_dns_records) : [];
        return !empty($this->cf_api_token) && !empty($this->cf_zone_id) && !empty($records);
    }

    public function resolvePublicIp(): ?string
    {
        if (!empty($this->public_ip) && filter_var($this->public_ip, FILTER_VALIDATE_IP)) {
            return (string) $this->public_ip;
        }
        if (!empty($this->ssh_host) && filter_var($this->ssh_host, FILTER_VALIDATE_IP)) {
            return (string) $this->ssh_host;
        }
        return null;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function isApiDriver(): bool
    {
        return $this->driver === self::DRIVER_VPNXRAY_API;
    }

    public function isGatewayPrimary(): bool
    {
        return (string) ($this->gateway_role ?? self::GATEWAY_ROLE_STANDALONE) === self::GATEWAY_ROLE_PRIMARY;
    }

    public function isGatewayStandby(): bool
    {
        return (string) ($this->gateway_role ?? self::GATEWAY_ROLE_STANDALONE) === self::GATEWAY_ROLE_STANDBY;
    }

    public function isExitNode(): bool
    {
        return in_array((string) ($this->gateway_role ?? self::GATEWAY_ROLE_STANDALONE), [
            self::GATEWAY_ROLE_EXIT,
            self::GATEWAY_ROLE_STANDBY,
        ], true);
    }

    public function resolvedRelayTag(): string
    {
        $raw = strtolower(trim((string) ($this->relay_outbound_tag ?? '')));
        if ($raw !== '' && preg_match('/^relay_[a-z0-9_-]{1,32}$/', $raw)) {
            return $raw;
        }
        $slug = preg_replace('/[^a-z0-9_-]+/', '_', strtolower((string) ($this->code ?: ('srv_' . $this->id)))) ?: ('srv_' . $this->id);
        $slug = trim($slug, '_-');
        return 'relay_' . substr($slug !== '' ? $slug : ('s' . $this->id), 0, 28);
    }

    public function resolvedRelayHost(): string
    {
        $host = strtolower(trim((string) ($this->relay_host ?? '')));
        if ($host !== '') {
            return $host;
        }
        $fromUrl = strtolower((string) parse_url((string) $this->base_url, PHP_URL_HOST));
        return $fromUrl !== '' ? $fromUrl : strtolower(trim((string) ($this->public_ip ?? '')));
    }

    public function hasRelayConfig(): bool
    {
        if (!$this->isExitNode()) {
            return false;
        }

        return $this->resolvedRelayHost() !== '' && trim((string) ($this->relay_uuid ?? '')) !== '';
    }

    public function toRelayOutboundPayload(): ?array
    {
        if (!$this->hasRelayConfig()) {
            return null;
        }

        $proto = strtolower(trim((string) ($this->relay_protocol ?: 'vless')));
        if (!in_array($proto, ['vless', 'vmess', 'trojan'], true)) {
            $proto = 'vless';
        }
        $network = strtolower(trim((string) ($this->relay_network ?: 'ws')));
        if (!in_array($network, ['ws', 'grpc'], true)) {
            $network = 'ws';
        }
        $host = $this->resolvedRelayHost();
        $sni = strtolower(trim((string) ($this->relay_sni ?: $host)));
        $path = trim((string) ($this->relay_path ?? ''));
        if ($path === '') {
            $path = match ($proto) {
                'vmess' => $network === 'grpc' ? 'vmess-grpc' : '/vmess',
                'trojan' => $network === 'grpc' ? 'trojan-grpc' : '/trojan-ws',
                default => $network === 'grpc' ? 'vless-grpc' : '/vless',
            };
        }

        return [
            'tag' => $this->resolvedRelayTag(),
            'protocol' => $proto,
            'host' => $host,
            'port' => max(1, min(65535, (int) ($this->relay_port ?: 443))),
            'uuid' => trim((string) $this->relay_uuid),
            'network' => $network,
            'path' => $path,
            'sni' => $sni,
            'allow_insecure' => (bool) $this->relay_allow_insecure,
        ];
    }

    public function isConfigured(): bool
    {
        if ($this->isApiDriver()) {
            return !empty($this->base_url) && !empty($this->api_token) && !empty($this->hmac_secret);
        }

        return !empty($this->ssh_host) && !empty($this->ssh_private_key);
    }

    public function getDisplayEndpointAttribute(): string
    {
        if ($this->isApiDriver()) {
            return (string) ($this->base_url ?: '-');
        }

        return trim((string) $this->ssh_host) . ':' . ($this->ssh_port ?: 22);
    }
}
