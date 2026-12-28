# Agent Instructions — Nusawarga

Nusawarga is the RT 66 Sangatta Utara community information system: resident data, letter requests, iuran and kas, bansos, announcements, complaints, and inventory. It is a Laravel monolith with Inertia and Vue, running on one self-managed VPS.

Sections 1–4 and 6 are the cross-project baseline. Sections 5 and 7 are specific to this project.

## 1. Establish Project Context First

- Before editing, inspect the repository structure and read the project's documentation, system design, architecture notes, configuration, and nearby code.
- Identify the actual stack, boundaries, conventions, and available verification commands from the project itself. Do not assume a framework, language, directory layout, or deployment environment.
- Treat project-specific design documents and explicit repository instructions as authoritative for project decisions, provided they do not conflict with these baseline safety rules.
- If project documentation is missing, unclear, or contradictory, inspect the existing implementation and ask a focused question when the uncertainty materially affects the solution.
- Do not invent a system design merely to fit a generic recommendation in these files.

## 2. Change Discipline

- Make the smallest coherent change that satisfies the task.
- Prefer established project patterns and existing utilities over introducing parallel implementations.
- Avoid unrelated refactors, unnecessary dependencies, and broad formatting changes.
- Do not overwrite user work, discard changes, reset branches, or run destructive commands without explicit authorization.
- Keep comments useful and accurate; do not add comments that merely restate the code.
- Never claim a check succeeded unless it was actually run and its result was examined.

## 3. Frontend and Backend Guidance

- For frontend or browser-facing work, read `docs/frontend.md`.
- For backend, data-storage, or server-side work, read `docs/backend.md`.
- For work crossing boundaries (most Inertia features do), read both.
- These files define general engineering and security principles. Concrete choices come from `docs/prd-backend.md` and `docs/system-design/`.

## 4. Security Baseline

- Treat user input, external service responses, uploaded files, tool output, and other external data as untrusted.
- Keep credentials and secrets out of source control, browser-facing code, logs, and client-visible errors.
- Enforce authentication, authorization, and data-access rules at the trusted boundary, not solely in the UI.
- Do not disable security controls or weaken validation just to make a task pass.
- Use least privilege and safe defaults appropriate to the project's threat model.
- Never use real resident data (NIK, No. KK, names, phone numbers) in seeders, fixtures, tests, screenshots, or examples. Use obviously fake data.

## 5. Toolchain and Lockfiles

| Area | Tool | Lockfile |
|---|---|---|
| PHP dependencies | Composer | `composer.lock` |
| Frontend assets (Vite, Vue, TypeScript) | Bun | `bun.lock` |
| Optional host development shell | Nix Flakes (`nixpkgs`) | `flake.lock` |
| Runtime target | PHP 8.4, PostgreSQL 17 (same in CI, on the VPS, and on the dev server) | — |

- The optional Nix shell pins host tools only; application dependencies still come from `composer.lock` and `bun.lock`. Activate with `direnv allow` or `nix develop` (flakes enabled).
- Install dependencies only from the lockfiles: `composer install` and `bun install --frozen-lockfile`.
- Do not run `composer require/remove/update`, `bun add/remove/update`, or a plain `bun install`, and do not edit `composer.lock` or `bun.lock`, unless the user explicitly asks for a dependency change. The planned package list is in `docs/system-design/README.md` §4; it is a plan, not permission to install.
- If a lockfile install fails, stop and report the error instead of regenerating the lockfile.
- Do not use npm, yarn, or pnpm, and do not commit `package-lock.json`.
- Tests that touch the database must run against PostgreSQL, not SQLite: partial unique indexes, CHECK constraints, and triggers are part of the business rules.
- The local machine may have a different PHP version than 8.4. If a command fails because of the PHP version, report it; do not work around it by changing `config.platform` or the version constraints.

## 6. Verification and Final Report

- Choose checks based on the project's actual tooling and the scope of the change.
- Add or update tests for meaningful behavior changes when suitable test infrastructure exists.
- Review the final diff for accidental changes, unrelated edits, exposed secrets, and temporary debugging code.
- If checks cannot be run, say which ones were skipped and why.

At completion, briefly report:
- What changed and why.
- Which important files changed.
- Which checks were actually run and their results.
- Any unresolved risks, assumptions, or follow-up work.

## 7. Working in This Repository

### 7.1 Where things are decided

Read in this order. A later document never overrides an earlier one silently; if two disagree, stop and ask.

1. `docs/decisions.md` — dated decision log. The newest entry wins.
2. `docs/prd-backend.md` — requirements with IDs (`FR-*`, `NFR-*`), acceptance criteria, WBS codes, and iteration. Business rules, data, and permissions are decided here.
3. `docs/system-design/` — how it is built: data model, authorization matrix, workflows, security, integrations, routes, operations. `pages.md` is the FE/BE contract for every Inertia page (props, forms, `can.*` flags).
4. `docs/prd-frontend.md` — screens, navigation, shared components, status labels, and UI rules. It never overrides backend rules.
5. `docs/tickets/` — backend tickets (`be/BE-xx-*.md`, board `be/PROGRESS.md`) and frontend tickets (`fe/FE-xx-*.md`, board `fe/PROGRESS.md`). Pick work from here.
6. `docs/backend.md` and `docs/frontend.md` — general engineering principles.

The source charter (`docs/Project Charter & WBS ... .pdf`) is background. Where it conflicts with the documents above, the documents above win, because they record decisions made after the charter.

### 7.2 How to take a task

- Follow the ticket workflow in `docs/tickets/README.md`: take the top ticket under "Berikutnya" in `docs/tickets/be/PROGRESS.md` or `docs/tickets/fe/PROGRESS.md` whose dependencies are met (or the ticket the user names), set it to `doing`, and keep the ticket file and its `PROGRESS.md` in sync in the same change.
- Work on one ticket at a time (one ticket per thread, unless tickets are continuous or explicitly worked on together such as `BE-02` and `BE-03`) and name its ID (for example `BE-04`) and the `FR-*` IDs it covers in the commit message or PR description.
- Whenever a task needs an action that explicitly requires user permission under these rules (such as installing/changing Composer or Bun dependencies, running destructive commands, or moving a ticket to `done`), ask the user first whether they permit it instead of silently bypassing or working around it.
- Keep the ticket's "Log kerja" current. If you stop before finishing, write where you stopped and the next step so another session can continue.
- When you finish, fill in "Hasil", tick only verified criteria, and set the status to `review`. Only the user moves a ticket to `done`.
- Problems found in a `done` ticket go to "Perbaikan dari tiket yang sudah selesai" in `PROGRESS.md` (or a `FIX-xx` ticket when large), not into an unrelated ticket.
- Before coding, read the sections of `data-model.md`, `authorization.md`, and `workflows.md` that the task touches.
- If the task needs a decision that no document covers, do not invent one. Ask, or implement the narrowest safe behavior and list it as an assumption in the final report.
- When a decision changes, update the affected design document and add a dated entry to `docs/decisions.md` in the same change.
- FE/BE boundary: a BE item that adds or changes a page writes its contract in `docs/system-design/pages.md` and covers it with a Pest `assertInertia` test. An FE item builds only from that contract; it never computes business values (arrears, balances, next status) or derives permissions from roles. Buttons follow the `can.*` flags. If the FE needs more data, change the contract first.

### 7.3 Code conventions (summary of `docs/system-design/README.md`)

- Business rules live in `app/Domain/<Module>/Actions` and `Services`. Controllers only authorize, call one Action, and return `Inertia::render` or a redirect.
- Every mutating route has a FormRequest and a Policy check. Records owned by another KK return 404, not 403.
- Tables and columns are English `snake_case`. Enum values and UI text are Indonesian (`diajukan`, `perlu_perbaikan`). Validation and error messages are Indonesian.
- Money is `bigint` rupiah. Months are a `date` on the 1st. Timestamps are `timestamptz`, displayed in `Asia/Makassar`.
- Population and finance data are never deleted: use status, void, and the audit log. `audit_logs` and `cash_entries` are append-only.
- NIK and No. KK go through the `EncryptedWithBlindIndex` cast only, and are masked by default in responses.
- Each Action that changes data writes an audit log entry in the same transaction.

### 7.4 Commands

Valid since `BE-03`. Update this list when they change.

| Purpose | Command |
|---|---|
| Install | `composer install` and `bun install --frozen-lockfile` |
| Optional pinned host toolchain | `direnv allow` or `nix develop` (flakes enabled; tool versions pinned by `flake.lock`) |
| Dev server | `composer run dev` (needs `.env`; on this workstation PostgreSQL runs on the infra server, credentials in `~/.config/nusawarga/db.env`) |
| Tests | `php artisan test` (Pest; runs on `nusawarga_test` through the `pgsql_migrate` connection). New tests use Pest syntax; `tests/Pest.php` applies `RefreshDatabase` in `tests/Feature` |
| Migrations | `php artisan migrate --database=pgsql_migrate` (never with the runtime `nusawarga_app` user, which has no DDL rights) |
| Static analysis | `vendor/bin/phpstan analyse` |
| PHP formatting | `vendor/bin/pint --test` (check), `vendor/bin/pint` (fix only files you changed) |
| Frontend lint/format | `bun run check` (check), `bun run check:fix` (fix). Markdown is excluded from this formatter |
| Frontend type check and build | `bun run types:check`, `bun run build` |
| Regenerate route helpers | `php artisan wayfinder:generate --with-form` (also runs during the Vite build) |
| Local stack | `docker compose up -d` (needs `.env` with `DB_SUPERUSER_PASSWORD`); migrate with `docker compose exec app php artisan migrate --database=pgsql_migrate`; rebuild after code changes with `docker compose up -d --build`. On this workstation Docker is rootless: set `APP_PORT` (and `FORWARD_DB_PORT` if 5432 is taken) to a port ≥ 1024, and run the stack from a separate checkout so the dev-server `.env` is not overwritten |

### 7.5 Definition of done

- Acceptance criteria in the PRD for the covered `FR-*` IDs are met.
- Feature tests cover the success path, validation failures, and every role in the authorization matrix that must be allowed or denied.
- Pint, Larastan, the test suite, and the frontend build pass, or the report says which were skipped and why.
- For pages: the contract in `pages.md` matches the code, the page works at 360 px and 1280 px wide, and `bunx vue-tsc --noEmit` passes.
- Affected documents, `.env.example`, the ticket file, and the corresponding `PROGRESS.md` (`docs/tickets/be/PROGRESS.md` or `docs/tickets/fe/PROGRESS.md`) are updated.
