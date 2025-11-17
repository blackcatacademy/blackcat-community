<?php

declare(strict_types=1);

namespace BlackCat\Community\Runtime;

use BlackCat\Community\Config\CommunityConfig;
use BlackCat\Community\Integration\IntegrationHub;
use BlackCat\Community\Telemetry\MetricsCollector;

final class CommunityRuntime
{
    public function __construct(
        private readonly CommunityConfig $config,
        private readonly MetricsCollector $metrics,
        private readonly EngagementNotebook $notebook,
        private readonly IntegrationHub $integrations
    ) {
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function runProgram(string $programId, array $context = []): array
    {
        $program = $this->config->programs()->get($programId);
        $actor = (string) ($context['actor'] ?? getenv('BLACKCAT_COMMUNITY_ACTOR') ?: (get_current_user() ?: 'community'));
        $note = isset($context['note']) ? (string) $context['note'] : null;

        $payload = [
            'program_id' => $program->id(),
            'program_name' => $program->name(),
            'owner' => $program->owner(),
            'requested_at' => date(DATE_ATOM),
            'requested_by' => $actor,
            'note' => $note,
            'tags' => $program->tags(),
            'dependencies' => $program->dependencies(),
        ];

        $sealed = $this->integrations->crypto()->seal($payload);
        $token = $this->integrations->auth()->issueClientToken();
        $jobId = $this->integrations->orchestrator()->dispatch($payload, $program->workflow());
        $messageId = $this->integrations->messaging()->publish($payload, $program->messageTopic());
        $outboxEntry = $this->integrations->database()->record($payload + ['job_id' => $jobId]);

        $entry = $this->notebook->append([
            'program' => $program->id(),
            'workflow' => $program->workflow(),
            'job_id' => $jobId,
            'token_client' => $token['client_id'] ?? null,
            'message_id' => $messageId,
            'sealed' => $sealed !== null,
            'note' => $note,
            'actor' => $actor,
        ]);

        $this->metrics->increment('community_program_runs_total');
        $this->metrics->increment('community_program_runs_total', 1, ['program' => $program->id()]);

        return [
            'program_id' => $program->id(),
            'workflow' => $program->workflow(),
            'job_id' => $jobId,
            'token' => $token,
            'message_id' => $messageId,
            'sealed' => $sealed !== null,
            'outbox' => $outboxEntry,
            'entry_id' => $entry['entry_id'] ?? null,
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function notebookTail(int $limit = 10): array
    {
        return $this->notebook->tail($limit);
    }

    /**
     * @return array<string,mixed>
     */
    public function integrationReport(): array
    {
        $rules = $this->config->securityRules();
        $required = array_values(array_filter(array_map('strval', $rules['required_integrations'] ?? [])));

        $matrix = [];
        $missingDeps = false;
        foreach ($this->config->programs()->all() as $program) {
            $missing = array_values(array_diff($required, $program->dependencies()));
            $matrix[] = [
                'program' => $program->id(),
                'owner' => $program->owner(),
                'dependencies' => $program->dependencies(),
                'missing' => $missing,
            ];
            if ($missing !== []) {
                $missingDeps = true;
            }
        }

        $integrations = $this->integrations->describe();
        $available = array_reduce(
            $integrations,
            static fn (bool $carry, array $row): bool => $carry && !empty($row['available']),
            true
        );

        return [
            'integrations' => $integrations,
            'program_dependencies' => $matrix,
            'passed' => $available && !$missingDeps,
        ];
    }

}
