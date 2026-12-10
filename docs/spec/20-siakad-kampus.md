# 20 — Siakad Kampus (MVP)

Status: agreed · 2026-12-02

App: `apps/app-siakad-kampus`. Uses all core features + the Phase 2 modules.
The Neo Feeder PDDikti integration is in `module-feeder` (spec 21, to follow).

Indonesian academic terms are kept as they are used in the product: KRS (study plan card), KHS (study result card), IPS (semester GPA), IPK (cumulative GPA), UKT/SPP (tuition), UTS/UAS (mid/final exams), BAAK (academic administration office), PMB (new student admissions), NIM (student ID), NIDN/NIDK/NUPTK/NIP (lecturer IDs), Kaprodi (head of study programme), Dosen wali (academic advisor).

---

## 1. MVP scope

| Area | Contents |
|---|---|
| Academic master data | faculties, study programmes, academic years & semesters, curricula, courses, rooms |
| People | lecturers, students (biodata, status, cohort, academic advisor) |
| Teaching | course classes + teaching lecturers, schedules (clash check) |
| KRS | filling in, credit limit, prerequisites, quota, advisor approval, printing |
| Attendance | per meeting, session record, summary, final exam eligibility |
| Grades | components & weights, letter scale, grade locking, KHS, transcript, IPS/IPK |
| Finance | bill types & rates, bills per semester, manual payment + verification, paid-in-full requirement for KRS |
| Portal | a dashboard per role (student, lecturer, kaprodi, BAAK, finance) |
| Installer | institution identity, initial academic year, demo data |
| Frontend | 3 bundled themes (`classic`, `modern`, `minimal`): a campus profile home page (figures, programmes, latest announcements), a public announcement list + detail (`/pengumuman`, with images & attachments), static pages (`/halaman/{slug}`, managed in Site → Site pages; a draft "Profile" is prepared), Contact (`/kontak`, from the identity + Campus → Site contact); the data contract is in the theme README; the public site can be turned off/redirected (spec 05) |

Outside the MVP (later phases): PMB/online registration, full graduation & yudisium, EDOM questionnaires,
a payment gateway (`module-payment`), e-learning, alumni/tracer study, diploma printing.

## 2. Code structure

The Siakad domain code lives **inside the app** (`app/Siakad/...`, namespace `App\Siakad\...`),
split per area (`Akademik`, `Orang`, `Perkuliahan`, `Krs`, `Presensi`, `Nilai`, `Keuangan`), each
registering permissions, menus, settings, and widgets through core's registries (like a module).
Reason: no other app uses it; `module-feeder` stays a separate package and only depends on
the contract (interface) the app provides.

- Tables: prefix `sia_` (e.g. `sia_mahasiswa`), separate from core's `dk_*`.
- Permissions: `siakad.{resource}.{action}`, e.g. `siakad.nilai.update`, `siakad.krs.approve`.

## 3. Roles & data coverage

| Role | Coverage (scope) | Summary |
|---|---|---|
| `super-admin`, `admin` | all | from core |
| `baak` | all / `fakultas` / `prodi` | academic master data, classes, schedules, KRS periods, unlocking grades, student status |
| `kaprodi` | `prodi` | curriculum, classes & teaching lecturers of their programme, monitoring KRS & grades, approving grade unlocks |
| `dosen` | `self` (classes taught, advisees) | attendance, grades, KRS approval |
| `mahasiswa` | `self` | KRS, schedule, attendance, KHS, transcript, bills |
| `keuangan` | all / `prodi` | rates, bills, payment verification, dispensation |

- The `fakultas` scope expands to `prodi` (hierarchy, spec 03).
- Lecturer/student user accounts are created automatically when the data is created/imported (username = NIDN/NIP or NIM),
  with a random initial password sent by email / printed; it must be changed at first login.
- One person can have several roles (e.g. lecturer + kaprodi).

## 4. Academic master data

**University** (Settings → Campus): PDDikti university code, name, abbreviation, address, rector, logo (from Branding).

**Faculty**: code, name (id/en), dean.

**Study programme (prodi)**: PDDikti programme code, name (id/en), faculty, level (D3, D4, S1, S2, S3, Profession),
accreditation + date, kaprodi, graduate title, minimum credits to graduate, grade scale (§9).

**Academic year & semester**
- PDDikti format code: `20251` = 2025/2026 Odd, `20252` = Even, `20253` = Short.
- Exactly one semester is **active**; start/end dates, UTS/UAS dates, KRS & revision periods (§7).

**Curriculum** per programme: name (e.g. "Kurikulum 2024"), start year, active; the content = a list of courses +
the package semester + required/elective.

**Course**: code, name (id/en), programme, credits (lecture, practicum, field practice, simulation → total),
type (required / elective / final project), prerequisites (other courses + minimum grade), description.

**Room**: code, name, building, capacity.

## 5. Lecturers & students

**Lecturer**: NIDN / NIDK / NUPTK, NIP (optional), name + front/back titles, home-base programme,
academic rank, status (active, study leave, on leave, left, retired), contact, photo (media).

**Student**
- NIM, name, programme, cohort (entry year + semester), programme class (regular / working / …),
  admission path, entry status (new / transfer), academic advisor.
- Biodata (needed by Feeder): NIK, NISN, place & date of birth, sex, religion, nationality,
  address + region, phone, email, biological mother's name & NIK (required by Feeder), father, guardian.
- Status: active, on leave, inactive, graduated, resigned, dropped out (DO), deceased. The status history is kept.
- Status per semester (Student Course Activity): status, IPS, IPK, semester credits, total credits — calculated automatically
  when grades are locked, and BAAK can correct them.
- NIM format: free input (unique) with optional pattern validation in settings.

Lecturer & student import uses `module-import-export` (an Excel/CSV template, an Import button on the Students/Lecturers page): the key is NIM / NIDN-NIDK-NUPTK-NIP, the programme by code or name within scope, login accounts are created automatically (password from the file or random, must be changed). The add + update mode is only for those with the update permission.
For migrating from an old system there are also imports for **courses** (key programme + code; only the total credits column is enough), **classes** (key semester + course code + class name; the teaching lecturers and schedule `Senin 07:30-09:10 R101; Rabu …` in one row, room/lecturer clashes are rejected, and updating only adds), and **historical grades** (NIM + semester + course code + letter/number; only semesters before the active one; an approved KRS and a locked graded class are created so they appear in the KHS/transcript/IPK). The buttons are on the Courses and Classes pages. The BAAK import permissions in older installations are added through a migration.

## 6. Course classes & schedules

- A course class = course × semester × class name (A, B, …); programme; quota; teaching lecturers
  (more than one, each with a planned number of meetings); language of instruction.
- Schedule: day, start–end time, room (one class can have several slots).
- Clash check on save: the same room at the same time, the same lecturer at the same time.
- Copy classes & schedules from the same semester last year (a button).
- Schedule view: a table + a weekly calendar; print a PDF per programme / lecturer / student.

## 7. KRS

**Periods** (per semester): KRS (open–close), revision / drop-add (open–close). Outside the period only BAAK
can change it.

**Rules**
- The credit limit comes from the previous semester's IPS (the table can be set in Settings → Academic). Default:

  | IPS | Max credits |
  |---|---|
  | ≥ 3.00 | 24 |
  | 2.50 – 2.99 | 21 |
  | 2.00 – 2.49 | 18 |
  | < 2.00 | 15 |

  Semester 1 (and students without an IPS): the semester package from the curriculum.
- Prerequisites are met (the prerequisite course passed with the minimum grade).
- The class quota is not full; no schedule clash; the same course is not taken twice in one semester.
- Retaking a course that has been passed is allowed (grade improvement).
- A finance requirement (optional, Settings → Academic): the semester bill is paid in full or there is a dispensation (§10).
- The student's status must be active (on leave → cannot do KRS).

**Flow**: draft → submitted → **approved** / returned (with a note) by the academic advisor.
A student can withdraw a submission while it is not yet approved. In-app + email notifications at each step.
The advisor sees a summary (IPK, credits, history) before approving; bulk approval is available.

Print the **KRS** (PDF, letterhead) after it is approved.

## 8. Attendance

- Meetings per class: default 16 (14 lectures + UTS + UAS), configurable per programme.
- The lecturer opens a meeting: date, topic/material (session record), then fills in each student's status:
  present / permitted / sick / absent (default everyone present, change those who are not).
- Student self-attendance (a code/QR opened by the lecturer): after the MVP.
- A summary per student & per class; attendance percentage.
- UAS eligibility: minimum attendance (default 75%, Settings → Academic); the list of those who do not qualify appears in the class.

## 9. Grades

**Components & weights** per class: defaulted from the programme (e.g. attendance 10%, assignments 20%, UTS 30%, UAS 40%), the lecturer
may change them before grades are filled in; the total must be 100%.

**Scale** (per programme, default):

| Letter | Final score ≥ | Weight |
|---|---|---|
| A | 85 | 4.00 |
| A- | 80 | 3.70 |
| B+ | 75 | 3.30 |
| B | 70 | 3.00 |
| B- | 65 | 2.70 |
| C+ | 60 | 2.30 |
| C | 55 | 2.00 |
| D | 40 | 1.00 |
| E | 0 | 0.00 |

The minimum passing grade (default C) per programme.

**Flow**: the lecturer fills in the components (or imports Excel from the class template) → the final score & letter are calculated →
**Lock & submit**. After locking the lecturer cannot change it; BAAK unlocks (with optional kaprodi approval),
with a reason. All grade changes are recorded in the audit log (before/after).
A deadline for grade entry per semester (a reminder to lecturers who have not locked).

**Summary**
- IPS = Σ(weight × credits) / Σ credits of that semester.
- IPK = over all courses ever taken, with retaken courses using the **best** grade.
- **KHS** per semester and the **transcript** (interim / final) — shown in the portal, printed as a PDF with a letterhead,
  a signature (the official's name from settings) and a verification code (a QR to a public authenticity check page).

## 10. Finance

- **Bill types**: UKT/SPP (per semester), re-registration, practicum, other.
- **Rates**: per programme + cohort (+ UKT group, e.g. I–VIII); a student can be given a UKT group
  or a discount/scholarship (amount or %).
- **Create bills** in bulk per semester (a preview of the count & total before creating); manual bills per student.
- A bill: number, student, semester, items, total, due date, status (unpaid / partial / paid / cancelled).
- **MVP payment**: the student uploads a transfer receipt (the destination account is in settings) → finance verifies
  (accept / reject + reason). Finance can also record cash/direct payments. Instalments are allowed.
  A payment gateway follows through `module-payment`.
- **Dispensation**: permission for KRS even when unpaid, per student per semester, with a reason and a date limit.
- A PDF receipt; a collection report per period/programme; Excel export.

## 11. Portal & dashboards

| Role | Dashboard |
|---|---|
| Student | semester status, KRS (fill in/view button), today's schedule, IPK & credits, unpaid bills, announcements |
| Lecturer | today's classes, attendance not yet filled in, grades not yet locked, advisee KRS waiting |
| Kaprodi | active/on-leave student statistics per cohort, the programme's KRS & grade progress |
| BAAK | KRS & grade progress for all programmes, students per status, the running period |
| Finance | bills vs paid this semester, payments waiting for verification |

Announcements: created by BAAK/kaprodi, with a target (all / programme / cohort / role; filters that are filled in must all match), shown on the dashboard + the Announcements page + a notification when the publish time arrives (scheduled through `siakad:pengumuman-kirim`, every 5 minutes). A kaprodi must choose their programme. A "show on the public site" option for frontend themes.

All pages use core's UI kit (tables, filters, right-hand drawer, export), responsive for phones
(many students use phones).

## 12. Settings → Academic

The active semester; the credit limit table; the paid-in-full KRS requirement (on/off); mandatory advisor approval (on/off);
minimum UAS attendance; the default number of meetings; default grade component weights; the retaken-course rule;
KHS/transcript signatory (position + name); the NIM pattern.

## 13. Installer & demo data

Extra app steps (after the core steps):
1. University identity (university code, name, abbreviation).
2. The initial academic year & semester.
3. Demo data (optional): 2 faculties, 4 programmes, a curriculum, 40 courses, 10 lecturers, 200 students, classes + schedules,
   KRS, last semester's grades, bills — with a demo account per role.

## 14. Feeder (summary, details in spec 21)

`module-feeder`: a connection to Neo Feeder (URL, user, encrypted password), pulling reference data
(regions, religions, levels, etc.), sending data: students, teaching lecturers, course classes, class participants (KRS),
grades, student course activity, graduated/left students. A sync status per record + an error log.
The app prepares the columns Feeder needs from the start (a Feeder ID per record).

## 15. Decisions (agreed 2026-12-02)

1. The domain code lives inside the app (`App\Siakad\...`), not a separate package.
2. Lecturer/student accounts are created automatically, username = NIDN/NIM, the password must be changed at first login.
3. NIM is free input (unique) + optional pattern validation in settings.
4. A passed course may be retaken; IPK uses the best grade.
5. Self-attendance (QR) after the MVP.
6. UKT rates per programme + cohort + UKT group, plus discounts/scholarships.
7. The default grade scale A, A-, B+, B, B-, C+, C, D, E (changeable per programme).
