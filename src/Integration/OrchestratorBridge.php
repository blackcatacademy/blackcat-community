<?php

declare(strict_types=1);

namespace BlackCat\Community\Integration;

use BlackCat\Orchestrator\Orchestrator;
use Throwable;

final class OrchestratorBridge
{
    private function __construct(
        private readonly ?Orchestrator $orchestrator,
        private readonly string $defaultWorkflow
    ) {
    }

    /**
     * @param array<string,mixed>|null $config
     */
    public static function boot(?array $config): self
    {
        $workflow = (string)($config['default_workflow'] ?? 'community.program.run');
        if (!class_exists(Orchestrator::class)) {
            return new self(null, $workflow);
        }

        $instance = null;
        try {
            $file = $config['config_file'] ?? null;
            if (is_string($file) && is_file($file)) {
                $instance = Orchestrator::fromConfigFile($file);
            } else {
                $instance = Orchestrator::boot();
            }
        } catch (Throwable) {
            $instance = null;
        }

        return new self($instance, $workflow);
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function dispatch(array $payload, ?string $workflow = null): ?string
    {
        if ($this->orchestrator === null) {
            return null;
        }

        try {
            return $this->orchestrator->dispatch($workflow ?? $this->defaultWorkflow, $payload);
        } catch (Throwable) {
            return null;
        }
    }

    public function defaultWorkflow(): string
    {
        return $this->defaultWorkflow;
    }

    public function describe(): array
    {
        return [
            'default_workflow' => $this->defaultWorkflow,
            'available' => $this->orchestrator !== null,
        ];
    }
}
