<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/img/logo-white.svg">
    <img src="assets/img/logo.svg" alt="Seyal" height="72">
  </picture>
</p>

<h3 align="center">Plan the work. Track the day. Grow the team.</h3>

<p align="center">
  Free, open-source <b>project management and HR</b> in one self-hosted app.<br>
  Projects, tasks and daily work for managers and their teams, with leave, attendance, payroll and payslips built in.
</p>

<p align="center">
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-green.svg" alt="License: MIT"></a>
  <img src="https://img.shields.io/badge/PHP-8.1%2B-777bb4" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/MySQL%20%2F%20MariaDB-supported-00758f" alt="MySQL / MariaDB">
  <img src="https://img.shields.io/badge/languages-9-blue" alt="9 languages">
</p>

<p align="center">
  <a href="#features">Features</a> ·
  <a href="#screenshots">Screenshots</a> ·
  <a href="#quick-start">Quick start</a> ·
  <a href="docs/INSTALL.md">Installation</a> ·
  <a href="docs/USER_GUIDE.md">User guide</a> ·
  <a href="#support">Support</a>
</p>

![Seyal Project Pulse: project health, today's attendance, overdue tasks and weekly AI usage](docs/screenshots/project-pulse.png)

## Why Seyal?

- **Managers** see every project's health, who is working today and how each person is performing.
- **Team members** plan their day, log their work, apply for leave and open their payslips.
- **HR** keeps employee records, attendance, leave, salaries, payroll and letters in the same place.

It is plain PHP and MySQL: no Composer, no Node.js, no build step. It runs on a laptop, an office server, a VPS or ordinary shared hosting. *Seyal* (செயல், **SAY-yal**) is Tamil for *action*.

## Features

**Project management**
- Projects, tasks and subtasks with priority, weightage and due dates; list view and drag-and-drop **Kanban board**
- **My Day:** start the day, log work per task (hours, blockers, AI usage), close the day; the summary goes to the manager
- **Team Day** and **Project Pulse:** who is working, project health against the target date, overdue tasks
- **Performance:** task ratings, weekly reviews, performance scores and appraisals
- **Team chat** with channels, project chats and direct messages

**HR and payroll**
- **Employee records** that employees fill in and HR verifies, all encrypted; onboarding and exit checklists; org chart
- **Leave and attendance:** leave types and balances, manager approval, holidays and a monthly attendance sheet
- **Salaries and payroll:** a monthly payroll run from attendance, with approval, lock and **payslips** for every employee
- **Country rules:** India (PF, ESI, professional tax, income tax), UAE and Saudi Arabia, your own rules for other countries, or results imported from a payroll provider
- **Expense claims, loans and salary advances**, and **HR letters** (offer, appointment, promotion, experience and more)

**And also**
- Roles and permissions, with separate HR and payroll access
- Reports with Excel, CSV and PDF export, a client portal, email and Microsoft Teams notifications, nightly backups
- **Four designs** in light and dark, **9 languages** (including right-to-left Arabic), and it works on phones

## Screenshots

### Project management

<table>
<tr>
<td width="50%"><b>Kanban board</b><br><img src="docs/screenshots/kanban.png" alt="Seyal Kanban board with tasks in To Do, In Progress, Blocked and Done"></td>
<td width="50%"><b>My Day</b>: log work per task, then close the day<br><img src="docs/screenshots/my-day.png" alt="Seyal My Day with logged work, hours and AI time"></td>
</tr>
<tr>
<td><b>Team Day</b>: who is working, closed or not started<br><img src="docs/screenshots/team-day.png" alt="Seyal Team Day listing people with status, start time and hours"></td>
<td><b>Performance</b>: scores from weightage, quality and on-time work<br><img src="docs/screenshots/performance.png" alt="Seyal Performance table ranking people by score"></td>
</tr>
</table>

### HR and payroll

<table>
<tr>
<td width="50%"><b>Payroll run</b>: paid days, gross, deductions and net pay<br><img src="docs/screenshots/payroll.png" alt="Seyal payroll run with paid days, gross pay, deductions and net pay per person"></td>
<td width="50%"><b>Attendance</b>: the monthly sheet HR locks before payroll<br><img src="docs/screenshots/attendance.png" alt="Seyal monthly attendance sheet"></td>
</tr>
<tr>
<td><b>Leave</b>: approve or reject in one click<br><img src="docs/screenshots/leave.png" alt="Seyal leave requests waiting for approval"></td>
<td><b>Salary</b>: components, take-home and cost to company<br><img src="docs/screenshots/salary.png" alt="Seyal salary page with earnings, deductions and take-home"></td>
</tr>
<tr>
<td><b>Employee records</b>: filled in by employees, verified by HR<br><img src="docs/screenshots/employee-records.png" alt="Seyal employee records with verification status"></td>
<td><b>Payslip</b>: print or save as PDF<br><img src="docs/screenshots/payslip.png" alt="Seyal payslip with earnings, deductions and net pay"></td>
</tr>
<tr>
<td><b>Expense claims</b><br><img src="docs/screenshots/expenses.png" alt="Seyal expense claims with amounts and status"></td>
<td><b>HR letters</b><br><img src="docs/screenshots/letters.png" alt="Seyal HR letters list"></td>
</tr>
</table>

### Designs

Every user picks one of four designs, each in light and dark.

<table>
<tr>
<td width="50%"><b>Glass</b> (default)<br><img src="docs/screenshots/design-glass.png" alt="Seyal in the Glass design"></td>
<td width="50%"><b>Midnight</b><br><img src="docs/screenshots/design-midnight.png" alt="Seyal in the Midnight design, dark"></td>
</tr>
<tr>
<td><b>Studio</b><br><img src="docs/screenshots/design-studio.png" alt="Seyal in the Studio design"></td>
<td><b>Bold</b><br><img src="docs/screenshots/design-bold.png" alt="Seyal in the Bold design, dark"></td>
</tr>
</table>

### Phones and languages

<table>
<tr>
<td width="24%" align="center"><b>On a phone</b><br><img src="docs/screenshots/mobile-my-day.png" alt="Seyal My Day on a phone" width="200"></td>
<td width="38%"><b>Tamil</b><br><img src="docs/screenshots/tamil-dashboard.png" alt="Seyal dashboard in Tamil"></td>
<td width="38%"><b>Arabic</b>, right to left<br><img src="docs/screenshots/arabic-dashboard.png" alt="Seyal dashboard in Arabic"></td>
</tr>
</table>

English · हिन्दी · தமிழ் · ಕನ್ನಡ · తెలుగు · മലയാളം · العربية · Deutsch · Español. Every user picks their own language.

## Quick start

Have PHP 8.1+ and MySQL or MariaDB? Try it on your own computer in a few minutes:

```bash
git clone https://github.com/siprabin/seyal.git
cd seyal
php -S 127.0.0.1:8000 server.php
```

Open **http://127.0.0.1:8000** and follow the installer. To explore with a sample company, use **Settings → Demo data → Load demo data**.

## Installation

| You need | |
|---|---|
| PHP | 8.1 or later, with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `zlib` |
| Database | MySQL 5.7+ or MariaDB 10.3+ |
| Web server | Apache or LiteSpeed (`.htaccess` included), or Nginx |

1. Copy the code into your web folder (`git clone` or download the ZIP).
2. Create an empty database and a database user.
3. Open the site in your browser and follow the installer: database, company, country and the first admin.
4. Set up the scheduler for reminders, leave credits and nightly backups.

**Step-by-step guides** for Windows (XAMPP), Linux, macOS, shared hosting and Nginx, plus email, Microsoft Teams, upgrading and troubleshooting: **[docs/INSTALL.md](docs/INSTALL.md)**.

## Documentation

- [Installation guide](docs/INSTALL.md)
- [User guide](docs/USER_GUIDE.md): roles, daily work, performance, employee records, leave, payroll, claims, loans and letters
- [Contributing](CONTRIBUTING.md): project structure, coding rules and translations

## Support

- **Installation and setup support:** **[fluxosoft.com/contact](https://fluxosoft.com/contact)** — include your operating system or hosting provider, PHP and MySQL versions, and the exact error message or a screenshot.
- **Bugs and feature requests:** open an issue on GitHub.
- **Security issues:** report privately via [fluxosoft.com/contact](https://fluxosoft.com/contact).

## License

Seyal is released under the **[MIT License](LICENSE)**, free for personal and commercial use.

<details>
<summary>Third-party components bundled with Seyal</summary>

These are bundled so the app works offline without a package manager. Each keeps its own license:

| Component | Location | License |
|---|---|---|
| [Bootstrap 5.3](https://getbootstrap.com/) | `assets/vendor/bootstrap/` | MIT |
| [Bootstrap Icons 1.11](https://icons.getbootstrap.com/) | `assets/vendor/bootstrap-icons/` | MIT |
| [Chart.js 4.4](https://www.chartjs.org/) | `assets/vendor/chartjs/` | MIT |
| [SortableJS 1.15](https://sortablejs.github.io/Sortable/) | `assets/vendor/sortable/` | MIT |
| [PHPMailer 6.9](https://github.com/PHPMailer/PHPMailer) | `lib/PHPMailer/` | LGPL 2.1 (see `lib/PHPMailer/LICENSE`) |
| [Noto Sans](https://fonts.google.com/noto) Devanagari, Tamil, Kannada, Telugu, Malayalam, Arabic (via Fontsource) | `assets/fonts/` | SIL Open Font License 1.1 |
| [Inter](https://rsms.me/inter/) (via Fontsource) | `assets/fonts/` | SIL Open Font License 1.1 |
| [Sora](https://fonts.google.com/specimen/Sora), [Space Grotesk](https://fonts.google.com/specimen/Space+Grotesk), [Instrument Serif](https://fonts.google.com/specimen/Instrument+Serif), [JetBrains Mono](https://www.jetbrains.com/lp/mono/) (via Fontsource), used by the themes | `assets/fonts/` | SIL Open Font License 1.1 |

</details>
