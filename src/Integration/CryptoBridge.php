<?php

declare(strict_types=1);

namespace BlackCat\Community\Integration;

use BlackCat\Crypto\Config\CryptoConfig;
use BlackCat\Crypto\CryptoManager;
use Throwable;

final class CryptoBridge
{
    private function __construct(
        private readonly ?CryptoManager $crypto,
        private readonly string $context
    ) {
    }

    /**
     * @param array<string,mixed>|null $config
     */
    public static function boot(?array $config): self
    {
        $context = (string)($config['context'] ?? 'community.program');
        if (!class_exists(CryptoManager::class)) {
            return new self(null, $context);
        }

        try {
            $manager = CryptoManager::boot(CryptoConfig::fromEnv());
            return new self($manager, $context);
        } catch (Throwable) {
            return new self(null, $context);
        }
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,string>|null
     */
    public function seal(array $payload): ?array
    {
        if ($this->crypto === null) {
            return null;
        }

        try {
            $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
            $envelope = $this->crypto->encryptContext($this->context, $json ?: '{}');
            return [
                'context' => $envelope->context,
                'encoded' => $envelope->encode(),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    public function describe(): array
    {
        return [
            'context' => $this->context,
            'available' => $this->crypto !== null,
        ];
    }
}
