# YCBN Student Career & Leadership Academy — Management System

A complete, production-ready web-based management system for **Youth Capacity Building Network (YCBN)**, powering the **YCBN Student Career & Leadership Academy** programme.

> *Discover Your Path. Build Your Skills. Lead Your Future.*

Built with **plain HTML5 + CSS3 + Tailwind CSS (CDN) + Vanilla JavaScript + PHP 8 + MySQL 8** — no frameworks, runs on ordinary shared hosting (cPanel etc.).

---

## 1. Feature Overview

| Area | Highlights |
|---|---|
| Public website | Home, About, Academy, Programmes, Membership, Careers, Leadership, Mentorship, Opportunities, Schools, Events, Contact, Register, Login, public certificate verification |
| Registration | Age-aware: under-18 registrants must supply guardian details; guardian consent workflow (pending → approved/declined by the parent) |
| Memberships | Explorer (free) · Academy Member UGX 10,000/mo · Leadership Plus UGX 25,000/mo · Career Direction UGX 50,000 one-off · Holiday Bootcamp UGX 50,000. All prices editable in Settings — never hard-coded |
| Payments | Student submits a mobile-money/bank transaction ID against a generated payment reference (`YCBN-PAY-XXXXXXXX`); finance verifies; a sequential receipt (`YCBN-RCT-NNNNNN`) is issued and the membership activates. Offline payments can be recorded by finance/admin. Printable receipts. **The system instructs students to never pay into personal accounts** |
| Student dashboard | DISCOVER → DEVELOP → LEAD level stepper driven by points thresholds (configurable), onboarding checklist, upcoming events/sessions/challenges |
| Career discovery | Searchable career categories & profiles |
| Baseline assessment | Questionnaire with weighted scoring per career category; results presented **as guidance, not a definitive determination of a student's future career**, with a mandatory disclaimer. Retake allowed only after a configurable period (default 90 days) |
| Leadership academy | Courses → 12 modules → lessons with video, text, downloadable resources, embedded quizzes with pass marks, per-plan access gating |
| Weekly programme | Career Monday, Skills Tuesday, Leadership Wednesday, Mentorship Thursday, Opportunity Friday, Success Saturday, Reflection Sunday |
| Challenges & assignments | Students submit text/file/link evidence; admins review, award points, give feedback |
| Mentorship hub | Verified mentors, group sessions with attendance, follow-up notes. **Safeguarding: minors without approved guardian consent cannot access mentorship** |
| Opportunities hub | Internships, scholarships, competitions, volunteering, jobs — bookmark/interest tracking |
| School ambassadors | 2–5 per school; monthly engagement reports (activities, students reached, needs identified) |
| Events | Registration with capacity/deadline checks, attendance register, meeting links revealed only to registrants |
| Certificates | 4 types, auto-numbered `YCBN-YYYY-NNNNNN`, printable, public verification page with lookup logging, revocation |
| Gamification | Points ledger, 8 badges, privacy-safe leaderboard (first name + last initial only) |
| Alumni | Directory with public/private opt-in |
| Notifications | In-app, per-user, with unread badges; email/SMS via pluggable stubs |
| Admin dashboard | 16 live KPIs from the database + 3 charts (member growth, plan distribution, revenue) |
| Finance dashboard | Totals, monthly revenue chart, category breakdown, CSV export, **Year-1 planning scenario** (clearly labelled "planning scenario, not a guaranteed forecast"; driven by editable settings) |
| Reports | 12 report types with on-screen view, browser print → PDF, and CSV export |
| Safeguarding | Confidential student concern form (anonymous option); reports visible only to super_admin/programme_admin; consent overview |
| Settings | Organisation name/contacts, currency, plan prices, certificate prefix, payment instructions, merchant reference, social links, safeguarding contact, points values, level thresholds, retake period, session timeout, terms/privacy |

## 2. Technology & Architecture

- **PHP 8+** (procedural page controllers + shared includes), **MySQL 8+** (InnoDB, utf8mb4)
- **PDO** with real prepared statements (`EMULATE_PREPARES = false`)
- **Tailwind CSS — vendored locally (100% offline)** — `assets/vendor/tailwind/tailwind.min.js` is the Tailwind 3 engine (the official Play-CDN build, saved locally). The custom `brand` purple palette is configured inline in `includes/head_assets.php`, and the shared component classes (`.card`, `.btn-*`, `.input`, `.label`, `.table-app`, `.progress-*`, `.level-*`) live in that file's `<style type="text/tailwindcss">` block, which is where the engine compiles `@apply`. `assets/css/custom.css` therefore contains **plain CSS only** (an external stylesheet is never processed for `@apply`).
- **Chart.js 4 — vendored locally** — `assets/vendor/chartjs/chart.umd.min.js`; the *only* charting dependency, used on the admin and finance dashboards. Pages inject data via a `window.CHART_DATA` JSON object and `assets/js/charts.js` renders the canvases.
- **Font Awesome 6 — vendored locally** — `assets/vendor/fontawesome/` (CSS + `webfonts/`) for icon glyphs.
- **No internet required** — there are no CDN, Google-Fonts or other remote requests anywhere; the whole front end is served from `assets/vendor/` and works on an offline PC/LAN. See `includes/head_assets.php`.
- **Vanilla JS only** — `assets/js/app.js` (modals, toasts, sidebar, mobile menu, fetch helper, form validation, print buttons), `assets/js/charts.js`
- JSON APIs in `/api/` return the consistent shape `{"success":true,"message":"...","data":{}}` and expect the `X-CSRF-Token` header
- All state-changing forms use POST + CSRF token + PRG (Post/Redirect/Get)

### Folder structure

```
ycbn-academy/
├── index.php, about.php, … contact.php   # public website
├── login.php, logout.php, register.php, register-parent.php
├── verify-certificate.php, receipt.php
├── admin/        # super_admin / programme_admin / finance_officer portal
├── student/      # student portal (+ leaderboard, safeguarding concern form)
├── mentor/  parent/  school/  ambassador/
├── api/          # JSON endpoints (payments, events, lessons, notifications…)
├── assets/       # css, js, images, vendor/ (offline Tailwind, Font Awesome, Chart.js), uploads/
├── config/       # config.php, database.php, db.sample.php (db.php generated)
├── database/     # schema.sql, seed.sql
├── errors/       # 404 / 403 / 500 pages
├── includes/     # auth, csrf, functions, notify, layouts, sidebar menus
└── install/      # web installer (locks itself after success)
```

### Database design (ERD summary)

~40 InnoDB tables. Core relationships:

- `roles` 1—n `users`; `roles` n—n `permissions` via `role_permissions`
- `users` 1—1 `students` / `mentors` / `parents_guardians`; `parents_guardians` n—n `students` via `student_guardians` (carries `consent_status`)
- `schools` 1—n `students`, 1—n `school_ambassadors` 1—n `ambassador_reports`
- `membership_plans` 1—n `memberships` 1—n `membership_payments` 1—1 `payment_receipts`
- `career_categories` 1—n `career_profiles`; `career_assessments` 1—n `assessment_questions` 1—n `assessment_options` (JSON category weights); `assessment_results`/`assessment_answers` per student
- `courses` 1—n `modules` 1—n `lessons` (plan-gated) 1—n `lesson_progress`; `quizzes` → `quiz_questions` → `quiz_options` → `quiz_attempts`
- `leadership_challenges` 1—n `challenge_submissions`; `assignments` 1—n `assignment_submissions`
- `mentors` 1—n `mentorship_groups` n—n students; `mentor_sessions` 1—n `session_attendance`
- `opportunities` 1—n `opportunity_bookmarks`; `events` 1—n `event_registrations`/`event_attendance`
- `certificates` (+ `certificate_verifications` log); `points` ledger feeding `students.points_total`; `badges` n—n `student_badges`
- System: `system_settings` (key/value), `notifications`, `announcements`, `safeguarding_reports`, `audit_logs`, `login_attempts`

Full DDL with PKs, FKs, unique constraints and indexes: `database/schema.sql`.

## 3. Installation (shared hosting)

### Option A — web installer (recommended)

1. Upload the whole folder to your hosting (e.g. into `public_html/`).
2. In cPanel → MySQL Databases, create an **empty** database and a user with all privileges on it.
3. Make `config/` and `assets/uploads/` writable (755 is usually enough).
4. Open `https://your-domain/install/` and follow the 4 steps:
   requirements check → database credentials (schema + demo data imported automatically) → create the real admin account → done.
5. The installer writes `config/db.php` and locks itself (`install/install.lock`). Delete the `install/` folder afterwards for extra safety.

### Option B — manual

1. Copy `config/db.sample.php` to `config/db.php` and fill in your credentials.
2. Import `database/schema.sql` then `database/seed.sql` into your database (phpMyAdmin → Import).
3. Log in as `admin@ycbn.test` / `password` and **immediately change the password** and email.

### Demo accounts (all passwords: `password`)

| Role | Email |
|---|---|
| Super Admin | admin@ycbn.test *(replaced by installer)* |
| Programme Admin | programme@ycbn.test |
| Finance Officer | finance@ycbn.test |
| Mentor | mentor@ycbn.test |
| School Admin | school@ycbn.test |
| Student | student@ycbn.test |
| Parent | parent@ycbn.test |

**Remove or secure all demo accounts before going live.** Demo content (student, school, payments, certificate `YCBN-2026-000001`, etc.) is clearly marked in `database/seed.sql`.

## 4. Security & Privacy

- `password_hash()` / `password_verify()` — never plain-text passwords
- **Accessibility**: every form control has an associated label (`for`/`id` pairs, implicit wrapping, or `fieldset`/`legend` for groups); skip-to-content link on every page; visible `:focus-visible` rings; `role="status"`/`aria-live="polite"` on flash messages and `role="alert"` on form errors; `prefers-reduced-motion` respected
- PDO prepared statements everywhere; all output escaped via `e()` (htmlspecialchars)
- CSRF tokens on every form (synchroniser token, `hash_equals` check) and `X-CSRF-Token` for APIs
- Login throttling: 5 failed attempts per email+IP → 15-minute lockout (`login_attempts`)
- Idle session timeout (configurable, default 30 min), `session_regenerate_id()` on login, hardened cookie flags (HttpOnly, SameSite=Lax, Secure on HTTPS)
- Upload validation: size, extension whitelist and MIME (finfo) checks; randomised filenames; PHP execution blocked in `assets/uploads/`
- Full audit log of sensitive actions (`audit_logs`)
- Generic error pages — database credentials and server errors are never shown to users
- **Privacy**: student emails/phones, guardian data, private mentor communications and assessment details are never publicly exposed; the leaderboard shows first name + last initial only; the public certificate verification page reveals only name, certificate type and issue date
- **Safeguarding**: minors (under 18) require guardian consent before mentorship access; a confidential concern form (anonymous option) feeds a triage queue visible only to super_admin/programme_admin

## 5. Payments policy

The system **never collects money itself**. Students pay via the official channels shown on-screen (editable in Settings → payment instructions / merchant reference), then submit their transaction ID. Finance staff verify and the system issues a numbered receipt. The instruction *"never pay into personal accounts"* is shown on every payment screen and receipt.

## 6. Configuration

Almost everything is editable in **Admin → Settings** (stored in `system_settings`): organisation identity, contacts, currency symbol, plan prices, points values, level thresholds, assessment retake period, certificate prefix, session timeout, social links, safeguarding contact, terms & privacy text, and the revenue **planning scenario** assumptions (clearly labelled as a planning scenario, not a forecast).

### Organisation information (verified against ycbn.org)

Defaults ship in `database/seed.sql` and match the official YCBN record:

| Setting | Value |
|---|---|
| `org_name` | Youth Capacity Building Network (YCBN) |
| `strapline` | Sustainable WASH & youth empowerment for communities and schools in Uganda. |
| `website` | https://ycbn.org |
| `contact_email` | info@ycbn.org |
| `contact_phone` / `whatsapp_number` | +256 760 315 494 |
| `address` | P.O Box 117751, Wakiso, Uganda |
| `founding_year` | 2025 |

The social link keys (`social_facebook`, `social_twitter`, `social_instagram`, `social_linkedin`, `social_youtube`, `social_tiktok`) point at the official YCBN profiles. Footer icons with no configured URL are hidden rather than dead-linking.

**Already installed?** Run `database/migrations/2026_05_org_information.sql` once to bring an existing database in line with these values (it is safe to re-run).

Email/SMS sending is isolated in `includes/notify.php` (`sendEmail()`, `sendSMS()`, `sendNotification()`) as ready-to-integrate stubs — wire in SMTP (e.g. PHPMailer) or an SMS gateway there without touching business logic.

## 7. Requirements

- PHP ≥ 8.0 with `pdo_mysql`, `mbstring`, `fileinfo`, `json`, `openssl`
- MySQL ≥ 8.0 (or MariaDB ≥ 10.4)
- Apache with `.htaccess` enabled (or equivalent rules on Nginx)
