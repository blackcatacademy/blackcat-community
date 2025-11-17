<?php

declare(strict_types=1);

namespace BlackCat\Community\Telemetry;

final class MetricsCollector
{
    /**
     * @var array<string,int>
     */
    private array $counters = [];

    public function __construct(private readonly ?string $prometheusFile = null)
    {
    }

    /**
     * @param array<string,string> $labels
     */
    public function increment(string $metric, int $value = 1, array $labels = []): void
    {
        $key = $this->formatKey($metric, $labels);
        $this->counters[$key] = ($this->counters[$key] ?? 0) + $value;
        $this->flush();
    }

    /**
     * @return array<string,int>
     */
    public function export(): array
    {
        ksort($this->counters);
        return $this->counters;
    }

    private function flush(): void
    {
        if ($this->prometheusFile === null) {
            return;
        }

        $dir = dirname($this->prometheusFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $lines = [];
        foreach ($this->counters as $metric => $value) {
            $lines[] = sprintf('%s %d', $metric, $value);
        }

        file_put_contents($this->prometheusFile, implode(PHP_EOL, $lines));
    }

    /**
     * @param array<string,string> $labels
     */
    private function formatKey(string $metric, array $labels): string
    {
        $name = preg_replace('/[^a-zA-Z0-9_:]/', '_', $metric) ?: $metric;
        if ($labels === []) {
            return $name;
        }

        ksort($labels);
        $parts = [];
        foreach ($labels as $key => $value) {
            $parts[] = sprintf('%s=\"%s\"', preg_replace('/[^a-zA-Z0-9_]/', '_', $key) ?: $key, addslashes($value));
        }

        return sprintf('%s{%s}', $name, implode(',', $parts));
    }
}
