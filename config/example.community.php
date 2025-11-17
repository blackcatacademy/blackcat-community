<?php

declare(strict_types=1);

return [
    'config_profile' => [
        'file' => dirname(__DIR__) . '/../blackcat-config/config/profiles.php',
        'environment' => 'development',
    ],
    'storage' => [
        'notebook_file' => __DIR__ . '/../var/community-notebook.ndjson',
        'outbox_file' => __DIR__ . '/../var/community-outbox.ndjson',
    ],
    'telemetry' => [
        'prometheus_file' => __DIR__ . '/../var/metrics.prom',
    ],
    'integrations' => [
        'auth' => [
            'config_file' => dirname(__DIR__) . '/../blackcat-auth/config/example.auth.php',
            'client_id' => 'service-api',
            'client_secret' => '${env:BLACKCAT_SERVICE_API_SECRET}',
            'scopes' => ['community:run'],
        ],
        'crypto' => [
            'context' => 'community.program',
        ],
        'database' => [
            'mirror_file' => __DIR__ . '/../var/community-outbox.ndjson',
        ],
        'messaging' => [
            'config_file' => dirname(__DIR__) . '/../blackcat-messaging/config/example.messaging.php',
            'topic' => 'community.program.announcements',
        ],
        'orchestrator' => [
            'default_workflow' => 'community.program.run',
        ],
    ],
    'security' => [
        'required_program_tags' => ['community', 'security'],
        'required_integrations' => ['blackcat-auth', 'blackcat-database', 'blackcat-config'],
        'required_regions' => ['EU', 'NA', 'APAC'],
    ],
    'programs' => [
        [
            'id' => 'summit',
            'name' => 'BlackCat Summit',
            'type' => 'conference',
            'description' => 'Flagship annual summit for customers and partners.',
            'owner' => '@devrel',
            'stage' => 'foundation',
            'risk' => 'medium',
            'dependencies' => ['blackcat-marketplace', 'blackcat-analytics', 'blackcat-auth'],
            'workflow' => 'community.program.summit',
            'message_topic' => 'community.program.summit',
            'tags' => ['flagship', 'conference', 'security'],
            'cfp' => [
                'opens' => '2025-01-15',
                'closes' => '2025-02-28',
            ],
        ],
        [
            'id' => 'meetups',
            'name' => 'Community Meetups',
            'type' => 'meetup',
            'description' => 'Regional meetups hosted by ambassadors.',
            'owner' => '@community',
            'stage' => 'foundation',
            'risk' => 'low',
            'dependencies' => ['blackcat-auth', 'blackcat-analytics'],
            'workflow' => 'community.program.meetup',
            'message_topic' => 'community.program.meetup',
            'tags' => ['regional', 'ambassador', 'community'],
        ],
    ],
    'events' => [
        [
            'id' => 'summit-day1',
            'program' => 'summit',
            'title' => 'Summit Day 1',
            'start' => '2025-06-10T08:00:00+02:00',
            'end' => '2025-06-10T17:00:00+02:00',
            'location' => 'Prague HQ',
            'timezone' => 'Europe/Prague',
            'tags' => ['keynotes'],
        ],
        [
            'id' => 'summit-day2',
            'program' => 'summit',
            'title' => 'Summit Day 2',
            'start' => '2025-06-11T08:00:00+02:00',
            'end' => '2025-06-11T17:00:00+02:00',
            'location' => 'Prague HQ',
            'timezone' => 'Europe/Prague',
            'tags' => ['workshops'],
        ],
        [
            'id' => 'meetup-berlin',
            'program' => 'meetups',
            'title' => 'Berlin Zero-Trust Meetup',
            'start' => '2025-03-15T18:00:00+01:00',
            'end' => '2025-03-15T21:00:00+01:00',
            'location' => 'Berlin',
            'timezone' => 'Europe/Berlin',
            'tags' => ['security'],
        ],
    ],
    'forums' => [
        [
            'id' => 'announcements',
            'name' => 'Announcements',
            'description' => 'Official updates, roadmap drops, release highlights.',
            'moderators' => ['@devrel', '@product'],
            'threads' => [
                [
                    'id' => 'roadmap-2025',
                    'title' => 'Roadmap 2025 Sneak Peek',
                    'author' => '@ceo',
                    'created_at' => '2024-12-15',
                ],
            ],
        ],
        [
            'id' => 'showcase',
            'name' => 'Community Showcase',
            'description' => 'Share projects & marketplace components.',
            'moderators' => ['@vega'],
            'threads' => [
                [
                    'id' => 'module-sync-1.2',
                    'title' => 'Sync Module 1.2 released',
                    'author' => '@nova',
                    'created_at' => '2025-01-05',
                ],
            ],
        ],
    ],
    'ambassadors' => [
        [
            'handle' => '@vega',
            'name' => 'Vega Solaris',
            'regions' => ['EU'],
            'focus' => ['Security', 'Crypto'],
            'programs' => ['meetups', 'summit'],
        ],
        [
            'handle' => '@nova',
            'name' => 'Nova Finch',
            'regions' => ['NA'],
            'focus' => ['Observability', 'AI'],
            'programs' => ['meetups'],
        ],
        [
            'handle' => '@kai',
            'name' => 'Kai Tigris',
            'regions' => ['APAC'],
            'focus' => ['Community'],
            'programs' => ['meetups'],
        ],
    ],
];
