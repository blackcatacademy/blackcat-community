# Community Config Guide

Hodnoty se načítají pomocí `CommunityConfig`. Podporované formáty: `php`, `json`, `yaml`.

| Key | Popis |
| --- | --- |
| `config_profile` | Odkaz na `blackcat-config/config/profiles.php` + `environment/name` pro načtení env proměnných. |
| `storage.notebook_file` | Cesta k NDJSON notebooku (`var/community-notebook.ndjson`). |
| `storage.outbox_file` | Mirror outboxu kompatibilní s `blackcat-database`. |
| `telemetry.prometheus_file` | Umístění Prometheus metrik (`var/metrics.prom`). |
| `integrations.*` | Bloky pro `auth`, `crypto`, `database`, `messaging`, `orchestrator` (viz příklad). |
| `security` | Požadavky na tagy, integrace a region coverage (`required_program_tags`, `required_integrations`, `required_regions`). |
| `programs` | Programy se stage/risks (`owner`, `stage`, `risk`, `workflow`, `message_topic`, `dependencies[]`, `cfp{opens,closes}`). |
| `events` | Události (`id`, `program`, `title`, `start`, `end`, `location`, `timezone`, `tags[]`). |
| `forums` | Kategorie (`id`, `name`, `description`, `moderators[]`, `threads[]`). |
| `ambassadors` | Profily (`handle`, `name`, `regions[]`, `focus[]`, `programs[]`). |

Reference konfigurace: `config/example.community.php`.
