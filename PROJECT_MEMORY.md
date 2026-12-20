# Project Memory — EduCore School Management System

**Last Verified:** 2026-12-20 (Asia/Dhaka)  
**Stack:** Laravel 13.48 (`PHP 8.4`) · SQLite (dev) / MySQL 8 (prod) · Tailwind CSS 4 · Alpine.js · Vite 8  
**Origin:** 100% freshly rewritten original codebase inspired by the best concepts documented in `idea.md` (zero copied repo code).

---

## Roles & Dedicated Portals (`App\Enums\UserRole`)
1. `super_admin` → `/superadmin` (System overview, Users & Roles toggle/create, Append-only Audit Trail, Settings, plus Admin access)
2. `admin` → `/admin` (Admissions approve/reject, Students, Academics & Staff, Attendance, Timetable, Exams/Approval/Publish, Fees, Library, Notices/Inbox)
3. `teacher` → `/teacher` (Dashboard, Assigned Timetable, Section-scoped Attendance, Subject-scoped Marks Entry — Draft/Submit, cannot self-approve or edit approved marks)
4. `student` → `/student` (Dashboard, Routine, Attendance summary, Latest GPA & Rank, Invoices & Receipts, Printable ID Card)
5. `parent` → `/parent` (Linked children overview, Attendance, Results, Fee dues, ID Card)
6. `accountant` → `/accountant` (Fee ledger, Bulk monthly invoice generation, `Cash`/`bKash`/`Nagad`/`Bank` collection, Receipts)
7. `librarian` → `/librarian` (Books catalog, Issue/Return with `lockForUpdate()` stock safety & late fines)

## Security & Precision Invariants
- `EnsureUserRole` middleware checks authenticated + `is_active` + strict role allowlist (`403`).
- Single unified `/login` portal (legacy `/staff/login` & `/portal/login` redirect to `/login`): all roles sign in with User ID (`superadmin`, `admin`, `T1001`, `ACC1001`, `LIB1001`, `2600001`), while **Parents** can sign in with their **Phone Number** (`01711000001`). Password inputs include reusable `<x-password-input>` show/hide eye toggle. - Self-registration at `/register` supports `student`, `parent`, `teacher`, `accountant`, `librarian` (never `admin`/`super_admin`), requires **no email**, asks **Phone Number** for Parents and **User ID** for all other roles, enforces **Math Verification**, and creates **pending (`is_active = false`)** accounts requiring Super Admin approval in `/superadmin/users`. Throttled (`5 attempts / 60s` per `login|ip`) + server-side session **Math Challenge** (`MathChallengeService`: `+`/`-` both 2-digit `10–50`, `*`/`/` 1st 2-digit `10–50` & 2nd 1-digit `2–9` with exact integer division; single-use, no manual refresh button, generates fresh question on page reload).
- Money columns are `decimal(12,2)`; `FeeLedgerService` uses `bcmath` + `DB::transaction()` + `lockForUpdate()`.
- Receipt & student routes enforce ownership (`student` sees own, `parent` sees linked children).
- `SchoolDemoSeeder` only runs when `! app()->isProduction()`.

## Local Demo Accounts (Dev Only — Unified `/login`, Password: `password`)
- IDs: `superadmin`, `admin`, `T1001`, `T1002`, `ACC1001`, `LIB1001`, `2600001` (Student)
- Parent Phone Number: `01711000001` (or ID `P1001`)

## Next Planned Modules
- PDF export (`mpdf/mpdf` for Bangla Unicode receipts, ID cards, report cards) + Excel export (`phpoffice/phpspreadsheet`)
- Staff Attendance, Leave Requests & Monthly Payroll
- Bulk Student Promotion Evaluation & Alumni archive
- Document / TC / Testimonial request workflow
- Optional 2FA & SMS/WhatsApp absent/fee due reminders
- MySQL 8 production verification & cPanel deployment guide
