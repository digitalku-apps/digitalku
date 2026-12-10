# Campus Academic System user guide

This guide is for people who **use** the Campus Academic System (Siakad Kampus) every day: academic office (BAAK)
operators, heads of study programmes (kaprodi), lecturers, students and finance staff. What applies to every app (signing in, 2FA,
profile, users, roles & permissions, general settings, themes, media, backup, updates, system health) is covered in the
[General admin guide](00-general-admin.md) and is not repeated here.

![Academic dashboard](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/admin-dasbor.png)

## Contents

1. [Introduction](#1-introduction)
2. [Built-in roles](#2-built-in-roles)
3. [Getting started](#3-getting-started)
4. [Guide per menu](#4-guide-per-menu)
5. [Main workflows](#5-main-workflows)
6. [Student and lecturer portals](#6-student-and-lecturer-portals)
7. [The public website](#7-the-public-website)
8. [Siakad-specific settings](#8-siakad-specific-settings)
9. [Notifications](#9-notifications)
10. [FAQ and common problems](#10-faq-and-common-problems)

---

## 1. Introduction

The Campus Academic System is an academic information system for universities. It contains:

- **Master data**: faculties, study programmes, terms, curricula, courses, rooms.
- **People**: lecturers and students. Sign-in accounts are created automatically (the username is the NIM for students and the
  NIDN/NIDK/NUPTK/NIP for lecturers).
- **Lectures**: classes, teaching lecturers, the weekly schedule.
- **Study plans (KRS)** with academic-advisor approval, **attendance**, **grades**, the **grade report (KHS)** and the **transcript**.
- **Finance**: fee rates, bills (bulk/manual), transfer-proof upload, verification, receipts, dispensations,
  a receipts report, and online payment (when the payment module is enabled).
- **Extended features**: the lecturer questionnaire (EDOM), new-student admissions (PMB), graduation & yudisium with
  diploma printing, alumni & tracer study, self check-in attendance (code/QR).
- **Neo Feeder PDDikti reporting** (through the Neo Feeder module).
- The campus **public website**: home, announcements, profile pages, contact, the PMB form.

Everyone only sees the menus and data they are entitled to. Students only see their own data,
a kaprodi only their own programme, and so on.

## 2. Built-in roles

The Campus Academic System adds five roles: **Academic office (BAAK)**, **Head of programme (Kaprodi)**, **Lecturer**, **Student** and **Finance**.
The **Super Admin** and **Admin** roles come from core.

| Role | Can do | Data scope |
|---|---|---|
| Super Admin | All features. | All |
| Admin | All Siakad features, except the personal student/lecturer pages (My study plan, Advisees, and similar). | All |
| Academic office (BAAK) | All academic data: master data, lecturers, students, classes & schedule, study plans (may edit at any time), attendance, grades (including unlocking grades), announcements, website pages, EDOM, PMB, graduation, alumni. Also Neo Feeder, data import and self check-in. Finance is **view only**. | Faculties and/or programmes |
| Head of programme (Kaprodi) | See almost all Siakad data for their programme (except Rooms). Edit programme data, manage courses, curricula, classes & schedule, edit student data/status, manage announcements. Cannot change study plans, grades, lecturers or finance. | Programme |
| Lecturer | My classes (attendance and grades for the classes they teach), Advisees (approve/return the advisees' study plans), their own questionnaire results, opening self check-in. | Own data |
| Student | My study plan, My attendance, self check-in, Grade report, Transcript, My bills, Lecturer questionnaire, Graduation, Tracer study (after graduating). | Own data |
| Finance | See programmes, terms and students. Manage fee rates, bills (create, edit, delete, verify payments), KRS dispensations, and see online Payment transactions. | Faculties and/or programmes |

The **data scope** is set when giving a role to a user (the Users menu, the *Scope* field). Leave the
scope empty for no restriction. Example: the Informatics kaprodi is given the programme scope "S1 Informatika", so
they only see the students, classes, study plans and grades of that programme. How to manage users and roles is in the
[General admin guide](00-general-admin.md), the *Users* and *Roles & permissions* sections.

The **Lecturer** and **Student** roles do not need to be given manually. They are given automatically (with the scope
"Own data") when a lecturer/student record is created.

> The personal menus (the **My academics** and **Teaching** groups) only appear for accounts that are **linked**
> to a student or lecturer record. An ordinary Super Admin account does not see them.

---

## 3. Getting started

### During installation

The Siakad installer has an extra **Academic year** step: fill in the *Institution code (PDDikti)*, *Institution
name*, *Abbreviation*, *Academic year* (the start year, e.g. 2026 for 2026/2027), and *Term*
(Odd/Even). This term is created immediately and made the **active term**. If you choose demo data,
the demo accounts are linked to sample data (a demo lecturer, demo students, a demo programme). See also the
*Demo data* section of the [General admin guide](00-general-admin.md).

### Setup order after installation

A lot of data depends on other data, so fill it in in this order:

1. **Settings → Campus** and **Settings → Academic** (see [section 8](#8-siakad-specific-settings)):
   the institution's identity, credit limits, grade scale, grade components, transfer accounts.
2. **Master data → Faculties**.
3. **Master data → Study programs** (a faculty must be chosen).
4. **Master data → Terms**: complete the dates of the active term, especially *Enrolment opens/closes* and
   *Add/drop opens/closes*. Without KRS dates, students cannot fill in their study plans.
5. **Master data → Rooms**.
6. **Master data → Courses** (per programme, with credits and prerequisites).
7. **Master data → Curricula**, then **Manage courses** per semester.
8. **Academic → Lecturers** (or import from Excel).
9. **Academic → Students** (or import): fill in the programme, curriculum and academic advisor.
10. **Finance → Fee rates** (if using the finance features).
11. **Academic → Classes**: create classes, then add the teaching lecturers and schedules.
12. Create staff accounts (BAAK, kaprodi, finance) in the Users menu and set their scope.

### Dashboard per role

The dashboard shows widgets according to the role and the data linked to the account:

| User | Dashboard contents |
|---|---|
| Staff with class access (BAAK, kaprodi, admin) | The active term; the cards *Active students*, *Active lecturers*, *Classes this term*, *Study plans awaiting approval*; the progress of *Study plans approved* and *Grades locked*; the tables *Students per intake year* and *Students per status*. |
| Staff with bill access (finance, BAAK, kaprodi, admin) | The *Finance* widget: *Unpaid bills*, *Outstanding*, *Proofs awaiting check*, and *Paid this term*. |
| Lecturer | *Classes I teach*, *Advisee plans awaiting*, warnings for classes whose grades are not yet locked and meetings whose attendance has not been filled in, and *Today's schedule*. |
| Student | NIM, programme, term; *Study plan this term*, *GPA*, *Passed credits*, *Outstanding* (or *Paid*), *Today's schedule*. |
| Everyone | The *Announcements* widget with a *See all* link. |

**Tip:** every page has a **Help** button (the question-mark icon in the top bar) that highlights the important parts of
the page together with an explanation.

## 4. Guide per menu

The Siakad menus are grouped as follows (what appears depends on the role):

| Group | Menus |
|---|---|
| My academics | My study plan, My attendance, Self check-in, Grade report, Transcript, My bills, Lecturer questionnaire, Graduation, Tracer study |
| Teaching | My classes, Advisees, Questionnaire results |
| Academic | Students, Admissions, Lecturers, Classes, Schedule, Study plans, Announcements, EDOM summary, Graduation & yudisium, Alumni & tracer study |
| Master data | Faculties, Study programs, Terms, Curricula, Courses, Rooms, EDOM questions, Admission waves, Graduation periods |
| Finance | Bills, Payment verification, Receipts report, Fee rates, KRS dispensations |
| Reporting | Neo Feeder |
| Website | Website pages |

All tables use the same pattern: a search box, filters, an **Export** button, and a per-row action menu
(**Edit record**, **Delete**, and specific actions). Add/edit opens in the right-hand panel (drawer).

### 4.1 Master data

#### Faculties
Fill in the *Code*, *Abbreviation*, *Faculty name* and *Active*. The **Add faculty** button.
A faculty that still has study programmes cannot be deleted.

#### Study programmes
The **Add program** button. Important fields:

- *Program code* (the PDDikti code, must be unique), *Faculty*, *Level* (D3, D4, S1, S2, S3, Professional),
  *Degree*, *Program name*.
- *Accreditation* and *Accreditation valid until*.
- *Credits to graduate* (default 144): used as a graduation requirement.
- *Minimum passing grade* (default C).
- *Program grade scale* (optional): leave empty to use the scale in Settings → Academic → Grades.
  The format is one line per `letter=minimum score=weight`, e.g. `A=85=4.00`.

A programme that still has courses, curricula, lecturers or students cannot be deleted.

#### Terms
The **Add term** button. Fill in the *Academic year (start)* and *Type* (Odd, Even, Short). The term code
is formed automatically from the year + type (e.g. `20261` = 2026/2027 Odd) and must not be duplicated.

The **Academic calendar** section: *Enrolment opens*, *Enrolment closes*, *Add/drop opens*, *Add/drop closes*,
*Midterms start*, *Finals start*, *Grade entry deadline*. A "closes" date must not be before its "opens" date.

- There is always **exactly one active term**. Use the **Make active** row action to switch terms;
  the previously active term automatically becomes inactive.
- The active term cannot be deleted. A term used as a student's entry term or by a
  class cannot be deleted either.

> Currently only the KRS and KRS add/drop dates affect the system. *Midterms start*, *Finals start* and
> *Grade entry deadline* are stored as schedule notes and do not restrict anything yet.

#### Rooms
Fill in the *Code* (unique), *Capacity* (default 40), *Room name*, *Building*, *Active*. A room still used in the
schedule cannot be deleted.

#### Courses
The **Add course** button. Fields:

- *Study program*, *Code* (unique within that programme; another programme may use the same code), *Course name*,
  *Type* (Required, Elective, Final project).
- Credits broken down: *Lecture*, *Lab*, *Field work*, *Simulation* (each 0–24).
  The total credits are at least 1.
- *Prerequisites*: courses of the same programme that must be passed first, and the *Minimum prerequisite grade*
  (default C).
- *Description*, *Active*.

A course that is already in a curriculum or has been opened as a class cannot be deleted. Course data
can be imported from Excel/CSV (the **Import** button, see [4.9](#49-importing-data-from-excelcsv)).

#### Curricula
The **Add curriculum** button: choose the *Study program*, fill in the *Curriculum name*, *Start year*, *Active*.
Then open the **Manage courses** action:

1. In the **Add courses to the curriculum** card, choose the semester (Semester 1, 2, etc.), mark Required/Elective,
   tick one or more courses, click **Add**.
2. Courses are shown per semester. Move their semester or click **Remove from curriculum**.
3. The summary card shows the number of courses, the *Total credits* and the *Required credits*.

The semester packages in the curriculum are used as the credit limit for students who do not yet have a GPA (see [Study plans](#study-plans-krs)).
A curriculum still used by students cannot be deleted.

### 4.2 Lecturers and students

#### Lecturers
The **Add lecturer** button. Fill in the *Name*, *Title (prefix)*, *Title (suffix)*, at least one of **NIDN, NIDK,
NUPTK or NIP** (the first one filled becomes the username), *Homebase* (programme), *Academic rank*,
*Gender*, *Phone*, email, and the status (*Active*, *Study leave*, *On leave*, *Left*, *Retired*).

- When saved, a sign-in account is created automatically and an **Sign-in account** window appears containing a
  *temporary password*. This password is **only shown once**; click **Copy**, share it with the lecturer, then
  **Done**. The lecturer must change the password on first sign-in.
- A lecturer with the status *Left* or *Retired* cannot sign in.
- The **Reset password** row action creates a new temporary password.
- The *Advisees* column shows the number of advisee students.
- A lecturer who is still an academic advisor or the teacher of a class cannot be deleted.

#### Students
The **Add student** button. The form has four tabs:

| Tab | Fields |
|---|---|
| Academic | NIM (required, unique; must match the *NIM pattern* if set), Name, Study program, Curriculum (only that programme's curricula), Intake year, Entry term, Class (Regular/Employee), Entry status (New student/Transfer), Admission path, Admission path (Feeder), Academic advisor |
| Personal | NIK (16 digits), NISN (10 digits), place & date of birth, gender, religion, nationality (2-letter country code, default ID), phone, email, address, village, Sub-district (Feeder region) |
| Graduation | Yudisium decree number, Yudisium decree date, Diploma number |
| Parents | Biological mother's name (required for PDDikti reporting), mother's NIK, father's name, guardian's name |

The choices for *Admission path (Feeder)* and *Sub-district (Feeder region)* are only filled once the reference data has been pulled
on the Neo Feeder page.

Actions on the students table:

- **Change status**: choose the new status (*Active*, *On leave*, *Inactive*, *Graduated*, *Withdrawn*,
  *Expelled*, *Deceased*), the *Effective date* and *Notes* (e.g. a decree number). A student with the status
  withdrawn, expelled or deceased automatically cannot sign in.
- **UKT group & discount** (for finance staff): the *UKT group*, *Discount type* (Fixed/Percent),
  *Discount value*, *Discount note* (e.g. "Achievement Scholarship").
- **Transcript**: opens the student's transcript.
- **Reset password**.
- The bulk action **Create passwords & download account list**: tick several students, then download a CSV containing
  usernames and temporary passwords. This file can only be downloaded once; keep it safe and delete it
  after sharing. Students whose status cannot sign in are skipped.

A student who already has a KRS cannot be deleted; change their status instead.

### 4.3 Lectures

#### Classes
The **Add class** button: choose the *Term* (default: the active term), *Study program*, *Course*, fill in the
*Class* (the class name, e.g. A, B, Morning; default A), *Quota* (empty = unlimited), *Language of instruction*.
A class name must not be duplicated for the same course and term.

Row actions:

- **Lecturers & schedule**: the class details page.
  - The lecturers card: choose the lecturer and the *Planned meetings* (1–32), click **Add**. **Remove lecturer** to
    remove one.
  - The schedule card: choose the *Day*, *Start*, *End*, the room (may be *No room*), click
    **Add slot**. The end time must be after the start time.
  - A schedule that **clashes** (the same room is in use by another class, a teaching lecturer is teaching
    another class, or it overlaps the class's own schedule) is **rejected** and the list of clashes
    is shown in the *Schedule clash* card.
- **Attendance** and **Grades**: open the class's attendance/grades page (see 4.4 and 4.5).
- **Edit record**, **Delete** (a class already taken in a KRS cannot be deleted).

Buttons above the table:

EOF

- **Copy from last year**: copies the classes, teaching lecturers and schedules from the term of the **same type
  last year** into the term currently selected in the filter (or the active term if the filter is empty). Classes
  that already exist are skipped.
- **Import**: import classes together with lecturers and schedules from Excel/CSV, and (only for users with the right to
  change grades) **Import old grades…** to migrate grades from an old system.

#### Schedule
A weekly schedule view by day. Filter by *Term*, *Study program*, *Lecturer* or *Room*. Click a class
name to open its details. The **Print** button prints the schedule according to the filters.

![Class schedule](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/admin-jadwal.png)

#### Study plans (KRS)

KRS statuses: **Not started**, **Draft**, **Submitted**, **Approved**, **Returned**.

The **Study plans** menu (staff) shows all KRS in scope, with the filters *Term*, *Study program*
and *Status*, the credits taken / limit column, and the **Open** action.

![Student study plans](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/admin-krs.png)

**KRS rules** (checked by the system every time a class is taken or submitted):

| Rule | Message when violated |
|---|---|
| Only students with the **Active** status | "Only students with the active status can fill in a KRS." |
| Only classes of their own programme in the active term | "This class is not offered to you this term." |
| One course once per term | "… has already been taken this term." |
| The class quota is not yet full | "The quota of class … is full." |
| Total credits do not exceed the limit | "The number of credits (…) exceeds the limit of … credits." |
| Prerequisites passed with the minimum grade | "Prerequisites are not met: …" |
| The schedule does not clash with other classes in the KRS | "The schedule clashes with …" |
| (Optional) That term's UKT/SPP is paid, or a valid dispensation exists | "The KRS cannot be submitted yet: this term's UKT/SPP bill is not yet paid …" |

The **credit limit** is determined when the student first opens the KRS:

1. If the student already has a previous-term GPA: from the *Credit limit by GPA* table
   (default: GPA ≥ 3.00 → 24 credits; ≥ 2.50 → 21; ≥ 2.00 → 18; lower → 15).
2. If there is no GPA yet: the total credits of the curriculum package for that student's n-th semester.
3. If there is no curriculum/package: the *Credit limit without GPA or curriculum package* (default 20).

**Period**: students can only edit the KRS between the dates *Enrolment opens–closes* or *Add/drop
opens–closes*. Outside those, the message "Outside the KRS period … contact the academic office if needed" appears. **The academic office
can edit a KRS at any time**, including submitting or withdrawing a submission on a student's behalf.

### 4.4 Attendance

Attendance is filled in per class by the teaching lecturer (the **My classes** menu → **Take attendance**) or by the academic office (the
**Classes** menu → the **Attendance** action). A kaprodi can only view.

1. Click **Open meeting**. Fill in *Meeting no.* (1–32, must not be duplicated), *Type* (Lecture, Midterm, Finals),
   *Date*, *Topic / material* (required) and *Minutes* (optional).
2. All participants are automatically marked **Present**. Change those who are absent to *Excused* (I), *Sick* (S) or
   *Absent* (A). The **All present** button returns everyone to present.
3. Click **Save**.
4. **Delete meeting** deletes the meeting together with its attendance.

Class participants = students whose KRS has **already been approved**.

**Attendance recap**: the percentage = the number present ÷ the number of *Lecture*-type meetings that have been opened
(midterms/finals are not counted; excused and sick are not counted as present). Students below the *Minimum attendance for finals*
(default 75%) are marked "Does not yet meet the finals requirement".

**Self check-in** (code/QR): on the chosen meeting, the lecturer clicks **Open self check-in**, sets the
*Length (minutes)*, *Rotating code* and *Limit location* if needed. The code and QR are shown (with a
**Full screen** button). Students open the **Self check-in** menu, enter the *Check-in code* or scan the QR,
then click **I am present**. When the lecturer clicks **Close check-in** (or the time runs out), participants who have not yet
checked in become **absent**, except those already marked excused/sick or given a note.

### 4.5 Grades

The class grades page is opened from **My classes** (lecturers) or **Classes** → the **Grades** action (academic office;
a kaprodi can only view).

1. **Grade components**: components are created automatically from the settings (default Attendance 10% from attendance,
   Assignments 20%, Midterm 30%, Finals 40%). Click **Edit components** to change names/weights, **Add component**,
   then save. The total weight must be 100%. A *From attendance* component is filled automatically from the attendance percentage.
   Components **cannot be changed once grades have started to be filled in**.
2. **Grade sheet**: fill in each component's score (0–100). The *Final score* and *Letter* are calculated automatically using the
   programme's scale (or the default scale). Students whose attendance is below the limit are given a warning mark.
3. Click **Save draft**. Draft grades are **not yet visible** to students.
4. Click **Lock & publish** once all participants have a final score. After it is locked, the lecturer cannot
   change it any more and the grades appear on the students' grade reports.
5. Corrections after locking can only be made by the academic office: the **Grade correction (registrar)** card, fill in the *Reason for unlocking*
   (required, recorded in the audit log), click **Unlock**.

All grade changes (before/after) are recorded in the audit log.

### 4.6 Finance

#### Fee rates
The **Add rate** button. Fill in the *Study program*, *Type* (UKT/SPP, Re-registration, Lab fee, Other),
*Rate name* (shown as a bill item, e.g. "UKT Group III"), *Intake year* and *UKT group*
(leave empty for all), *Amount*, *Active*. If several rates match, the system uses the
**most specific** one (programme + intake year + UKT group).

#### Bills
The **Bills** page shows the bills within your programme scope, with the status *Unpaid*, *Partly paid*,
*Paid*, *Cancelled*. The **Open** action shows the details.

![Student bills](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/admin-tagihan.png)

**Bulk billing** (the button above the table):

1. Fill in the **Criteria**: term, bill type, programme (or *All programs in scope*), due date.
2. Click **Preview**. Every **active** student gets the label *Will be billed*, *Already billed* or
   *No rate*. Student discounts/scholarships are applied automatically.
3. Click **Create … bills** and confirm. Students who already have a bill of that type in that term
   or have no rate are skipped.

**Manual bill** (one student): choose the student, term, type, fill in the *Bill items* one per line
in the format `name=amount` (e.g. `Network lab=250000`), tick *Apply the student's discount/scholarship*
if needed, the *Due date* and *Notes*.

On the bill details page, finance staff can:

- **Record a cash payment**: fill in the amount and date, click **Record**. The payment is accepted immediately.
- View the **Transfer proof**, then **Accept** or **Reject** (a reason for rejection is required).
- Print the **Receipt** for accepted payments.
- **Cancel the bill** with a *Reason for cancelling*. Only possible when there is no payment yet (accepted or
  pending).

Payments may be made in instalments, but the amount must not exceed the outstanding balance.

#### Payment verification
A list of transfer proofs waiting to be checked. Click **Open** to go to the bill details, then **Accept** or
**Reject**.

#### Receipts report
The total money received in the chosen period (*From date*–*To date*), the number of transactions, and a
breakdown per programme, bill type and payment method. The table can be exported.

#### KRS dispensations
Permission to submit a KRS although the term's UKT/SPP is not yet fully paid. The **Add dispensation** button: choose the *Student*,
*Term*, fill in the *Reason* and *Valid until* (default 30 days; valid until the end of that day). One
student can only have one dispensation per term. A dispensation only has an effect when the
*UKT/SPP paid* requirement is turned on in Settings → Academic → KRS.

#### Online payment
If the payment module (Midtrans) is enabled in **Settings → Payment**, students see a
**Pay online** button on the bill details (virtual account, e-wallet/QRIS, or card). The bill becomes paid automatically
once the payment is confirmed. Finance staff monitor it in the **Payment transactions** menu.

### 4.7 Announcements

The **Academic → Announcements** menu (BAAK, kaprodi, admin). The **New announcement** button:

- *Title*, *Message* (required).
- Targets: *Study program* (empty = all programmes), *Intake year* (students only), *For* (Everyone,
  Students, Lecturers). Every target field that is filled in must match. Users with a limited scope
  (e.g. a kaprodi) must choose one of their programmes.
- *Publish at* (date & time): the notification is sent when the publish time arrives. *Show until* (empty = indefinitely).
- *Show on the public website*: it also appears on the campus site.
- *Image* (JPG/PNG/WEBP/GIF, max 2 MB) and *Attachment* (PDF, Office, image, ZIP, max 10 MB). An attachment
  can only be downloaded by the announcement's recipients, or by anyone if it is shown on the public website.

Announcements appear in the recipients' dashboard widget and on the **Announcements** page (the *See all* link).

### 4.8 Extended features

#### Lecturer questionnaire (EDOM)
- **EDOM questions** (Master data): already contains 8 sample questions (Pedagogical, Professional,
  Personality, Social, Assessment). Add with **Add question**: *Question*, *Group*,
  *Order*, *Active*. An inactive question is no longer asked; old results remain.
- Open the questionnaire in **Settings → Academic → Lecturer questionnaire (EDOM)**.
- The **EDOM summary** (staff) and **Questionnaire results** (lecturers, their own classes only): the average per class × lecturer
  (scale 1–5), the number of respondents, and the **Details** per question with suggestions. Results only appear when
  the number of respondents reaches the minimum; below it, "Not enough respondents" is shown.

#### PMB (new-student admissions)
1. **Admission waves** (Master data) → **Add wave**: *Wave* (name), *Intake year*,
   *Registration opens*, *Registration closes*, *Registration fee (Rp)* (empty/0 = free), *Notes*
   (shown on the public form), *Active*. The public form is only open when there is an active wave whose
   dates include today. A wave that already has applicants cannot be deleted; deactivate it.
2. Prospective students register on the site (see [section 7](#7-the-public-website)) and receive a registration number
   (e.g. `PMB2027-0001`).
3. The **Admissions** menu shows applicants according to the programme scope (by first choice). The **View form** button
   opens the public form. Click **Open** to check the data and files (passport photo, diploma/certificate; stored
   privately).
4. Click **Mark verified** after the files have been checked.
5. The decision: choose *Accept into program* (must be one of the applicant's choices), fill in a *Note*
   (optional, sent to the applicant), click **Accept**, or click **Reject**. The applicant is notified by email.
6. For accepted applicants, click **Enrol as student**. The NIM is suggested automatically (intake year + programme code +
   sequence number) and may be changed to fit the NIM pattern. The system creates the student record (active status) with a sign-in
   account, then shows the temporary password once.

Applicant statuses: *New*, *Verified*, *Accepted*, *Not accepted*. A kaprodi can only view.

#### Graduation & yudisium
1. **Graduation periods** (Master data) → **Add period**: *Period*, *Ceremony date*, *Venue*,
   *Registration opens*, *Registration closes*, *Notes*, *Active*.
2. Students register from the **Graduation** menu (see [section 6](#6-student-and-lecturer-portals)).
3. In **Graduation & yudisium**, the **Decide** action: choose **Approve** or **Reject**, fill in a *Note* (shown to the
   student).
4. The **Yudisium** button: fill in the *Yudisium decree number* and *Yudisium date*. Every participant with the Approved status
   in that period (within your scope) who has not yet had a yudisium is given the decree, the final GPA and predicate, and their
   student status becomes **Graduated**.
5. The **Diploma number** action for participants who have had a yudisium, then **Print diploma**. The **Print list** button
   contains the *Graduation participants* list and *Print diplomas of all graduates* per period.

The predicate is calculated from the GPA: above 3.50 *With honours*; 3.01–3.50 *Very satisfactory*; 2.76–3.00
*Satisfactory*. A participant who has had a yudisium cannot be changed or deleted.

#### Alumni & tracer study
The **Alumni & tracer study** menu shows graduates (status Graduated) in scope, whether they have filled in the
tracer, and the indicators: *Response rate*, *Absorbed* (employed, self-employed, or in further study),
*Average waiting time* and *Field relevant*. Filter those who have not filled it in to contact them; export for
reports.

### 4.9 Importing data from Excel/CSV

Available on the **Lecturers**, **Students**, **Courses** and **Classes** pages for users with the
import permission (default: BAAK and admin). Click **Import**, then:

1. **Download the Excel template** or **Download the CSV template**.
2. Fill in the template according to the column instructions (programme code, the advisor's NIDN, schedule format, and so on).
3. Choose **Import from file…**, upload, check the preview, then run it.

Important notes:

- Students are matched by NIM, lecturers by NIDN/NIDK/NUPTK/NIP, courses by programme + code, classes by
  term + course code + class name. Rows that already exist are updated.
- Sign-in accounts are created automatically. Without a password column, the initial password is random; after the import, tick
  the rows in the table then choose **Create passwords & download account list**.
- The class schedule format: `Senin 07:30-09:10 R101; Rabu 10:00-11:40`. A clashing schedule is rejected. When
  updating a class, lecturers and schedules are only added.
- **Import old grades…** is only for terms **before** the active term (migration from an old system). For each
  term, an approved KRS and a class with locked grades are created, which flow into the grade report, transcript and
  GPA.

The general import steps are explained in the [General admin guide](00-general-admin.md), the *Import & export* section.

### 4.10 Neo Feeder (Reporting)

The **Reporting → Neo Feeder** menu (BAAK, admin) sends data to Neo Feeder PDDikti.

1. Set up the connection in **Settings → Neo Feeder**: *Neo Feeder address*, *Username*, *Password* (the Connection card),
   the *Default region ID* (Mapping), and automatic sync (Schedule: *Disabled*, *Daily*, *Weekly*).
2. On the Neo Feeder page, click **Test connection**.
3. Click **Pull reference data** (religions, regions, admission paths, etc.) so the student form has
   Feeder region and admission-path choices.
4. Choose the term and the data to send. The order is: Study programs → Courses → Lecturers → Students → Classes
   → Class lecturers → Class participants (approved KRS) → Course grades (those that have been published)
   → Student activity (AKM) → Graduated/left students.
5. Run a **Dry run** first: it checks data completeness without sending. Fix data with errors
   (e.g. "Data incomplete: …").
6. **Check differences** compares the application's data with the data in Feeder without changing anything.
7. Click **Start sync**. The process runs in the background; see **Sync history** and the **Per-row log**.
   Rows with errors can be repeated with **Retry**.

> The Neo Feeder page itself shows a note that this module has so far only been tested against simulated Feeder responses.
> Always run a dry run and check the result in Feeder before a full sync.

Programmes are matched by PDDikti code and lecturers by NIDN, so make sure both are correct.

### 4.11 Website pages

The **Website → Website pages** menu: static pages of the public site (profile, vision-mission, history, etc.).
The **Add page** button: *Title*, *Address (slug)* (empty = generated from the title; e.g. `visi-misi` →
`/halaman/visi-misi`), *Menu order*, *Content* (text editor), *Cover picture*, *Show in menu*, *Published*.
Turn off *Published* to save as a draft. The **View website** button opens the site in a new tab.

After installation there is already a **Profile** page containing a History/Vision/Mission skeleton with the **draft** status. Complete its
content then turn on *Published*.

## 5. Main workflows

### 5.1 The cycle of one term

| Step | Who | Menu |
|---|---|---|
| 1. Create the term, fill in the KRS & add/drop dates, **Make active** | BAAK | Master data → Terms |
| 2. Open classes (or **Copy from last year**), set lecturers & schedules | BAAK/kaprodi | Academic → Classes |
| 3. Create bulk UKT/SPP bills | Finance | Finance → Bills → Bulk billing |
| 4. Students pay; finance verifies | Students, finance | My bills; Payment verification |
| 5. Students fill in and submit the KRS | Students | My academics → My study plan |
| 6. The academic advisor approves or returns | Lecturers | Teaching → Advisees |
| 7. Add/drop during the revision period | Students, advisors | My study plan → Change (add/drop) |
| 8. Attendance at every meeting | Lecturers | Teaching → My classes → Take attendance |
| 9. (Optional) Open EDOM | BAAK | Settings → Academic → EDOM |
| 10. Enter grades, **Lock & publish** | Lecturers | My classes → Grades |
| 11. Students see the grade report & transcript | Students | Grade report, Transcript |
| 12. Send to Neo Feeder | BAAK | Reporting → Neo Feeder |

Monitor progress on the dashboard (*Study plans approved* and *Grades locked*). When the paid-in-full requirement is on, steps 3–4
must be finished before step 5, unless the student has been given a dispensation.

### 5.2 The KRS flow in detail

1. The student opens **My study plan**; a draft KRS is created automatically together with its credit limit.
2. In the **Offered classes** card, click **Take** on the chosen class. The class goes into **Chosen classes**;
   click the cross icon to cancel it.
3. Click **Submit** and confirm. The academic advisor receives a notification.
   - If *Require academic advisor approval* is turned off, the KRS is **Approved** immediately.
4. Before it is decided, the student can click **Withdraw** to return it to draft.
5. The academic advisor opens the KRS (from **Advisees** → **Open**). The **Advisor approval** card shows the GPA,
   the credits already graded, and the semester number. Fill in a *Note* (required when returning), then **Approve** or
   **Return**. The Advisees page also has **Approve selected** to approve many KRS
   at once.
6. A returned KRS can be corrected and submitted again. An approved KRS can be printed (**Print study plan**).
7. During the revision period, the student can click **Change (add/drop)** on an approved KRS. The KRS goes back
   to draft and must be submitted and approved again.

![Phone view](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/mobile.png)

### 5.3 From PMB to becoming a student

Create a wave → prospects register on the site → **Mark verified** → **Accept**/**Reject** (an automatic
email) → **Enrol as student** (NIM + account) → complete the student data (curriculum, academic advisor) in the
Students menu → the new student can fill in a KRS.

### 5.4 Graduation

Create a graduation period → students who qualify then **Register for graduation** → staff **Decide** (Approve) →
**Yudisium** (the status becomes Graduated) → fill in the **Diploma number** → **Print diploma** → graduates fill in the
**Tracer study** → monitor it in **Alumni & tracer study**. Also fill in the yudisium/diploma decree number on the student record
before sending graduate data to Feeder (the yudisium fills in the decree automatically).

### 5.5 Feeder reporting

Pull the reference data → complete the required data (biological mother's name, NIK, region, Feeder admission path, programme code,
NIDN) → dry run → fix errors → check differences → start sync → retry errors.

## 6. Student and lecturer portals

### 6.1 Students

Sign in with the **NIM** and the temporary password from the campus, then change the password. The **My academics** menus:

| Menu | Contents |
|---|---|
| My study plan | The KRS status, *Credits taken / limit*, *Last term GPA*, the academic advisor, the advisor's note; take classes, submit, withdraw, add/drop, **Print study plan** (once approved). |
| My attendance | Attendance per class (P/E/S/A per meeting) and the percentage; red when below the limit. Shown once the KRS is approved. |
| Self check-in | Enter the code from the lecturer or scan the QR, click **I am present**. |
| Grade report | Choose a term; courses, letter, weight, *GPA (term)*, *GPA*, *Passed credits*. Grades only appear after the lecturer has locked them; before that it says *Not published*. The **Print** button. |
| Transcript | All courses that have been graded (a red row = not passed), the GPA, passed credits. The **Print** button. |
| My bills | A list of bills and the balance not yet paid. Open a bill to see the details, the destination account, and **Pay by transfer**: fill in the amount (instalments allowed), the *Transfer date*, upload the *Transfer proof* (JPG, PNG or PDF, max 4 MB), click **Send proof**. Or **Pay online** when available. |
| Lecturer questionnaire | One row per lecturer per class in the active term's KRS. Click **Fill in**, choose a score of 1–5 for each question, fill in the *Suggestions for the lecturer* (optional), **Send**. Each questionnaire can only be filled in once and the answers are anonymous. |
| Graduation | A list of the *Graduation requirements* (active status, passed credits, GPA and, if required, no unpaid bills) with your values. When all are met and the period is open, fill in the *Thesis title* then **Register for graduation**. |
| Tracer study | Only for graduates. Fill in the current status, job/business or further study, contact & suggestions, then **Send**. Can be **Updated** any time. |

Announcements for you appear on the dashboard and the Announcements page.

### 6.2 Lecturers

Sign in with the NIDN (or the registered NIDK/NUPTK/NIP). The **Teaching** menus:

| Menu | Contents |
|---|---|
| My classes | The classes you teach in the active term (meetings/plan, number of participants). From here open **Take attendance** and **Grades**. |
| Advisees | Your advisee students; filter by term and KRS status; tick submitted KRS then **Approve selected**, **Open** one KRS, or see an advisee's **Transcript**. |
| Questionnaire results | The average student ratings for your classes and anonymous suggestions, only when there are enough respondents. |

If the message "Your account is not linked to a lecturer record" appears, ask the academic office to check your lecturer record.

## 7. The public website

![Campus website](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/home.png)

The pages available:

| Address | Contents |
|---|---|
| `/` (Home) | The 3 latest public announcements, a list of study programmes with accreditation, campus figures (active students, lecturers, programmes), a call to sign in to SIAKAD. |
| `/pengumuman` | A paginated list of announcements marked *Show on the public website* that have been published and have not ended. |
| `/pengumuman/{number}` | An announcement's details, image, **Download attachment**, and other announcements. |
| `/halaman/{slug}` | A static page that has been published. |
| `/kontak` | The address, phone, email, website (from Settings → General → Identity), service hours, WhatsApp, and a map (from Settings → Campus → Website contact). |
| `/pmb` | The new-student registration form. If no wave is open, it says "Registration is currently closed". |
| `/pmb/status` | Check registration status with the registration number and date of birth. |

The site's main menu contains Home, the pages marked *Show in menu*, Announcements, Contact, and **PMB**
(only while a wave is open).

The **PMB form** asks for: personal data (full name, NIK optional, gender, place & date of birth,
biological mother's name), contact (email, phone/WhatsApp number, address), previous school (school, year of graduation),
programme choices (Choice 1 required, Choice 2 optional and must be different, class), files (passport photo
JPG/PNG/WebP max 2 MB, diploma/certificate PDF/JPG/PNG max 5 MB, both optional), and a declaration tick.
After registering, the registration number is shown and sent to the email. To prevent abuse, the number of
registrations and status checks from one device is limited; if "Too many attempts" appears, wait a
few minutes.

**Theme choices** (change in Settings → Appearance → Theme, see the [General admin guide](00-general-admin.md)
section *Themes & site appearance*):

| Theme | Look | Theme options |
|---|---|---|
| Classic Academic (`classic`) | Formal: deep navy and gold, serif headings, a top utility bar, dated announcements, breadcrumbs and a sidebar on inner pages. | Hero title, Hero tagline, Hero style (dark/light blue), Show campus figures, Show announcement bar, Announcement text |
| Modern (`modern`) | A gradient hero, a translucent header, bento-style campus figures, picture announcement cards, study-programme cards, a SIAKAD sign-in call to action. | Hero title, Hero subtitle, Show campus figures, Show the SIAKAD sign-in call to action, Sign-in call title, Sign-in call text |
| Minimal (`minimal`) | A calm editorial style: large serif headlines, off-white paper, hairline rules, announcements like a magazine list with dates in the margin. | Front page title, Small label above the title, Show campus figures, Show study programmes, Drop cap on articles |
| Portal (`portal`) | A news-portal look: a utility top bar, a featured announcement with a side column, a dark campus-figures band, dated announcement rows, a study-programme grid. Forest green and gold. | Hero title, Hero subtitle, Show campus figures, Show the SIAKAD sign-in call to action, Sign-in call title, Sign-in call text, Use the institution brand colours |
| Executive (`executive`) | A corporate look: a dark hero with large type, a floating campus-figures strip, a clean study-programme list, an announcement grid. Charcoal, violet and teal. | Hero title, Hero subtitle, Show campus figures, Show the SIAKAD sign-in call to action, Sign-in call title, Sign-in call text, Use the institution brand colours |
| Admission (`admission`) | Admissions first: a warm hero with the Admissions button, a study-programme finder (filter by level and keyword), campus-figure cards, a rounded footer. Rose and amber. | Hero title, Hero subtitle, Show campus figures, Show the SIAKAD sign-in call to action, Sign-in call title, Sign-in call text, Use the institution brand colours |

All three support right-to-left writing (Arabic). If the campus already has its own site, set the
*Public website mode* in Settings → Appearance → Public website (disabled, or redirect to the campus site).

## 8. Siakad-specific settings

### 8.1 Settings → Campus

| Card | Fields | Meaning |
|---|---|---|
| Institution identity | Institution code (PDDikti), Institution name, Abbreviation | Used on the headers of the KRS, grade report, transcript, and in Feeder sync. The institution code is 6 digits, e.g. 041001. |
| Website contact | Service hours, WhatsApp number, Map (embed link) | Shown on the public site's Contact page. For the map: in Google Maps choose Share → Embed a map, copy the address inside `src="…"` (must be https). OpenStreetMap also works. |
| Diploma | City of issue; Position, Name, NIP/NIDN of signatory 1 (default position "Rector"); signatory 2 (optional) | Used when printing diplomas. |

### 8.2 Settings → Academic

| Card | Fields | Default | Meaning |
|---|---|---|---|
| Students | NIM pattern (optional) | empty | A regular expression to validate the NIM, e.g. `[0-9]{10}`. Applies on the student form and on **Enrol as student** from PMB. |
| Lectures | Default number of meetings | 16 | Including midterms and finals; used as the teaching lecturer's planned meetings. |
| | Minimum attendance for finals (%) | 75 | Below this limit a student is marked as not meeting the finals requirement. |
| Grades | Default grade scale | A=85=4.00 … E=0=0.00 | One line per `letter=minimum score=weight`. Letters are unique, the lowest line is at least 0, the weight is at most 4. A programme can have its own scale. |
| | Default grade components | Attendance=10=attendance, Assignments=20, Midterm=30, Finals=40 | One line per `name=weight`; add `=attendance` to have it filled from attendance. The total must be 100. Used when a class first opens its grades page. |
| | Repeated courses | Best grade | The grade used in the transcript and GPA when a course is taken more than once (*Best grade* or *Latest grade*). |
| | GPA only from passed courses | disabled | When on, courses below the programme's passing grade are not counted in the GPA. |
| Graduation | Minimum GPA | 2.00 | A requirement to register for graduation (besides the programme's credits to graduate and the active status). |
| | Require all bills to be paid | on | A student with an unpaid bill cannot register for graduation. |
| Lecturer questionnaire (EDOM) | Open the questionnaire | disabled | Opens the questionnaire for the active term. |
| | Must be filled in before viewing the grade report | disabled | The active term's grade report (and that term's grades in the transcript) are hidden until all questionnaires are filled in. Only applies when the questionnaire is open. |
| | Minimum respondents for results to show | 3 | Protects confidentiality: classes with fewer respondents do not have their results shown. |
| KRS | Require academic advisor approval | on | When turned off, a submitted KRS is approved immediately. |
| | KRS requirement: UKT/SPP paid | disabled | When on, a KRS can only be submitted once that term's UKT/SPP bill is paid or a valid dispensation exists. Students without a UKT/SPP bill are not blocked. |
| | Credit limit by GPA | 3.00=24, 2.50=21, 2.00=18, 0=15 | One line per tier: `minimum GPA=maximum credits`. |
| | Credit limit without GPA or curriculum package | 20 | For new students who do not yet have a curriculum. |
| Finance | Destination transfer account | empty | Shown to students when paying (bank name, account number, account holder). |
| | Default due date (days) | 30 | The distance of the due date from the date the bill is created. |

The **Campus** category can be opened by users who may edit study programmes; the **Academic** category can be
opened by users who may edit student data. With the default roles, this means admins, BAAK and
kaprodi.

Categories from related modules: **Neo Feeder** (connection, mapping, schedule), **Payment** (Midtrans), and
**Self check-in** (default session length, code rotation, location restriction and radius).

## 9. Notifications

| Notification | Recipients | When |
|---|---|---|
| An advisee's KRS submitted | The academic advisor | A student submits a KRS (when advisor approval is on). A link to the Advisees page. |
| My study plan approved / returned | The student | The academic advisor (or BAAK) approves or returns the KRS, with their note. |
| Campus announcement | Targeted students and lecturers whose accounts are active | The announcement's publish time arrives. The check runs automatically every 5 minutes through the scheduler; announcements that have ended are not sent. |
| PMB email | The applicant (to the email filled in) | On registering (the registration number), on acceptance, and on rejection. |

The first three notifications appear on the bell icon and can also be sent by email. Each user can choose their
channels in *Notification settings* (see the [General admin guide](00-general-admin.md) section *Notifications*).
Scheduled announcement notifications and scheduled Feeder sync need the server's scheduler (cron) to be running.

There are no automatic notifications for new bills, payment verification, attendance, grades or graduation;
inform people through an announcement if needed.

## 10. FAQ and common problems

**A student does not see the My study plan / Grade report menus.**
Personal menus only appear when the account is linked to a student record. The account is created automatically when the student record
is saved; use the account whose username is that NIM, not another account.

**A student forgot the password or has not received one.**
BAAK opens Academic → Students, the **Reset password** action, then hands over the temporary password that
appears. For many students, tick them then **Create passwords & download account list**.

**"Outside the KRS period".**
Today's date is outside the active term's *Enrolment opens–closes* and *Add/drop opens–closes*. Fix the
dates in Master data → Terms, or ask BAAK to edit the KRS.

**"Only students with the active status can fill in a KRS."**
The student's status is on leave/inactive. Change it with the **Change status** action if they are indeed active again.

**"No classes have been opened for your programme this term."**
There are no classes for the student's programme in the active term. BAAK/kaprodi need to create classes, or
the active term is not correct.

**A student's credit limit did not change after the settings were changed.**
The credit limit is calculated when the KRS is first created. Set the credit-limit table before the KRS period starts.

**An academic advisor does not receive their students' KRS.**
Make sure the *Academic advisor* field on the student record is filled in and the lecturer account is linked (the lecturer can see the
Advisees menu).

**"The KRS cannot be submitted yet: this term's UKT/SPP bill is not yet paid".**
The paid-in-full requirement is on. The student pays the bill, or finance adds a **KRS dispensation** that is still valid.

**Grades do not appear on the grade report.**
Grades only appear after the lecturer clicks **Lock & publish**. If mandatory EDOM is on, the student must fill in
all questionnaires first.

**"Grades are incomplete for: …" when locking.**
Some participants still have no final score. Complete all components and save.

**A lecturer entered a wrong grade after locking.**
Contact BAAK to **Unlock** with a reason. After correcting, the lecturer locks again.

**"Components cannot be changed because grades have started to be filled in".**
Components can only be changed before the first grade is entered. Clear the grades already entered and save if you
really need to change the components.

**A schedule cannot be added because of a clash.**
See the *Schedule clash* card: change the room, time or lecturer.

**Data cannot be deleted.**
Data that is still in use (e.g. a programme with students, a student with a KRS, a class that has been taken)
is protected. Deactivate it or change its status instead.

**A bill cannot be cancelled.**
A bill that already has a payment (accepted or awaiting verification) cannot be cancelled.

**"The amount exceeds the outstanding balance".**
The payment amount is limited to the outstanding balance minus payments still awaiting verification.

**Bulk billing skips many students.**
A student is skipped if they already have a bill of the same type in that term, have no matching rate
(check the programme, intake year, UKT group and the rate's *Active* status), or their status is not active.

**A student cannot register for graduation.**
See the list of *Graduation requirements* in the Graduation menu: the status must be active, the passed credits sufficient, the GPA sufficient and (if
required) no unpaid bills. The graduation period must also be active and its registration dates
must include today.

**The PMB form is closed.**
Make sure there is a wave with *Active* on and the registration start–end dates include today.

**A PMB applicant does not receive an email.**
Check the server's email settings (see the General admin guide) and that the applicant's email address is correct. The applicant
can still check their status at `/pmb/status`.

**The Feeder region/admission-path choices are empty.**
Click **Pull reference data** on the Neo Feeder page first.

**The Profile page does not appear on the site.**
The default page is still a draft. Open Website → Website pages, edit it, and turn on *Published*.

**A student sees "The questionnaire is not open yet".**
Turn on *Open the questionnaire* in Settings → Academic → Lecturer questionnaire (EDOM).
