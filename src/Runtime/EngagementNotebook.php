<?php

declare(strict_types=1);

namespace BlackCat\Community\Runtime;

final class EngagementNotebook
{
    public function __construct(private readonly string $path)
    {
        $dir = dirname($this->path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }

    /**
     * @param array<string,mixed> $entry
     * @return array<string,mixed>
     */
    public function append(array $entry): array
    {
        $entry['entry_id'] ??= bin2hex(random_bytes(8));
        $entry['recorded_at'] ??= date(DATE_ATOM);

        file_put_contents($this->path, json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND);
        return $entry;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function tail(int $limit = 10): array
    {
        if (!is_file($this->path)) {
            return [];
        }

        $lines = file($this->path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        $slice = array_slice($lines, -1 * max(1, $limit));
        $entries = [];
        foreach ($slice as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $entries[] = $decoded;
            }
        }

        return $entries;
    }

    public function path(): string
    {
        return $this->path;
    }
}
