<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

psr4('BlackCat\\Crypto\\', __DIR__ . '/../../blackcat-crypto/src');
psr4('BlackCat\\Auth\\', __DIR__ . '/../../blackcat-auth/src');
psr4('BlackCat\\Orchestrator\\', __DIR__ . '/../../blackcat-orchestrator/src');
psr4('BlackCat\\Database\\', __DIR__ . '/../../blackcat-database/src');
psr4('BlackCat\\Messaging\\', __DIR__ . '/../../blackcat-messaging/src');

use BlackCat\Community\Config\CommunityConfig;
use BlackCat\Community\Integration\IntegrationHub;
use BlackCat\Community\Runtime\CommunityRuntime;
use BlackCat\Community\Runtime\EngagementNotebook;
use BlackCat\Community\Security\SecurityChecklist;
use BlackCat\Community\Telemetry\MetricsCollector;

putenv('BLACKCAT_SERVICE_API_SECRET=community-smoke-secret');

$config = CommunityConfig::fromFile(__DIR__ . '/../config/example.community.php');
$metrics = new MetricsCollector(__DIR__ . '/../var/smoke-metrics.prom');
$runtime = new CommunityRuntime(
    $config,
    $metrics,
    new EngagementNotebook(__DIR__ . '/../var/smoke-notebook.ndjson'),
    IntegrationHub::boot($config)
);

$result = $runtime->runProgram('summit', ['note' => 'smoke-test']);
assert($result['program_id'] === 'summit');
assert(isset($result['entry_id']));

$tail = $runtime->notebookTail(1);
assert(isset($tail[0]['program']));

$integrationReport = $runtime->integrationReport();
assert(isset($integrationReport['integrations']));

$securityReport = (new SecurityChecklist())->evaluate($config);
assert($securityReport['passed'] === true);

echo "Community smoke test ok\n";

function psr4(string $prefix, string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }

    spl_autoload_register(static function (string $class) use ($prefix, $dir): void {
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }
        $relative = substr($class, strlen($prefix));
        $path = $dir . '/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($path)) {
            require $path;
        }
    });
}
