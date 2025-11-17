<?php

declare(strict_types=1);

namespace BlackCat\Community\Integration;

use BlackCat\Auth\AuthManager;
use BlackCat\Auth\Config\AuthConfig;
use BlackCat\Auth\Identity\ArrayUserProvider;
use Throwable;

final class AuthBridge
{
    /**
     * @param list<string> $scopes
     */
    private function __construct(
        private readonly ?AuthManager $auth,
        private readonly ?string $clientId,
        private readonly ?string $clientSecret,
        private readonly array $scopes
    ) {
    }

    /**
     * @param array<string,mixed>|null $config
     */
    public static function boot(?array $config): self
    {
        if ($config === null || !class_exists(AuthManager::class)) {
            return new self(null, null, null, []);
        }

        $file = $config['config_file'] ?? null;
        $clientId = is_string($config['client_id'] ?? null) ? $config['client_id'] : null;
        $clientSecret = is_string($config['client_secret'] ?? null) ? $config['client_secret'] : null;
        $scopes = array_values(array_filter(is_array($config['scopes'] ?? null) ? $config['scopes'] : []));

        $manager = null;
        $secret = $clientSecret;
        if (is_string($file) && is_file($file)) {
            $raw = require $file;
            if (is_array($raw)) {
                $profileEnv = self::loadProfileEnv($raw);
                $resolved = self::resolve($raw, $profileEnv);
                $authConfig = $resolved['auth'] ?? [];
                $seedUsers = $resolved['seed_users'] ?? [];
                $manager = self::bootManager($authConfig, $seedUsers);
                if ($secret === null && $clientId && isset($authConfig['clients'][$clientId]['secret'])) {
                    $candidate = $authConfig['clients'][$clientId]['secret'];
                    $secret = is_string($candidate) ? $candidate : null;
                }
            }
        }

        return new self($manager, $clientId, $secret, $scopes);
    }

    /**
     * @param list<string> $scopes
     * @return array<string,mixed>|null
     */
    public function issueClientToken(?string $clientId = null, ?string $clientSecret = null, array $scopes = []): ?array
    {
        if ($this->auth === null) {
            return null;
        }

        $clientId = $clientId ?? $this->clientId;
        $secret = $clientSecret ?? $this->clientSecret;
        $scopes = $scopes ?: $this->scopes;
        if ($clientId === null || $secret === null) {
            return null;
        }

        try {
            $pair = $this->auth->clientCredentials($clientId, $secret, $scopes);
            return [
                'access_token' => $pair->accessToken,
                'expires_at' => $pair->expiresAt,
                'client_id' => $clientId,
                'scopes' => $scopes,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string,mixed>
     */
    public function describe(): array
    {
        return [
            'client_id' => $this->clientId,
            'scopes' => $this->scopes,
            'available' => $this->auth !== null,
        ];
    }

    /**
     * @param array<string,mixed> $auth
     * @param array<int,array<string,mixed>> $users
     */
    private static function bootManager(array $auth, array $users): ?AuthManager
    {
        try {
            $magic = $auth['magic_link'] ?? [];
            $session = $auth['session'] ?? [];
            $events = $auth['events'] ?? [];

            $config = new AuthConfig(
                issuer: (string)($auth['issuer'] ?? 'blackcat-auth'),
                audience: (string)($auth['audience'] ?? 'blackcat-clients'),
                signingKey: (string)($auth['signing_key'] ?? base64_encode(random_bytes(32))),
                accessTtl: (int)($auth['access_ttl'] ?? 900),
                refreshTtl: (int)($auth['refresh_ttl'] ?? 604800),
                roles: is_array($auth['roles'] ?? null) ? $auth['roles'] : [],
                clients: is_array($auth['clients'] ?? null) ? $auth['clients'] : [],
                pkceWindow: (int)($auth['pkce_window'] ?? 300),
                publicBaseUrl: (string)($auth['public_base_url'] ?? ($auth['issuer'] ?? 'blackcat-auth')),
                sessionTtl: isset($session['ttl']) ? (int)$session['ttl'] : null,
                sessionStore: is_array($session['store'] ?? null) ? $session['store'] : [],
                magicLinkTtl: isset($magic['ttl']) ? (int)$magic['ttl'] : null,
                magicLinkUrl: (string)($magic['url'] ?? (($auth['public_base_url'] ?? 'blackcat-auth') . '/magic-login')),
                webauthnRpId: isset($auth['webauthn']['rp_id']) ? (string)$auth['webauthn']['rp_id'] : null,
                webauthnRpName: isset($auth['webauthn']['rp_name']) ? (string)$auth['webauthn']['rp_name'] : null,
                eventsBufferSize: (int)($events['buffer_size'] ?? 200),
                eventWebhooks: array_values(array_filter(is_array($events['webhooks'] ?? null) ? $events['webhooks'] : [])),
            );

            $seed = array_map(static function ($user): array {
                $user['id'] = (string)($user['id'] ?? $user['email'] ?? uniqid('community-', true));
                $user['email'] = (string)($user['email'] ?? ($user['id'] . '@community.local'));
                $user['password'] = (string)($user['password'] ?? 'secret');
                $user['roles'] = array_values(array_filter(is_array($user['roles'] ?? null) ? $user['roles'] : ['admin']));
                return $user;
            }, $users ?: [[
                'id' => 'community-admin',
                'email' => 'community-admin@example.com',
                'password' => 'secret',
                'roles' => ['admin'],
            ]]);

            $provider = new ArrayUserProvider($seed);
            return AuthManager::boot($config, $provider);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function resolve(mixed $value, array $profileEnv): mixed
    {
        if (is_string($value)) {
            if (preg_match('/^\$\{env:([^}]+)}/', $value, $m)) {
                return $profileEnv[$m[1]] ?? getenv($m[1]) ?: '';
            }
            if (preg_match('/^\$\{file:([^}]+)}/', $value, $m)) {
                return is_file($m[1]) ? trim((string) file_get_contents($m[1])) : '';
            }
            return $value;
        }

        if (is_array($value)) {
            $resolved = [];
            foreach ($value as $key => $inner) {
                $resolved[$key] = self::resolve($inner, $profileEnv);
            }
            return $resolved;
        }

        return $value;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,string>
     */
    private static function loadProfileEnv(array $payload): array
    {
        $profile = $payload['config_profile'] ?? null;
        if (!is_array($profile)) {
            return [];
        }

        $file = $profile['file'] ?? null;
        if (!is_string($file) || !is_file($file)) {
            return [];
        }

        $targetEnv = $profile['environment'] ?? null;
        $targetName = $profile['name'] ?? null;

        $autoload = dirname(__DIR__, 3) . '/blackcat-config/src/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }

        if (class_exists('\\BlackCat\\Config\\Config\\ProfileConfig')) {
            $profiles = \BlackCat\Config\Config\ProfileConfig::fromFile($file)->profiles();
            foreach ($profiles as $configProfile) {
                $match = ($targetName && $configProfile->name() === $targetName)
                    || ($targetEnv && $configProfile->environment() === $targetEnv);
                if ($match) {
                    return $configProfile->env();
                }
            }
        }

        $raw = require $file;
        if (!is_array($raw)) {
            return [];
        }

        foreach ($raw as $candidate) {
            if (!is_array($candidate)) {
                continue;
            }
            $match = ($targetName && ($candidate['name'] ?? null) === $targetName)
                || ($targetEnv && ($candidate['environment'] ?? null) === $targetEnv);
            if ($match) {
                $env = $candidate['env'] ?? [];
                return is_array($env) ? $env : [];
            }
        }

        return [];
    }
}
