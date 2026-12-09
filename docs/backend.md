# General Backend and API Engineering Guidelines

This document defines reusable backend principles. It does not mandate a particular language, framework, API style, database, hosting platform, or service architecture. Follow the project's system design and existing conventions for those choices.

## 1. Understand the System Design

- Read the project's architecture, system design, API contract, data model, and deployment/security requirements before implementation.
- Identify the trusted boundaries, service responsibilities, data ownership, and communication patterns defined by the project.
- Do not assume the project uses REST, GraphQL, RPC, a relational database, microservices, or a separate backend unless the project says so.
- Keep implementation consistent with the documented architecture. If the design appears incomplete or unsafe, explain the concern instead of silently replacing it.
- Reuse established validation, error-handling, logging, authentication, and data-access utilities.

## 2. API and Service Contracts

- Define or follow the project's contract for inputs, outputs, authentication, authorization, errors, and expected side effects.
- Validate all untrusted input on the server or at the appropriate trusted boundary, including parameters, headers, request bodies, files, and external service responses.
- Return only information the caller is permitted to access.
- Use clear, consistent error behavior without exposing stack traces, secrets, internal paths, or sensitive implementation details.
- Bound request sizes and collection results where applicable.
- Consider duplicate requests, retries, timeouts, and idempotency for operations where repeated execution could cause incorrect or harmful effects.
- Keep consumers and service implementations consistent when contracts change.

## 3. Authentication and Authorization

- Apply authentication where required and authorize each protected operation at the trusted boundary.
- Verify access to the specific resource being requested; do not trust a client-supplied identifier as proof of ownership or permission.
- Follow the project's established session, identity, token, and permission model.
- Use least privilege for users, services, and credentials.
- Do not invent custom cryptography or authentication protocols.
- Apply relevant protections against request forgery, replay, enumeration, or other abuse based on the project's architecture and threat model.

## 4. Data and Injection Safety

- Treat external input as untrusted, including values from clients, files, webhooks, queues, and third-party services.
- Use parameterized database operations or safe data-access abstractions; never build executable queries by concatenating untrusted input.
- Avoid shell execution with interpolated untrusted values. Use safe process APIs and argument handling when subprocesses are necessary.
- Validate uploaded content, size, and access rights; do not trust filenames or client-provided content types alone.
- Preserve data integrity and use transactions or equivalent safeguards when multiple operations must succeed or fail together.
- Apply appropriate integrity constraints, concurrency controls, and recovery strategies according to the data model.

## 5. Secrets, Errors, and Logging

- Keep secrets in approved environment configuration or a secret-management system; never commit real credentials.
- Example configuration files must use clearly fake placeholders.
- Never return secrets, tokens, password material, raw internal exceptions, or sensitive infrastructure details to clients.
- Log enough information to diagnose problems while avoiding credentials, session identifiers, and unnecessary personal or sensitive data.
- Use the project's logging conventions and suitable log levels.
- Fail safely when required security configuration is missing; do not silently fall back to insecure behavior.

## 6. Resilience and Abuse Prevention

- Use timeouts for outbound calls and bounded retry/backoff strategies where appropriate.
- Apply rate limits, request-size limits, and resource limits according to the operation's risk and deployment model.
- Verify signatures and replay protections for signed webhooks when supported by the provider.
- Restrict cross-origin access and network exposure to what the application actually needs. Cross-origin policy is not a replacement for authentication.
- Keep transport security and certificate verification enabled.
- Consider dependency security, resource exhaustion, sensitive-account enumeration, and failure handling in line with the project's threat model.

## 7. Testing and Maintenance

- Test normal behavior, invalid input, expected failures, and access-control boundaries for important operations.
- Update relevant contract documentation and consumers when behavior changes.
- Use the project's established test, lint, type-check, and build processes.
- Avoid destructive data or schema changes without authorization and an appropriate recovery plan.
- Report checks that were not run and any remaining risks.


## 8. Project-specific confirmed decisions (Nusawarga)

For Nusawarga, follow `docs/prd-backend.md` and `docs/system-design/` (authoritative). Summary:

- Stack: Laravel 13 + PHP 8.4 monolith, Inertia 3 + Vue 3 (TypeScript); PostgreSQL 16 on a VPS; queue/cache/session use the `database` driver; Docker Compose for local/staging/production.
- Authentication: session cookie (`web` guard), no public API, no public registration, no in-app admin role. Login by pengurus-assigned username; password reset only by pengurus (temporary password + forced change). Warga passwords >= 6 chars, pengurus >= 8. Warga sessions last 30 days; any account with a pengurus role times out after 8 h idle. Login throttle: 5/15 min per username+IP and 20/15 min per IP. No 2FA in v1.
- Accounts: one account per KK; pengurus are KK accounts with extra roles (`warga`, `sekretaris`, `bendahara`, `ketua`); exactly one Ketua (partial unique index); Ketua handover in-app; bootstrap/recovery via `php artisan nusawarga:ketua:assign`.
- Authorization: native Gates/Policies following `docs/system-design/authorization.md`; resources owned by another KK return 404.
- Sensitive data: NIK and No. KK use AES-256-GCM with `DATA_ENCRYPTION_KEY` plus an HMAC-SHA256 blind index (`BLIND_INDEX_KEY`), both separate from `APP_KEY`. Document attachments and receipts are encrypted on the private disk. KTP/KK scans are not stored.
- Integrity: money is `bigint` rupiah; cash entries and audit logs are append-only (DB triggers + grants); iuran corrections are void + replacement; months lock when a cash report is submitted.
- WhatsApp: `WhatsAppSender` adapter (provider not yet chosen; `log` driver outside production), queued with 3 retries, only for document status Perlu Perbaikan / Ditolak / Siap Diambil; messages never contain NIK/No. KK.
- Hosting: one self-purchased, self-managed VPS runs everything (app, PostgreSQL, private files, queue, scheduler; staging and production as separate Compose stacks); self-purchased domain.
- Backups: daily encrypted offsite to Cloudflare R2 via spatie/laravel-backup (7 daily / 4 weekly / 1 monthly), bucket-scoped R2 token; encryption keys are kept separately from backups.
- Quality: Pest feature tests against PostgreSQL, Larastan, Pint, GitHub Actions.

These project-specific choices supplement the general guidelines above.
