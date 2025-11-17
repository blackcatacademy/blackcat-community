<?php

declare(strict_types=1);

namespace BlackCat\Community\Programs;

use InvalidArgumentException;

final class ProgramDefinition
{
    private string $id;
    private string $name;
    private string $type;
    private string $description;
    /**
     * @var string[]
     */
    private array $tags;
    /**
     * @var array<string,string>
     */
    private array $cfp;
    private string $owner;
    private string $stage;
    private string $risk;
    private string $workflow;
    private string $messageTopic;
    /**
     * @var string[]
     */
    private array $dependencies;

    /**
     * @param string[] $tags
     * @param array<string,string> $cfp
     * @param string[] $dependencies
     */
    private function __construct(
        string $id,
        string $name,
        string $type,
        string $description,
        array $tags,
        array $cfp,
        string $owner,
        string $stage,
        string $risk,
        string $workflow,
        string $messageTopic,
        array $dependencies
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->type = $type;
        $this->description = $description;
        $this->tags = $tags;
        $this->cfp = $cfp;
        $this->owner = $owner;
        $this->stage = $stage;
        $this->risk = $risk;
        $this->workflow = $workflow;
        $this->messageTopic = $messageTopic;
        $this->dependencies = $dependencies;
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        foreach (['id', 'name', 'type'] as $field) {
            if (!isset($payload[$field])) {
                throw new InvalidArgumentException("Program missing {$field}");
            }
        }

        return new self(
            (string) $payload['id'],
            (string) $payload['name'],
            (string) $payload['type'],
            (string) ($payload['description'] ?? ''),
            array_map('strval', $payload['tags'] ?? []),
            is_array($payload['cfp'] ?? null) ? array_map('strval', $payload['cfp']) : [],
            (string) ($payload['owner'] ?? 'community'),
            (string) ($payload['stage'] ?? 'foundation'),
            (string) ($payload['risk'] ?? 'low'),
            (string) ($payload['workflow'] ?? 'community.program.run'),
            (string) ($payload['message_topic'] ?? 'community.program.events'),
            array_map('strval', $payload['dependencies'] ?? [])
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

    public function type(): string
    {
        return $this->type;
    }

    public function description(): string
    {
        return $this->description;
    }

    /**
     * @return string[]
     */
    public function tags(): array
    {
        return $this->tags;
    }

    /**
     * @return array<string,string>
     */
    public function cfp(): array
    {
        return $this->cfp;
    }

    public function owner(): string
    {
        return $this->owner;
    }

    public function stage(): string
    {
        return $this->stage;
    }

    public function risk(): string
    {
        return $this->risk;
    }

    public function workflow(): string
    {
        return $this->workflow;
    }

    public function messageTopic(): string
    {
        return $this->messageTopic;
    }

    /**
     * @return string[]
     */
    public function dependencies(): array
    {
        return $this->dependencies;
    }
}
