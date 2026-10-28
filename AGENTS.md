# AGENTS.md — TemuKampus

You are working on **TemuKampus**: a Laravel web platform where Universitas Mercu Buana (UMB) students discover campus events and register for them. Student organizations (ormawa, UKM, UKK) publish events and verify payments manually. It is a university course project (Pemrograman Web Enterprise, Laravel is mandatory) AND is meant to be production-grade.

## Source of truth (read before coding)
1. `docs/01-PRD.md` — what to build, business rules (BR-xx), requirements (FR-xx)
2. `docs/02-ARCHITECTURE.md` — ERD, state machines, algorithms, routes, policies
3. `docs/03-IMPLEMENTATION-PLAN.md` — phases and sub-steps; work on ONE sub-step at a time
4. `docs/04-DESIGN.md` — UI design system
5. `docs/05-FEATURE-SPECS-A.md` / `-B.md` — per-feature fields, validation, DB effects, edge cases (F-xx). Includes PRD errata that WIN over PRD v1.0 text
6. `docs/06-DB-RULES-AND-EDGE-CASES.md` — table rules, invariants, seed spec, edge-case catalog (E-xx)
7. `docs/07-MESSAGES-AND-EMAILS.md` — every user-facing string, label, email; put texts in `lang/id`
8. `docs/08-PROGRESS-TRACKER.md` — update the row of your sub-step in the same PR
9. `CONTRIBUTING.md` — Git rules (below)
10. `docs/09-DEV-WORKFLOW-DATABASE.md` — local DB per laptop, sync scripts, schema-change rules
12. `docs/11-PROMPT-KICKOFF.md` — session prompts and agent safety settings
11. `docs/10-KESIAPAN-PRODUKSI-DAN-DATA.md` and `docs/data-templates/` — reference data (faculties, study programs, organizations) is seeded from CSV in `database/seeders/data/`; never hard-code it

If code and docs disagree, stop and ask. Never silently change docs, schema, or business rules.

## Stack (do not swap without approval)
PHP 8.5 (MUST be 8.5.12 or newer: patched for the critical Oct 2026 CVE-2026-109618/-109619; never run anything older than 8.4.27), Laravel 13.x, MySQL 8, Laravel Fortify (headless auth with our own Blade views), Blade + Tailwind CSS v4 + Alpine.js via Vite, Pest 5 (requires PHP 8.4+; PHPUnit 13 underneath), Pint, Larastan.
Livewire 4 is allowed ONLY for the components listed in the plan (after UTS). Do NOT use Filament, Inertia, React/Vue, Breeze/Jetstream (deprecated), or Flux UI.
Verify every Laravel 13 / package API with the Laravel Boost docs tool or official docs before using it. Never guess an API from memory.

## Environment (Windows + Laragon, not XAMPP)
- Project: `C:\laragon\www\temukampus`, URL `http://temukampus.test`
- Laragon's PHP, Composer, Node, Git must be on PATH. DB: each developer has a LOCAL MySQL, database `temukampus` (user `root`, empty password, dev only) and a separate `temukampus_test` for tests. Never share one DB across laptops; never connect a laptop to staging/production.
- After pulling: `scripts\sync.ps1`. Rebuild local DB: `scripts\fresh.ps1`. Schema changes ONLY via migrations (never by hand in HeidiSQL). `migrate:fresh`/`db:wipe`/`rollback` only when `APP_ENV=local`.
- Dev: `npm run dev`, `php artisan queue:listen --tries=1`, `php artisan pail`
- Quality: `vendor\bin\pint`, `vendor\bin\phpstan analyse`, `php artisan test`
- Write cross-platform code (forward slashes, `DIRECTORY_SEPARATOR` where needed). Commands in docs must work in PowerShell.

## Domain essentials
- Roles: `user`, `admin` (panitia), `superadmin` — enum `App\Enums\Role`. Never mass-assignable. Changed only by `ApproveOrganizerApplication` or superadmin tools.
- Events belong to an Organization (not a user). An admin manages events of organizations where they are a member (`organization_members`).
- NIM = 11-digit string. Digits 1-3 = study program code, digits 4-5 = cohort year (20 + YY). `415` = Teknik Informatika, `418` = Sistem Informasi. Parsed by `App\Support\Nim`. This is SOFT verification (format only); the door check by committee is the hard verification.
- Registration statuses: `pending_verification`, `needs_revision`, `confirmed`, `rejected`, `cancelled`. Quota counts pending_verification + needs_revision + confirmed. `rejected` is final for that event.
- Payment is MANUAL: the participant uploads proof together with the registration; organizers verify it. No payment gateway. Money is an unsigned integer in rupiah.
- The WhatsApp group link and online meeting URL are visible only to `confirmed` registrants.
- Eligibility: audience `public` | `umb_only` | `restricted` (faculty/prodi lists with OR semantics, then cohort range with AND). See PRD BR-04.

## Architecture rules
- Thin controllers. Validation in FormRequest classes. Business logic in single-purpose Action classes (`app/Actions/...`). The registration flow MUST run inside `DB::transaction` with the event row locked (`lockForUpdate`).
- Statuses, roles, types = backed PHP Enums with model casts. No magic strings.
- Authorization through Policies (`EventPolicy`, `RegistrationPolicy`, `OrganizationPolicy`, ...) and `authorize()`. Hidden buttons are not security.
- Query logic in Eloquent scopes (`published`, `upcoming`, `eligibleFor`, quota counting). Prevent N+1: eager load, and `Model::preventLazyLoading(! app()->isProduction())`.
- Files: payment proofs go to the PRIVATE disk and are served only through an authorized controller route. Posters/logos go to the public disk. Validate real mime type and size (proof <= 4 MB, poster <= 3 MB), store with random file names.
- Database: foreign keys, indexes, `unique(event_id, user_id)` on registrations. After ERD sign-off (plan step 1.3) never edit a merged migration; add a new one.
- Timezone `Asia/Jakarta`, locale `id`. All user-facing text is Indonesian (casual but polite). Code and comments are English.
- Slow work (emails, file cleanup) goes to queued jobs/notifications.
- Secrets only in `.env`. Keep `.env.example` current.

## UI rules
- Follow `docs/04-DESIGN.md` strictly. Tokens live in `resources/css/app.css` (`@theme`); reusable pieces are Blade components in `resources/views/components`.
- No hard-coded hex values in views. No default-Tailwind look, no purple gradients, no emoji as UI icons (one icon set only: Lucide via `<x-icon>`), no identical rounded cards everywhere, no ALL-CAPS eyebrow labels, no auto-appended arrows.
- Mobile-first: event links are opened from WhatsApp on phones. Every page needs loading, empty and error states, visible keyboard focus, and AA contrast.

## Laravel Boost (agent context)
- Run `php artisan boost:install` once per laptop after clone. It writes `.agents/skills/` + `.agents/mcp_config.json` (both git-ignored) and reads the committed `boost.json`.
- `boost.json` keeps **guidelines off on purpose**: the generated Boost guidelines block is ~8.5k chars and would push this file past the 12.000-char Antigravity limit. Laravel conventions come from the `.agents/skills/` skills on demand instead.
- Set `BOOST_PHP_EXECUTABLE_PATH` in `.env` to the absolute PHP 8.5.12 binary, otherwise the MCP server runs the older `php` found on PATH.
- Never let a tool overwrite the TemuKampus rules below: Boost only rewrites its own `<laravel-boost-guidelines>` block, and we do not install that block.

## Git rules (see CONTRIBUTING.md)
- **Yoga (maintainer) works directly on `main`**: implement the sub-step, commit with a conventional message, and push to `main` in the same turn. The agent working on Yoga's behalf runs the `git commit` **and** `git push` commands; Yoga no longer pushes by hand.
- **Haikal and Lukman never commit or push to `main`.** They work on `feat|fix|docs|test|chore/<owner>/<step>-<slug>` (owner = haikal | lukman) and open a PR. An agent acting for them must stay on that branch and must **not** run `git push` — only Yoga merges.
- Never `git push --force` or rewrite history on `main`; fix a bad commit with `git revert`.
- Never edit another person's branch or files outside your sub-step. Never create a migration unless your sub-step is a migration step (one person at a time). After tag `erd-v1`, never edit a merged migration.

## Workflow for every task
1. State which plan step you are doing (e.g. "8.3") and list the files you will touch.
2. Implement only that step. No unrelated refactors. No new dependency without asking.
3. Write or update Pest tests. Every business rule you touch needs a feature test.
4. Run pint, phpstan, tests. Fix failures before reporting.
5. Report: what changed, how to verify manually (URL + steps), what you are unsure about.
6. Small conventional commits: `feat:`, `fix:`, `docs:`, `test:`, `refactor:`, `chore:`.
7. When several agents run in parallel, each works on its own branch and never edits another agent's files. Only ONE person/agent creates migrations at a time.

## Environment bootstrap (Phase 0 only)
You MAY help install or update local tools (e.g. PHP for Laragon) ONLY with the human's explicit approval of each command, using `scripts\install-php-laragon.ps1` for PHP. Official sources over HTTPS only (windows.php.net, getcomposer.org, nodejs.org, packagist.org, npmjs.com); verify SHA256; never disable antivirus/firewall, never edit PATH/registry/Laragon config, never request Administrator rights unless the human asks. The human selects the active PHP in the Laragon menu.

## Never
- Never commit `.env`, `storage/` uploads, or real student data. Seeders use fake data (Faker `id_ID`).
- Never expose payment proofs, phone numbers, or NIM publicly. Organizers see registrants of their own events only.
- Never trust client input for price, status, role, quota, or ownership.
- Never concatenate raw SQL with input. Never output user content with `{!! !!}`; render Markdown with `html_input => 'strip'`.
- Never skip a policy check because "the route is admin only".
- Never invent features outside the PRD. Put ideas in the final report instead.

## Definition of Done
Works on mobile and desktop; policy, validation and tests in place; pint, phpstan and tests green; no N+1 on touched pages; docs updated if behavior changed; manual verification steps written in the PR.
