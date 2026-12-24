# AGENTS.md — Workvia Project Instructions for AI Coding Agents

## 1. Project Context

- **Project:** Workvia — Website quản lý phòng ban và quy trình nội bộ doanh nghiệp.
- **Repository:** `D:\Project\department_management` (`https://github.com/minhphuong2701/department_management`)
- **Team & Duration:** 6 members (TV1–TV6), 6-week academic project.
- **Stack:** PHP 8.4, Laravel 13.x (Fullstack Modular Monolith), MySQL 8.x (`utf8mb4_unicode_ci`), Blade SSR, Vite 7, PHPUnit 12, Tabler + Bootstrap 5 (UI phase).
- **Environment Notes (Windows 11 / PowerShell):** Use `npm.cmd` instead of `npm` (do not lower system ExecutionPolicy). Do not modify existing MySQL server settings or unrelated databases.

---

## 2. Mandatory Reading Before Implementation

Before writing or modifying feature code, read the relevant sections of:

1. `srs/srs.pdf` — Official Functional Requirements (`FR-*`), Business Rules (`BR-*`), Non-Functional Requirements (`NFR-*`), Actors, Acceptance Criteria (`AC-*`), and Out-of-Scope items (v2.1).
2. `srs/sdd.pdf` — Official Architecture, Database Design (17 tables), State Transitions, Security, and Testing Strategy (v2.0).
3. `srs/diagram.drawio.html` — Official UML & ERD Diagrams (44 pages: UC, SD, AD, CD, ERD00–ERD04 v2.1).
4. `docs/ARCHITECTURE.md` — Folder structure, layers, timezone policy, and implementation status.
5. `docs/CODING_CONVENTIONS.md` — PSR-12, Laravel conventions, naming, and security checklist.
6. `docs/GIT_WORKFLOW.md` — Branching, commit messages, and PR rules.
7. `docs/MODULE_OWNERSHIP.md` — Module boundaries and shared file coordination.
8. `docs/DATABASE_MIGRATION_PLAN.md` — 17-table ERD schema, migration dependency order, constraints, and Prompt 04 readiness.
9. `docs/CODEGRAPH.md` — Local CodeGraph CLI & Antigravity MCP usage guide.

---

## 3. Development Rules

- **Strict Source of Truth:** Follow SRS for business logic, SDD for technical design, and ERD for schema. Never invent features outside SRS (no public registration, no leave/request forms `FR-32–38`, no internal mailbox `FR-52–54`/`FR-61–67`).
- **Database Integrity:** Never alter ERD schema arbitrarily. Keep `users` and `employees` separate (`1:0..1`: `MANAGER`/`EMPLOYEE` must have an employee profile; `ADMIN`/`DIRECTOR` may omit one per SRS 2.1 `FR-04`/`BR-01`). Authenticate with `username`, not `email`. Store timestamps in UTC (`APP_TIMEZONE=UTC`, `DB_TIMEZONE=+00:00`) and display in `Asia/Ho_Chi_Minh`. Never physically delete records with business history (`BR-09`).
- **Module Boundaries:** Only edit files within the assigned member's module unless explicitly approved. Never overwrite uncommitted user work or modify `srs/`.
- **Dependencies & Secrets:** Never add/upgrade dependencies or modify `composer.lock`/`package-lock.json` without approval. Never commit `.env`, passwords, tokens, `vendor/`, `node_modules/`, or `public/build/`.
- **Git Safety:** Never run `git reset --hard`, `git clean -fd`, `git push --force`, or push/merge/create PRs unless explicitly instructed.
- **Verification & Traceability:** Cite exact `FR-*`, `BR-*`, and `NFR-*` codes when implementing features. Run relevant tests after changes and report results honestly (never mark untested items as PASS).

---

## 4. Architecture Rules

- **Controller:** Thin HTTP orchestration only; call Form Request, Policy, and Service.
- **Form Request:** All input validation and Vietnamese error messages.
- **Service:** Business rules, explicit state transitions, `DB::transaction()` + `lockForUpdate()`, and synchronous `NotificationService` calls in the same transaction (`NFR-11`). No unnecessary `BaseService` or Generic Repository.
- **Model:** Eloquent relationships, Enum casts, `$fillable`, and role/department query scopes.
- **Policy:** Mandatory backend authorization per role, department, and record ownership (`NFR-02`); `ADMIN` does not bypass business approvals (`BR-02`).
- **Middleware:** Authentication, `is_active`, `must_change_password`, and `session_version` checks.
- **Blade:** Reuse shared layouts/components; no DB queries in views; never rely on hiding UI buttons as authorization.

---

## 5. Team Ownership Summary

- **TV1 (Auth & System Foundation):** Setup, Auth, Authorization, Accounts, Sessions, Shared Layout/Components, Shared Excel Utility, Audit Logs (`roles`, `users`, `audit_logs`).
- **TV2 (Organization & Dashboard):** Departments, Positions, Employees, Manager Appointment, Dashboard & Statistics (`departments`, `positions`, `employees`).
- **TV3 (Department Tasks):** Director Assignment, Mandatory Manager Acceptance, Progress, Reports, Director Confirmation (`department_tasks`, `department_task_reports`, `task_histories`).
- **TV4 (Individual Tasks):** Task Assignment, Execution, Submission Versions, Manager Review, Private Attachments (`tasks`, `task_submissions`, `task_attachments`).
- **TV5 (Meetings & Announcements):** Meetings, Meeting Participants, RSVP, Company & Department Announcements (`meetings`, `meeting_participants`, `announcements`).
- **TV6 (Notifications & Deadline Reminders):** Personal Notifications, Notification Bell, Unread Counter, Deadline Reminders, Hourly Scheduler (`notifications`, `deadline_reminders`).

---

## 6. CodeGraph Usage Policy

1. Read relevant business/design documentation (`srs/`, `docs/`) before writing code.
2. Check CodeGraph index status (`codegraph status`) before analyzing multi-file changes.
3. Use CodeGraph (`codegraph_explore` MCP tool or `codegraph` CLI) for feature implementation, bug fixing, refactoring, database migration changes, shared component changes, authentication/authorization changes, cross-module changes, and code review.
4. Search for existing classes, methods, or logic before creating new components to avoid duplication.
5. Run impact analysis (`codegraph impact` / `codegraph_explore`) before renaming classes/methods, changing public method signatures, altering database columns or Eloquent relationships, deleting files, or editing shared components.
6. Inspect callers, callees, and dependencies when supported by the installed CodeGraph version.
7. Always verify critical findings by reading actual source code directly.
8. Run `codegraph sync` after significant code changes if the index is not automatically updated.
9. Run relevant PHPUnit tests and frontend builds after edits.
10. Never delete code solely because CodeGraph reports no references (Laravel uses dynamic resolution, Facades, Blade components, and container bindings).
11. Never treat CodeGraph as the source of truth for business rules (SRS/SDD/ERD govern business requirements).
12. If CodeGraph is unavailable, fall back to direct source inspection/search and note the limitation honestly.
13. Never let missing CodeGraph block teammates from running the application or tests.
14. Never commit `.codegraph/` local index, SQLite cache, or personal MCP configuration.

---

## 7. Definition of Done

A task is done only when:

- [ ] Matches SRS requirements (`FR-*`, `BR-*`, `NFR-*`) and SDD/ERD design.
- [ ] Both Backend and Frontend are implemented (when applicable to the task).
- [ ] Server-side validation (Form Request) and authorization (Policy + Query Scope) are enforced.
- [ ] Edge cases and error states are handled cleanly without leaking sensitive data.
- [ ] Relevant PHPUnit tests and frontend build (`npm.cmd run build`) pass without breaking existing features.
- [ ] No secrets or ignored artifacts are staged; docs updated if architecture/config changed.
