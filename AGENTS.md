# AGENTS.md — Workvia Project Instructions for AI Coding Agents

## 1. Project Context

- **Project:** Workvia — Website quản lý phòng ban và quy trình nội bộ doanh nghiệp.
- **Repository:** `D:\Project\department_management` (`https://github.com/minhphuong2701/department_management`)
- **Team & Duration:** 5 members (TV1–TV5), 6-week academic project.
- **Stack:** PHP 8.4, Laravel 13.x (Fullstack Modular Monolith), MySQL 8.x (`utf8mb4_unicode_ci`), Blade SSR, Vite 7, PHPUnit 12, Tabler + Bootstrap 5 (UI phase).
- **Environment Notes (Windows 11 / PowerShell):** Use `npm.cmd` instead of `npm` (do not lower system ExecutionPolicy). Do not modify existing MySQL server settings or unrelated databases.

---

## 2. Mandatory Reading Before Implementation

Before writing or modifying feature code, read the relevant sections of:

1. `srs/srs.pdf` — Official Functional Requirements (`FR-*`), Business Rules (`BR-*`), Non-Functional Requirements (`NFR-*`), Actors, and Out-of-Scope items.
2. `srs/sdd.pdf` — Official Architecture, Database Design (17 tables), State Transitions, Security, and Testing Strategy.
3. `srs/diagram.md` — Official Diagrams reference.
4. `docs/ARCHITECTURE.md` — Folder structure, layers, and implementation status.
5. `docs/CODING_CONVENTIONS.md` — PSR-12, Laravel conventions, naming, and security checklist.
6. `docs/GIT_WORKFLOW.md` — Branching, commit messages, and PR rules.
7. `docs/MODULE_OWNERSHIP.md` — Module boundaries and shared file coordination.

---

## 3. Development Rules

- **Strict Source of Truth:** Follow SRS for business logic, SDD for technical design, and ERD for schema. Never invent features outside SRS (no public registration, no leave/request forms `FR-32–38`, no internal mailbox `FR-52–54`/`FR-61–67`).
- **Database Integrity:** Never alter ERD schema arbitrarily. Keep `users` and `employees` separate (`1:0..1`). Authenticate with `username`, not `email`. Never physically delete records with business history (`BR-09`).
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

- **TV1 (Foundation):** Setup, Auth, Authorization, Accounts, Sessions, Shared Layout/Components, Shared Excel Utility, Audit Logs (`roles`, `users`, `audit_logs`).
- **TV2 (Organization & Dashboard):** Departments, Positions, Employees, Manager Appointment, Dashboard & Statistics (`departments`, `employees`, `positions`).
- **TV3 (Department Tasks):** Director Assignment, Mandatory Manager Acceptance, Progress, Reports, Director Confirmation (`department_tasks`, `department_task_reports`, `task_histories`).
- **TV4 (Individual Tasks):** Task Assignment, Execution, Submission Versions, Manager Review, Private Attachments (`tasks`, `task_submissions`, `task_attachments`).
- **TV5 (Meetings & Notifications):** Meetings, Invitations/RSVP, Notifications, Announcements, Hourly Deadline Scheduler (`meetings`, `meeting_participants`, `notifications`, `announcements`, `deadline_reminders`).

---

## 6. Definition of Done

A task is done only when:

- [ ] Matches SRS requirements (`FR-*`, `BR-*`, `NFR-*`) and SDD/ERD design.
- [ ] Both Backend and Frontend are implemented (when applicable to the task).
- [ ] Server-side validation (Form Request) and authorization (Policy + Query Scope) are enforced.
- [ ] Edge cases and error states are handled cleanly without leaking sensitive data.
- [ ] Relevant PHPUnit tests and frontend build (`npm.cmd run build`) pass without breaking existing features.
- [ ] No secrets or ignored artifacts are staged; docs updated if architecture/config changed.
