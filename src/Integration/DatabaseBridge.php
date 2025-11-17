<?php

declare(strict_types=1);

namespace BlackCat\Community\Integration;

use BlackCat\Database\Outbox\OutboxRecord;
use Throwable;

final class DatabaseBridge
{
    public function __construct(private readonly ?string $mirrorFile)
    {
        if ($this->mirrorFile !== null) {
            $dir = dirname($this->mirrorFile);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
        }
    }

    /**
     * @param array<string,mixed>|null $config
     */
    public static function boot(?array $config, ?string $fallbackFile = null): self
    {
        $file = $config['mirror_file'] ?? $fallbackFile;
        if (!is_string($file)) {
            return new self(null);
        }

        return new self($file);
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>|null
     */
    public function record(array $payload, string $eventType = 'community.program.run'): ?array
    {
        if ($this->mirrorFile === null) {
            return null;
        }

        $record = null;
        if (class_exists(OutboxRecord::class)) {
            try {
                $record = OutboxRecord::fromPayloadArray(
                    $eventType,
                    $payload,
                    'community_programs',
                    $payload['program_id'] ?? null,
                    routingKey: $payload['program_id'] ?? null,
                );
            } catch (Throwable) {
                $record = null;
            }
        }

        $entry = [
            'event_type' => $record?->eventType ?? $eventType,
            'payload' => $payload,
            'aggregate_id' => $record?->aggregateId ?? ($payload['program_id'] ?? null),
            'trace' => $record?->traceId ?? null,
            'recorded_at' => date(DATE_ATOM),
        ];

        file_put_contents($this->mirrorFile, json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND);
        return $entry;
    }

    public function describe(): array
    {
        return [
            'mirror_file' => $this->mirrorFile,
            'available' => $this->mirrorFile !== null,
        ];
    }
}
