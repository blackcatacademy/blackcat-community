<?php

declare(strict_types=1);

namespace BlackCat\Community\Config;

use BlackCat\Community\Events\EventCalendar;
use BlackCat\Community\Events\EventDefinition;
use BlackCat\Community\Forums\ForumCategory;
use BlackCat\Community\Forums\ForumRegistry;
use BlackCat\Community\Programs\ProgramDefinition;
use BlackCat\Community\Programs\ProgramDirectory;
use BlackCat\Community\Support\AmbassadorProfile;
use BlackCat\Community\Support\AmbassadorRegistry;
use InvalidArgumentException;

final class CommunityConfig
{
    private string $basePath;
    private ProgramDirectory $programs;
    private EventCalendar $events;
    private ForumRegistry $forums;
    private AmbassadorRegistry $ambassadors;
    private string $notebookFile;
    private ?string $outboxFile;
    private ?string $telemetryFile;
    /**
     * @var array<string,array<string,mixed>>
     */
    private array $integrations;
    /**
     * @var array<string,mixed>
     */
    private array $security;

    /**
     * @param array<string,array<string,mixed>> $integrations
     * @param array<string,mixed> $security
     */
    private function __construct(
        string $basePath,
        ProgramDirectory $programs,
        EventCalendar $events,
        ForumRegistry $forums,
        AmbassadorRegistry $ambassadors,
        string $notebookFile,
        ?string $outboxFile,
        ?string $telemetryFile,
        array $integrations,
        array $security
    ) {
        $this->basePath = $basePath;
        $this->programs = $programs;
        $this->events = $events;
        $this->forums = $forums;
        $this->ambassadors = $ambassadors;
        $this->notebookFile = $notebookFile;
        $this->outboxFile = $outboxFile;
        $this->telemetryFile = $telemetryFile;
        $this->integrations = $integrations;
        $this->security = $security;
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException("Community config not found: {$path}");
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $payload = match ($ext) {
            'json' => json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR),
            'php' => require $path,
            'yaml', 'yml' => self::parseYaml($path),
            default => throw new InvalidArgumentException("Unsupported config format: {$path}"),
        };

        if (!is_array($payload)) {
            throw new InvalidArgumentException("Community config must return array: {$path}");
        }

        $profileEnv = self::loadProfileEnv($payload);
        $resolved = self::resolve($payload, $profileEnv);

        return self::fromArray($resolved, dirname($path));
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromArray(array $payload, string $basePath): self
    {
        $programs = array_map(
            static fn (array $row) => ProgramDefinition::fromArray($row),
            array_values($payload['programs'] ?? [])
        );
        $events = array_map(
            static fn (array $row) => EventDefinition::fromArray($row),
            array_values($payload['events'] ?? [])
        );
        $forums = array_map(
            static fn (array $row) => ForumCategory::fromArray($row),
            array_values($payload['forums'] ?? [])
        );
        $ambassadors = array_map(
            static fn (array $row) => AmbassadorProfile::fromArray($row),
            array_values($payload['ambassadors'] ?? [])
        );

        $storage = is_array($payload['storage'] ?? null) ? $payload['storage'] : [];
        $notebookFile = (string) ($storage['notebook_file'] ?? ($basePath . '/var/community-notebook.ndjson'));
        $outboxFile = isset($storage['outbox_file']) ? (string) $storage['outbox_file'] : null;

        $telemetrySection = is_array($payload['telemetry'] ?? null) ? $payload['telemetry'] : [];
        $telemetryFile = isset($telemetrySection['prometheus_file'])
            ? (string) $telemetrySection['prometheus_file']
            : null;

        $integrations = [];
        foreach (($payload['integrations'] ?? []) as $key => $definition) {
            if (!is_array($definition)) {
                continue;
            }
            $integrations[(string) $key] = $definition;
        }

        $security = is_array($payload['security'] ?? null) ? $payload['security'] : [];

        return new self(
            $basePath,
            new ProgramDirectory($programs),
            new EventCalendar($events),
            new ForumRegistry($forums),
            new AmbassadorRegistry($ambassadors),
            $notebookFile,
            $outboxFile,
            $telemetryFile,
            $integrations,
            $security
        );
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function programs(): ProgramDirectory
    {
        return $this->programs;
    }

    public function events(): EventCalendar
    {
        return $this->events;
    }

    public function forums(): ForumRegistry
    {
        return $this->forums;
    }

    public function ambassadors(): AmbassadorRegistry
    {
        return $this->ambassadors;
    }

    public function telemetryFile(): ?string
    {
        return $this->telemetryFile;
    }

    public function notebookFile(): string
    {
        return $this->notebookFile;
    }

    public function outboxFile(): ?string
    {
        return $this->outboxFile;
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    public function integrations(): array
    {
        return $this->integrations;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function integrationConfig(string $name): ?array
    {
        return $this->integrations[$name] ?? null;
    }

    /**
     * @return array<string,mixed>
     */
    public function securityRules(): array
    {
        return $this->security;
    }

    private static function parseYaml(string $path): array
    {
        if (!function_exists('yaml_parse_file')) {
            throw new InvalidArgumentException('yaml extension is required to parse configuration');
        }

        $parsed = yaml_parse_file($path);
        if (!is_array($parsed)) {
            throw new InvalidArgumentException("Invalid YAML in {$path}");
        }

        return $parsed;
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function resolve(mixed $value, array $profileEnv): mixed
    {
        if (is_string($value)) {
            if (preg_match('/^\$\{env:([^}]+)}/', $value, $matches)) {
                $key = $matches[1];
                return $profileEnv[$key] ?? getenv($key) ?: '';
            }

            if (preg_match('/^\$\{file:([^}]+)}/', $value, $matches)) {
                $file = $matches[1];
                return is_file($file) ? trim((string) file_get_contents($file)) : '';
            }

            return $value;
        }

        if (is_array($value)) {
            $resolved = [];
            foreach ($value as $key => $inner) {
                $resolved[$key] = self::resolve($inner, $profileEnv);
            }

            return $resolved;
        }

        return $value;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,string>
     */
    private static function loadProfileEnv(array $payload): array
    {
        $profile = $payload['config_profile'] ?? null;
        if (!is_array($profile)) {
            return [];
        }

        $file = $profile['file'] ?? null;
        if (!is_string($file) || !is_file($file)) {
            return [];
        }

        $targetEnv = $profile['environment'] ?? null;
        $targetName = $profile['name'] ?? null;

        $autoload = dirname(__DIR__, 3) . '/blackcat-config/src/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }

        if (class_exists('\\BlackCat\\Config\\Config\\ProfileConfig')) {
            $profiles = \BlackCat\Config\Config\ProfileConfig::fromFile($file)->profiles();
            foreach ($profiles as $configProfile) {
                $matches = ($targetName && $configProfile->name() === $targetName)
                    || ($targetEnv && $configProfile->environment() === $targetEnv);
                if ($matches) {
                    return $configProfile->env();
                }
            }
        }

        $raw = require $file;
        if (!is_array($raw)) {
            return [];
        }

        foreach ($raw as $candidate) {
            if (!is_array($candidate)) {
                continue;
            }
            $match = ($targetName && ($candidate['name'] ?? null) === $targetName)
                || ($targetEnv && ($candidate['environment'] ?? null) === $targetEnv);
            if ($match) {
                $env = $candidate['env'] ?? [];
                return is_array($env) ? $env : [];
            }
        }

        return [];
    }
}
