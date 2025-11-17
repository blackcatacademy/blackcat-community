<?php

declare(strict_types=1);

namespace BlackCat\Community;

/**
 * Auto-generated descriptor stub to anchor blackcat-community source tree.
 * Populate orchestrators/services per docs/ROADMAP.md.
 */
final class Manifest
{
    public const REPOSITORY = 'blackcat-community';

    public static function describe(): array
    {
        return [
            'repository' => self::REPOSITORY,
            'role' => 'Community programs.',
            'integrations' => 'Forums/events/devrel coordination for marketplace contributors.',
            'status' => 'bootstrap',
        ];
    }
}
