<?php

declare(strict_types=1);

namespace BlackCat\Community\Integration;

use BlackCat\Community\Config\CommunityConfig;

final class IntegrationHub
{
    private function __construct(
        private readonly AuthBridge $auth,
        private readonly CryptoBridge $crypto,
        private readonly DatabaseBridge $database,
        private readonly MessagingBridge $messaging,
        private readonly OrchestratorBridge $orchestrator
    ) {
    }

    public static function boot(CommunityConfig $config): self
    {
        $databaseCfg = $config->integrationConfig('database');
        if ($databaseCfg === null && $config->outboxFile() !== null) {
            $databaseCfg = ['mirror_file' => $config->outboxFile()];
        }

        return new self(
            AuthBridge::boot($config->integrationConfig('auth')),
            CryptoBridge::boot($config->integrationConfig('crypto')),
            DatabaseBridge::boot($databaseCfg, $config->outboxFile()),
            MessagingBridge::boot($config->integrationConfig('messaging')),
            OrchestratorBridge::boot($config->integrationConfig('orchestrator')),
        );
    }

    public function auth(): AuthBridge
    {
        return $this->auth;
    }

    public function crypto(): CryptoBridge
    {
        return $this->crypto;
    }

    public function database(): DatabaseBridge
    {
        return $this->database;
    }

    public function messaging(): MessagingBridge
    {
        return $this->messaging;
    }

    public function orchestrator(): OrchestratorBridge
    {
        return $this->orchestrator;
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    public function describe(): array
    {
        return [
            'auth' => $this->auth->describe(),
            'crypto' => $this->crypto->describe(),
            'database' => $this->database->describe(),
            'messaging' => $this->messaging->describe(),
            'orchestrator' => $this->orchestrator->describe(),
        ];
    }
}
