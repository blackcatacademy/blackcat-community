<?php

declare(strict_types=1);

namespace BlackCat\Community\Integration;

use BlackCat\Messaging\Config\MessagingConfig;
use BlackCat\Messaging\MessagingManager;
use Throwable;

final class MessagingBridge
{
    private function __construct(
        private readonly ?MessagingManager $messaging,
        private readonly string $topic
    ) {
    }

    /**
     * @param array<string,mixed>|null $config
     */
    public static function boot(?array $config): self
    {
        $topic = (string)($config['topic'] ?? 'community.program.events');
        if (!class_exists(MessagingManager::class)) {
            return new self(null, $topic);
        }

        $manager = null;
        try {
            $file = $config['config_file'] ?? null;
            if (is_string($file) && is_file($file)) {
                $manager = MessagingManager::boot(MessagingConfig::fromFile($file));
            } else {
                $manager = MessagingManager::boot(MessagingConfig::fromEnv());
            }
        } catch (Throwable) {
            $manager = null;
        }

        return new self($manager, $topic);
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function publish(array $payload, ?string $topic = null): ?string
    {
        if ($this->messaging === null) {
            return null;
        }

        try {
            $topic = $topic ?? $this->topic;
            $messageId = bin2hex(random_bytes(8));
            $this->messaging->publish($topic, $payload, ['message_id' => $messageId]);
            return $messageId;
        } catch (Throwable) {
            return null;
        }
    }

    public function describe(): array
    {
        return [
            'topic' => $this->topic,
            'available' => $this->messaging !== null,
        ];
    }
}
