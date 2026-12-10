# 22 — Siakad Kampus: advanced features (after the MVP)

Status: in progress · 2026-12-03 (defaults chosen by Claude, on the request "finish feature 9")

Completes spec 20. The code stays in `app/Siakad/...`, tables `sia_*`, permissions `siakad.*`.

## 1. Lecturer questionnaire (EDOM)

- Students rate **each teaching lecturer** of every class in their **approved** KRS for the active semester, once, on a 1–5 scale + an optional suggestion.
- The questions are managed in **Master data → EDOM Questions** (per language, group, order, active). A migration fills in 8 standard questions.
- Anonymous: `sia_edom_isi` only records who has filled it in (to prevent duplicates); answers in `sia_edom_respon` carry no student.
- Results (the average per question, random suggestions) are shown only when respondents ≥ the **minimum respondents** (default 3).
  Lecturers: their own classes (**Teaching → Questionnaire results**); staff with `siakad.edom.view`: according to data scope (**Academic → EDOM summary**).
- The **Academic → Lecturer questionnaire** settings: open filling in (default off), required before the KHS (default off), minimum respondents.
  If required: the active semester's KHS & that semester's transcript are hidden (IPK up to the previous semester) until all questionnaires are filled in.
- Permissions: `siakad.edom.{view,create,update,delete}` (staff), `siakad.edom.isi` (students), `siakad.edom.hasil` (lecturers).

## 2. New student admissions (PMB)

- **Waves** (`sia_pmb_gelombang`, Master data → PMB Waves): name, cohort, start–end (inclusive), fee (info), notes, active.
  The public form is open when there is an active wave whose dates include today; the "PMB" site menu appears automatically. A wave with applicants cannot be deleted.
- **Public form** `/pmb` (theme page `pmb`, app fallback): biodata, contact, previous school, programme choice 1 (required) & 2 (optional, different), programme class,
  a passport photo (≤ 2 MB) & diploma/SKL (≤ 5 MB) on the **private** disk, a declaration. Anti-spam: a honeypot + a limit of 5 registrations/hour per IP.
  Number `PMB{cohort}-{4-digit sequence}`; a confirmation email (a failed send does not cancel the registration).
- **Status check** `/pmb/status` (theme page `pmb-status`): number + date of birth (a limit of 20 checks/10 minutes per IP); shows the status, the accepted programme, the decision note, and next steps.
- **Flow** (Academic → PMB, `siakad.pmb.update`): new → verified → accepted (in one of the choices, an optional note) / rejected; the decision is sent by email.
  **Make a student**: the suggested NIM is `cohort + programme code + 3-digit sequence` (validated against the NIM pattern & unique), which creates an active student (entry status new, path "PMB {wave}") + a login account (credentials are shown once).
- Data scope: applicants follow the **first-choice programme** (a kaprodi only sees their programme). Files can only be opened by staff who may see applicants.
- Permissions `siakad.pmb.{view,create,update,delete}`: BAAK/admin full, kaprodi view.
- Out of scope: online payment of the registration fee (waiting for `module-payment`), online tests/exams, quota per programme.

## 3. Graduation & yudisium

- **Graduation periods** (`sia_wisuda_periode`, Master data → Graduation Periods): name, graduation date & venue, registration window (inclusive), notes, active. A period with participants cannot be deleted.
- **Students** (My Academics → Graduation, `siakad.wisuda.daftar`): see the requirements — active status, passed credits ≥ `prodi.sks_lulus`, IPK ≥ the minimum (default 2.00),
  no unpaid bills (can be turned off) — then register with a final project title in an open period. One running registration; a rejected one may be resubmitted.
  The IPK/credits/predicate are recorded at registration.
- **Staff** (Academic → Graduation & yudisium, `siakad.wisuda.update`): approve/reject with a note (shown to the student); delete a submission (`delete`).
  **Yudisium** per period: an SK number + date → all approved participants (within scope) who have not had yudisium get the final IPK/credits/predicate, the SK on the participant & student
  (`nomor_sk_yudisium`, `tanggal_sk_yudisium`), and the student status **graduated** (status history, the account follows the status rules). A participant who has had yudisium cannot be changed.
- **Predicate** (SN-Dikti bachelor): > 3.50 with honours (cum laude), 3.01–3.50 very satisfactory, 2.76–3.00 satisfactory; below that no predicate. The study-duration requirement for "with honours" is not calculated yet.
- **Print** the list of approved participants per period (ordered by programme, NIM).
- The **Academic → Graduation** settings: minimum IPK, require paid in full. Data scope: the student's programme; a student only their own.
- Permissions `siakad.wisuda.{view,create,update,delete,daftar}`: BAAK/admin full, kaprodi view, students register.
- Out of scope: diploma number/diploma printing & SKPI, automatic graduation fees, invitations.

### 3a. Diploma printing

- For participants who have had yudisium: staff fill in the **diploma number** (a PDDikti PIN, unique; stored on the student, included in the Feeder graduated/left data), then **print the diploma** individually or for all graduates per period
  (A4 landscape, one sheet per graduate, "Save as PDF" from the browser).
- Contents: university name, university code, diploma number, name, NIM, place/date of birth, faculty, programme, graduation date + yudisium SK number, IPK & predicate, title (`prodi.gelar`).
- The **Campus → Diploma** settings: the issuing city, up to 2 signatories (position, name, NIP/NIDN; default "Rector"). A signatory per faculty is not supported yet.
- Out of scope: secured blanks/holograms, SKPI, electronic signatures.

## 4. Alumni & tracer study

- Graduates (status **graduated**, the account stays active) fill in the **Tracer study** (a My Academics menu, only shown to graduates; `siakad.tracer.isi`) and may update it at any time (one entry per graduate, `sia_tracer`).
- The core questions of the national tracer study: status (employed, self-employed, further study, seeking work, not yet able to work); if employed/self-employed: waiting time (months),
  organisation, organisation type & level, position, city, field relevance (5-point scale), income (a range, optional); if in further study: the university; contact & suggestions.
  Answers that are no longer relevant are cleared when the status changes.
- **Academic → Alumni & tracer study** (`siakad.tracer.view`, programme scope): indicators per programme/graduation year — response rate, absorbed (employed/self-employed/further study),
  average waiting time & % ≤ 6 months, % field matching (close/very close) — plus the distribution of status & relevance, and a table of graduates (filter those who have not filled in, export).
- Out of scope: a graduate-user (employer) questionnaire, automatic reminders, reporting to the Kemdikbud tracer portal.

## 5. Self-attendance (`module-attendance`)

- A generic module (also used by Siakad Sekolah later): the app registers an `AttendanceSource`; Siakad Kampus uses `siakad.pertemuan` (`App\Siakad\Presensi\PertemuanSource`).
- The teaching lecturer (or staff who may change attendance) opens **self-attendance** on the meeting page: a 6-character code + QR, session length, options for a periodically changing code & a location limit.
- Participating students (approved KRS, active status) check in through the **Self-attendance** menu or by scanning the QR → status **present** (note "Self-attendance").
- When the session is closed (manually/expired): participants who have not checked in and are still default "present" without a note become **absent**; permitted/sick/with-a-note are not changed. The lecturer can still correct it.
- Permissions: `attendance.sessions.host` (lecturers, BAAK), `attendance.sessions.checkin` (students), `attendance.sessions.settings` (BAAK). The settings are in the Self-attendance category.

## 6. Online payment (`module-payment`, Midtrans)

- A generic module: the app registers a resolver per bill type (`PayableResolver`); Siakad Kampus uses `siakad.tagihan` (`App\Siakad\Keuangan\Online\TagihanPayable`).
- A student who owns an open bill sees a **Pay online** card on the bill detail (only if Midtrans is active & the server key is filled in): the amount = the remaining bill minus transfer receipts still waiting,
  rounded to the rupiah. They are directed to the Snap page (VA, e-wallet/QRIS, card — according to the Midtrans account).
- Confirmation only comes from Midtrans (a signed notification + an API status check, the amount matched): recorded as a payment **accepted** with method `online` and a receipt number,
  and the bill is recalculated; only once even if the notification repeats. If the bill was already paid in full first, the funds are not applied and are noted in the audit (a refund by finance).
- The **Payment → Midtrans** settings (sandbox/production, an encrypted server key, time limit, methods); the notification URL is shown to paste into the Midtrans dashboard. The finance role sees **Payment transactions**.
- Out of scope: online PMB registration fees, scheduled instalments, automatic refunds.
