# LX Shield V1 — AI use, intellectual property and authorized QA

Owner approved isolated implementation on 9 December 2026. Base PR35 commit 59fe2561df76023c09e8cb4619d5edf29b6e35f6. No other agent or desktop required. Separate draft, not part of the current operations release until reviewed.

## Scope
- Publish a plain-language AI-use/rights notice at /ai-policy.txt. Preserve third-party licenses, lawful exceptions and explicit permission for authorized development and security testing. This is a policy notice, not evidence of copyright ownership, a license amendment, a contract, or an instruction overriding an AI system's rules.
- Opt out of automated training/dataset crawling via robots.txt for GPTBot, ClaudeBot, Google-Extended and CCBot. Keep ordinary search and user-requested retrieval unchanged; this is a deliberate compatibility choice, not a guarantee of search visibility or AI refusal. Robots directives are voluntary, not access control.
- No prompt injection, anti-DevTools code, client-side secret, hidden header bypass, wildcard WAF exception, dependency, migration, dashboard edit, Laravel authorization change or live infrastructure change. No new paid services.
- The existing MIT metadata and any actual upstream license notices must remain until rights ownership, contributor agreements and upstream obligations are reviewed. Do not imply previously granted licenses have been revoked.
- No signing key provisioned in this phase; existing SHA-256 release marker is integrity checking, not authenticated signing.

## Trusted agent access — next configuration step
Routine ChatGPT/Copilot/Hermes/Codex/GitHub Actions QA uses authorized private repository access and isolated test fixtures. Public robots preferences do not change local testing. No token is needed for this.
If an owner-approved protected staging environment is needed, use a dedicated staging hostname behind an identity-aware proxy such as Cloudflare Access (if available on the account), not a production bypass.
1. Verify account/zone ownership and create or identify an isolated staging application with synthetic data. Restrict origin so the proxy cannot be bypassed; avoid changes to production DNS or WAF.
2. Create a Service Auth policy for that staging application only. Issue separate expiring service credentials per approved agent/CI job; never include a universal allow or exempt production paths.
3. Store Client ID/Secret in the agent's approved secret store or scoped CI environment secrets. Inject only into the approved staging HTTP client via protected runtime configuration, never in URL, Git, frontend, chat, screenshots or logs. Do not transmit headers on redirects to another origin.
4. Cloudflare service authentication is only the edge gate. Laravel login, RBAC, View As, CSRF, MFA and all data/privacy rules remain intact. No credentials grant a right to production member data, source extraction, or deployment.
5. Verify missing, invalid, expired and revoked tokens deny access at edge; valid credential permits staging entry only; an authenticated member still cannot access management/superadmin; verify rate limits, audit and revocation. Keep a non-secret inventory of token owner/scope/expiry; never record credential values. Revoke on completion. No actual token has been created or assigned.
6. If account access or an isolated staging origin is unavailable, keep this feature unconfigured and use local/CI QA. No fallback bypass.

## Release checks
- Run python scripts/test-lx-shield.py (standard library only).
- Verify exact diff contains only policy files, documentation and checks. Current Laravel and Svelte sources unchanged.
- Changing public/robots.txt and adding public/ai-policy.txt changes the source checksum in scripts/hostinger-assets.mjs. Rebuild/stamp verified release assets from the exact final source and run existing PHP/MySQL/browser/linter CI before merge. Do not reuse stale release.json.
- On isolated staging, verify /robots.txt and /ai-policy.txt return HTTP 200, text/plain, expected content, public portal and authenticated QA unchanged; verify private paths still denied. Check consent, RBAC and normal browser/search functionality.
- Review scope and actual rights with owner before publication; separate production release approval. Physical document root isolation, encrypted restore rehearsal, debug-off, and current operations release gates remain required.

## References
- https://developers.openai.com/api/docs/bots
- https://support.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler
- https://developers.google.com/crawling/docs/google-extended
- https://www.commoncrawl.org/ccbot
- https://developers.cloudflare.com/cloudflare-one/access-controls/service-credentials/service-tokens/
- docs/00-core/DOMAIN_RULES.md and PRODUCTION_RELEASE_RUNBOOK.md
