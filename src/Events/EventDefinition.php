<?php

declare(strict_types=1);

namespace BlackCat\Community\Events;

use InvalidArgumentException;

final class EventDefinition
{
    private string $id;
    private string $programId;
    private string $title;
    private string $start;
    private string $end;
    private string $location;
    private string $timezone;
    /**
     * @var string[]
     */
    private array $tags;

    /**
     * @param string[] $tags
     */
    private function __construct(
        string $id,
        string $programId,
        string $title,
        string $start,
        string $end,
        string $location,
        string $timezone,
        array $tags
    ) {
        $this->id = $id;
        $this->programId = $programId;
        $this->title = $title;
        $this->start = $start;
        $this->end = $end;
        $this->location = $location;
        $this->timezone = $timezone;
        $this->tags = $tags;
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        foreach (['id', 'program', 'title', 'start', 'end'] as $field) {
            if (!isset($payload[$field])) {
                throw new InvalidArgumentException("Event definition missing {$field}");
            }
        }

        return new self(
            (string) $payload['id'],
            (string) $payload['program'],
            (string) $payload['title'],
            (string) $payload['start'],
            (string) $payload['end'],
            (string) ($payload['location'] ?? ''),
            (string) ($payload['timezone'] ?? 'UTC'),
            array_map('strval', $payload['tags'] ?? [])
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function programId(): string
    {
        return $this->programId;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function start(): string
    {
        return $this->start;
    }

    public function end(): string
    {
        return $this->end;
    }

    public function location(): string
    {
        return $this->location;
    }

    public function timezone(): string
    {
        return $this->timezone;
    }

    /**
     * @return string[]
     */
    public function tags(): array
    {
        return $this->tags;
    }
}
