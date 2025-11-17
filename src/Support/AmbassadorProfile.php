<?php

declare(strict_types=1);

namespace BlackCat\Community\Support;

use InvalidArgumentException;

final class AmbassadorProfile
{
    private string $handle;
    private string $name;
    /**
     * @var string[]
     */
    private array $regions;
    /**
     * @var string[]
     */
    private array $focus;
    /**
     * @var string[]
     */
    private array $programs;

    /**
     * @param string[] $regions
     * @param string[] $focus
     * @param string[] $programs
     */
    private function __construct(string $handle, string $name, array $regions, array $focus, array $programs)
    {
        $this->handle = $handle;
        $this->name = $name;
        $this->regions = $regions;
        $this->focus = $focus;
        $this->programs = $programs;
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        foreach (['handle', 'name'] as $field) {
            if (!isset($payload[$field])) {
                throw new InvalidArgumentException("Ambassador profile missing {$field}");
            }
        }

        return new self(
            (string) $payload['handle'],
            (string) $payload['name'],
            array_map('strval', $payload['regions'] ?? []),
            array_map('strval', $payload['focus'] ?? []),
            array_map('strval', $payload['programs'] ?? [])
        );
    }

    public function handle(): string
    {
        return $this->handle;
    }

    public function name(): string
    {
        return $this->name;
    }

    /**
     * @return string[]
     */
    public function regions(): array
    {
        return $this->regions;
    }

    /**
     * @return string[]
     */
    public function focus(): array
    {
        return $this->focus;
    }

    /**
     * @return string[]
     */
    public function programs(): array
    {
        return $this->programs;
    }
}
