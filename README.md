# BlackCat Community Hub

Repo pro komunitní programy, fórum, events. Integruje devrel/marketplace/training.

## Stage 1 – Foundation ✅

- **Konfigurace a secrets** – `config/example.community.php` načítá `config_profile` z `blackcat-config`, umí `${env:}` / `${file:}` placeholders, definuje telemetrii, notebook/outbox soubory a integrační bloky (auth/crypto/database/messaging/orchestrator).
- **Runtime/CLI** – `bin/community` pokrývá `programs:list|show|run`, `events:*`, `forums:*`, `ambassadors:list`, `notebook:tail`, `checks:integrations`, `checks:security`, `metrics`. `programs:run` spouští orchestraci přes `blackcat-orchestrator`, emituje zprávy do `blackcat-messaging`, šifruje envelopy přes `blackcat-crypto`, vydá service token přes `blackcat-auth` a zapíše outbox mirror kompatibilní s `blackcat-database`.
- **Integrace** – `src/Integration/*Bridge.php` napojují common moduly, `CommunityRuntime` zajišťuje orchestraci + telemetry counters. Notebook (`EngagementNotebook`) přidává audit trail.
- **Telemetry & Docs** – Prometheus export `var/metrics.prom`, README + `docs/CONFIG.md` + `docs/ROADMAP.md` popisují stav, `docs/GLOBAL-ROADMAP.md` Stage 1 hotovo.
- **Testing hooks** – `tests/SmokeTest.php` ověřuje config loader, runtime, notebook a integrační report.

## Rychlý start

```bash
export BLACKCAT_SERVICE_API_SECRET=demo-secret
export BLACKCAT_COMMUNITY_CONFIG=blackcat-community/config/example.community.php

# Výpis programů
php blackcat-community/bin/community --config $BLACKCAT_COMMUNITY_CONFIG programs:list

# Spuštění programu a orchestrací
php blackcat-community/bin/community --config $BLACKCAT_COMMUNITY_CONFIG programs:run summit "CFP dry-run"

# Kontroly
php blackcat-community/bin/community --config $BLACKCAT_COMMUNITY_CONFIG checks:integrations
php blackcat-community/bin/community --config $BLACKCAT_COMMUNITY_CONFIG checks:security

# Notebook tail + metriky
php blackcat-community/bin/community --config $BLACKCAT_COMMUNITY_CONFIG notebook:tail 5
php blackcat-community/bin/community --config $BLACKCAT_COMMUNITY_CONFIG metrics
```

Metriky a notebook najdeš ve `var/metrics.prom`, `var/community-notebook.ndjson`, outbox mirror v `var/community-outbox.ndjson`. Smoke test spustíš přes `php blackcat-community/tests/SmokeTest.php`.
