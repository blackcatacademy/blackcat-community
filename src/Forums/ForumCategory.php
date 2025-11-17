<?php

declare(strict_types=1);

namespace BlackCat\Community\Forums;

use InvalidArgumentException;

final class ForumCategory
{
    private string $id;
    private string $name;
    private string $description;
    /**
     * @var string[]
     */
    private array $moderators;
    /**
     * @var array<int,array<string,mixed>>
     */
    private array $threads;

    /**
     * @param string[] $moderators
     * @param array<int,array<string,mixed>> $threads
     */
    private function __construct(string $id, string $name, string $description, array $moderators, array $threads)
    {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->moderators = $moderators;
        $this->threads = $threads;
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        foreach (['id', 'name'] as $field) {
            if (!isset($payload[$field])) {
                throw new InvalidArgumentException("Forum category missing {$field}");
            }
        }

        $threads = [];
        foreach (($payload['threads'] ?? []) as $thread) {
            if (!is_array($thread)) {
                continue;
            }
            $threads[] = [
                'id' => (string) ($thread['id'] ?? uniqid('thread_', true)),
                'title' => (string) ($thread['title'] ?? ''),
                'author' => (string) ($thread['author'] ?? ''),
                'created_at' => (string) ($thread['created_at'] ?? ''),
            ];
        }

        return new self(
            (string) $payload['id'],
            (string) $payload['name'],
            (string) ($payload['description'] ?? ''),
            array_map('strval', $payload['moderators'] ?? []),
            $threads
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function description(): string
    {
        return $this->description;
    }

    /**
     * @return string[]
     */
    public function moderators(): array
    {
        return $this->moderators;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function threads(): array
    {
        return $this->threads;
    }
}
