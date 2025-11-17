<?php

declare(strict_types=1);

namespace BlackCat\Community\Programs;

use InvalidArgumentException;

final class ProgramDirectory
{
    /**
     * @var array<string,ProgramDefinition>
     */
    private array $programs = [];

    /**
     * @param ProgramDefinition[] $programs
     */
    public function __construct(array $programs)
    {
        foreach ($programs as $program) {
            $this->programs[$program->id()] = $program;
        }
        ksort($this->programs);
    }

    /**
     * @return ProgramDefinition[]
     */
    public function all(): array
    {
        return array_values($this->programs);
    }

    public function get(string $id): ProgramDefinition
    {
        if (!isset($this->programs[$id])) {
            throw new InvalidArgumentException("Unknown program {$id}");
        }

        return $this->programs[$id];
    }
}
