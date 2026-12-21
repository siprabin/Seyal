# Seyal user guide

How each part of Seyal works, for admins, managers, HR and team members. The app also has a printable **Help** guide in the top bar. Back to the [README](../README.md).

The full guide is built in: click **?** in the top bar for the **Help guide** (printable) or to replay the tour. The essentials:

<details>
<summary><b>Roles, HR access and permissions</b></summary>

| Role | Default access |
|---|---|
| **Super Admin** | Everything: settings, roles & permissions, users, audit log, publishing appraisals, HR and payroll |
| **Senior Management** | All projects and people, clients, reports, audit log |
| **Department Head** | All projects and people in their department, clients, reports |
| **Project Manager / Team Lead** | Creates projects and clients; full control of the projects they manage; reports for their team |
| **Team Member** | Projects they belong to; moves their own tasks; logs their day; their own leave, claims, payslips and letters |
| **Client** | Read-only client portal for their own projects |

**HR access** is set per person on their user page by the Super Admin, whatever their role: *View HR records*, *View and manage HR records* (records, onboarding, attendance, leave, letters) or *Manage HR records and payroll* (also salaries and payroll). Managers never see salaries; they see only blood group and emergency contacts in a person's record, and approve their team's leave and claims.

ID and bank numbers are masked until someone clicks *Show full numbers*, which is written to the audit log. Salaries, payslips and letters are stored encrypted, and opening a salary is recorded.

**Weightage (1–5)** marks how big or important a task is; project progress and performance scores are weighted by it. **Due-date changes** need a reason and are listed under *Audit Log → Only due-date changes*.
</details>

<details>
<summary><b>Daily work: My Day and Team Day</b></summary>

**My Day (everyone)**
1. **Start Day** records the start time (and the location, if switched on).
2. **Log work** for each piece of work: task (or *Other work*), what you did, hours, blockers and optionally a new task status. Switch on **"I used AI for this work"** to record the tools, minutes, purpose, time saved and quality.
3. **Close Day** shows a summary to confirm. The day is then locked, emailed to your manager and posted to Teams.

**Team Day (managers)** shows who is working, closed, auto-closed, not started, on leave or started late, with hours and AI time. Managers can reopen a closed day (with a reason) or mark someone on leave.

Time is entered as **hours + minutes** (*1 h 20 min*), never as decimals; Excel exports keep decimal hours so totals add up.

**Automatic jobs** (times in *Settings → Daily work*):

| Default | What happens |
|---|---|
| 11:00 | "Start your day" reminder (also the cut-off for *late start*) |
| 19:00 | "Close your day" reminder |
| 19:30 | Team digest to each manager; team summary to Teams |
| 23:30 | Open days are auto-closed and flagged; people who never started are flagged |
| daily | Leave credits; after 01:00 the nightly database backup |

Nothing is sent on non-working days or holidays, and nothing is sent twice.

**Location** (*Settings → Daily work*): *Off* (default), *Ask* or *Required*. Browsers share location only over **HTTPS** (or `localhost`), laptops are much less accurate than phones, and it is a signal, not proof. Tell your team in writing that location is recorded and follow your local data-protection law.
</details>

<details>
<summary><b>Performance, ratings, reviews and appraisals</b></summary>

- **Project Pulse:** one card per project with % done, target vs **forecast** date (from the last 4 weeks' pace) and 🟢 *On track* / 🟡 *At risk* / 🔴 *Off track*.
- **Task ratings:** when a task is done, the assignee's **direct manager** rates quality 1–5; on-time comes from the due date.
- **Weekly reviews:** managers rate each direct report's week 1–5 with comments.
- **Performance score (0–100)** = Σ(weightage × quality × on-time) ÷ Σ(weightage × 5) × 100. A late task counts at 70% by default (*Settings → Performance*).
- **Appraisals:** *Draft* → *Finalised* (figures frozen) → *Published* (the employee is emailed, reads and acknowledges it). **Employees see their scores only after publication.**
</details>

<details>
<summary><b>Employee records and onboarding</b></summary>

- Every employee fills in their details under *their name → My employee details* and sends them to HR. HR verifies them, asks for changes or locks them; *Employee records* lists everyone with their status and exports to Excel.
- **Onboarding → New joiner** creates the user, their employment details and checklist in one step, and emails a link to set their password. People with payroll access can add the salary and send the **offer letter** at the same time; the joiner accepts or declines it from the link.
- Checklists (joining and exit) have steps for the employee, HR, the manager or IT, with due dates; some steps tick themselves, for example when the employee's details are verified.
</details>

<details>
<summary><b>Leave and attendance</b></summary>

- **Leave:** employees apply from **Leave** (full or half days) and see their balance; the request goes to their manager, who approves or rejects it in one click. HR sets the leave types (yearly or monthly credits, carry forward, paid or unpaid, work-from-home types that count as working days), adjusts balances and sees every request.
- **Attendance:** Start Day and Close Day count for everyone. A day is present, a half day or absent from the hours between Start and Close (thresholds in the attendance settings). Employees ask for a **day correction** when they forgot to start or close.
- The **monthly sheet** (*Attendance*) shows everyone's days with paid and unpaid totals. HR can change a day (recorded) and **locks the month** before running payroll. Holidays are managed there too.
</details>

<details>
<summary><b>Salaries, payroll and payslips</b></summary>

- **Salaries:** add a salary from a date and fill it from the **annual CTC** or the **take-home pay**; Seyal splits it into the components (set in *Salary components*). Revisions keep the history. The page shows take-home, employer cost and an income-tax estimate.
- **Payroll:** pick a month (its attendance must be locked), check each person (paid days, adjustments such as bonus or deductions, expense claims and loan repayments added automatically), approve and **lock**. Optionally a second person must approve. Exports: register, bank transfer sheet and the country's statutory files.
- **Payslips:** published when the month is locked. Employees find them under *My salary* with a yearly statement; each prints or saves as PDF.
- **Countries:** the company country is chosen at install. **India** is built in (PF, ESI, professional tax by state, income tax under the new and old regimes, with ECR, ESI, PT and TDS exports and Form 16 data). **UAE and Saudi Arabia** add end-of-service gratuity, the UAE WPS salary file and ready-made pension and GOSI rules. Any other country: add the contributions and tax slabs under *Payroll → Statutory rules*, or switch on an outside **payroll provider** and import their results.
- The built-in rates are a starting point: check them with your accountant before the first real payroll and each year.
</details>

<details>
<summary><b>Expense claims, loans and HR letters</b></summary>

- **Expense claims:** employees add a claim with the receipt; the manager approves it and it is paid with the next salary.
- **Loans and advances:** employees ask (or HR adds one); HR approves it with a monthly instalment and the first month, and each payroll takes the instalment back until it is repaid. An advance is taken back in one go.
- **HR letters:** *Letters → Issue a letter*: choose the person and the letter, fill in the few details, check and edit the text, and issue it with a reference number. Employees find their letters under **Letters**. HR can keep a letter internal, withdraw it with a reason and change every template under *Letters → Templates*.
</details>

<details>
<summary><b>Client portal, reports and backup</b></summary>

- **Client portal:** on a client's page, *Client portal access → Add a portal login*. Clients see only their own projects' progress, status, dates and milestones, never hours, ratings, files or staff details.
- **Reports:** timesheets, AI usage, project status, performance and attendance, exported to **Excel**, **CSV** or **PDF** (*Save as PDF* in the print dialog).
- **Backup:** *Settings → Backup → Back up now* creates a full SQL dump (`.sql.gz`); the nightly backup keeps the last 14. **Download attachments (ZIP)** saves uploaded files, including employee documents. Employee details, salaries and documents can be read only with the `app_key` from the same `config/config.php`, so keep a copy of that file with your backups.
- **Restore:** create an empty database, import the `.sql.gz` file (phpMyAdmin → *Import*, or `gunzip < backup.sql.gz | mysql -u seyal_user -p seyal`), point `config/config.php` at it, and copy the attachments back into `uploads/`.
</details>

---

## Languages

Seyal is fully translated into **9 languages**, so people in your team can each use it in the language they are most comfortable with:

| # | Language | Native name | Code | Script / direction |
|---|---|---|---|---|
| 1 | English | English | `en` | Latin, left-to-right (default) |
| 2 | Hindi | हिन्दी | `hi` | Devanagari, left-to-right |
| 3 | Tamil | தமிழ் | `ta` | Tamil, left-to-right |
| 4 | Kannada | ಕನ್ನಡ | `kn` | Kannada, left-to-right |
| 5 | Telugu | తెలుగు | `te` | Telugu, left-to-right |
| 6 | Malayalam | മലയാളം | `ml` | Malayalam, left-to-right |
| 7 | Arabic | العربية | `ar` | Arabic, **right-to-left** |
| 8 | German | Deutsch | `de` | Latin, left-to-right |
| 9 | Spanish | Español | `es` | Latin, left-to-right |

- The default language for the company is chosen in the installer and can be changed in *Settings*.
- Each user picks a language from the menu in the top bar (also on the login page and the client portal). Emails are sent in the recipient's language.
- Arabic mirrors the whole layout (menu, tables, charts, emails, exports).
- Fonts for every script are bundled, so it works offline.
- Translations live in `lang/<code>.php` — English on the left, translation on the right. Missing lines fall back to English.

**Improving a translation or adding a language**

1. Copy an existing file, e.g. `lang/de.php` → `lang/fr.php`, and translate the right-hand side. Keep placeholders such as `:name` and `:date` unchanged.
2. Add the language to `SUPPORTED_LANGS` (and `LANG_ENGLISH_NAMES`, and `RTL_LANGS` if it is right-to-left) in `app/i18n.php`, and to `$installLangs` in `install/index.php`.
3. Check completeness and placeholders:
   ```bash
   php tools/i18n_check.php              # summary for all languages
   php tools/i18n_check.php --lang=fr    # list missing strings
   ```

The translations were prepared by the project authors; reviews and corrections from native speakers are very welcome.
