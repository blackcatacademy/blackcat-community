# blackcat-community Roadmap

**Role**: Community programs.

**Key Integrations**: Forums/events/devrel coordination for marketplace contributors.

## Status
- Stage 1 – ✅ config loader + runtime/integrations + telemetry/tests.
- Stage 2 – 🚧 integrace na devrel, marketplace a analytics pro feedback smyčky.
- Stage 3 – 📅 gamifikace/loyalty + automatické výplaty.

## Stage 1 – Foundation
- Confirm owners, objectives, and dependencies + map orchestration workflows per program.
- Wire configuration/CLI scaffolding so blackcat-community services run locally and vyžadují `blackcat-config` profiles/secrets.
- Capture security/performance baselines while aligning s crypto/auth/database/messaging/orchestrator kontrakty (telemetry, notebook, outbox mirror).

## Stage 2 – Integration
- Connect with `blackcat-devrel`, `blackcat-marketplace`, `blackcat-feedback`, `blackcat-training` to sync events, CFPs, and payout signals.
- Expand tests (unit, contract, smoke) and document installer hooks.
- Emit telemetry/metrics compatible with `blackcat-observability`.

## Stage 3 – Advanced Capabilities
- Deliver differentiating features promised in Community programs. scope.
- Harden multi-tenant, HA, and governance controls.
- Publish guides + API surface for AI installer + marketplace discovery.

## Follow-ups
- Iterate with `ECOSYSTEM.md` updates and cross-repo RFCs.
- Track adoption metrics through blackcat-usage + payout incentives.

## Stage 4 – Cross-Ecosystem Automation
- Wire blackcat-community services into installer/orchestrator pipelines for push-button deployments.
- Expand contract tests covering dependencies listed in ECOSYSTEM.md.
- Publish metrics/controls so observability, security, and governance repos can reason about blackcat-community automatically.

## Stage 5 – Continuous AI Augmentation
- Ship AI-ready manifests/tutorials enabling GPT installers to compose blackcat-community stacks autonomously.
- Add self-healing + policy feedback loops leveraging blackcat-agent, blackcat-governance, and marketplace signals.
- Feed anonymized adoption data to blackcat-usage and reward contributors via blackcat-payout.
