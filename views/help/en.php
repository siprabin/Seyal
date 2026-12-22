<?php
/**
 * Seyal help guide — English. Sets $sections for the table of contents (id => title).
 * To translate: copy this file to views/help/<code>.php (e.g. ta.php) and translate the text.
 * Keep the section ids the same.
 */
$sections = [
    'start'     => 'Getting started',
    'day'       => 'Your day: Start, log work, Close',
    'time'      => 'Entering time',
    'ai'        => 'Recording AI use',
    'mytasks'   => 'My Tasks',
    'projects'  => 'Projects and tasks',
    'chat'      => 'Team chat',
    'ask-seyal' => 'Ask Seyal',
    'managers'  => 'For managers',
    'perf'      => 'Performance and appraisals',
    'hr'        => 'Your employee details (HR)',
    'onboarding' => 'Onboarding and exit checklists',
    'leave'     => 'Leave and attendance',
    'expenses'  => 'Expense claims',
    'loans'     => 'Loans and advances',
    'letters'   => 'HR letters',
    'salary'    => 'Salaries',
    'payroll'   => 'Payroll',
    'reports'   => 'Reports and exports',
    'clients'   => 'Clients and the client portal',
    'admin'     => 'For administrators',
    'phone'     => 'Using Seyal on your phone',
    'faq'       => 'Questions and fixes',
    'support'   => 'Getting more help',
];
$who = fn(string $label) => '<span class="badge bg-light text-dark border fw-normal ms-1">' . e($label) . '</span>';
?>

<h2 id="start">Getting started</h2>
<p><strong>Seyal</strong> (செயல், "action") helps your team plan projects, record each day's work, and review performance. A short <strong>guided tour</strong> runs the first time you log in. You can watch it again any time: click the <i class="bi bi-question-circle"></i> button at the top of the screen and choose <strong>Take the tour</strong>.</p>
<ul>
  <li><strong>Log in</strong> with the email and password your administrator gave you. Forgot it? Use <em>Forgot password</em> on the login page. After several wrong passwords the account is locked for 15 minutes.</li>
  <li><strong>Language:</strong> click <i class="bi bi-translate"></i> in the top bar to use Seyal in English, हिन्दी, தமிழ், ಕನ್ನಡ, తెలుగు, മലയാളം, العربية, Deutsch or Español. Your choice is remembered.</li>
  <li><strong>My Profile</strong> (click your picture, top right): phone number, language and password.</li>
  <li><strong>Side menu:</strong> click <i class="bi bi-layout-sidebar"></i> to shrink it to icons; point at an icon to see its name.</li>
  <li><strong>Search or jump to a page:</strong> press <kbd>Ctrl</kbd> + <kbd>K</kbd> (<kbd>⌘</kbd> + <kbd>K</kbd> on a Mac), or click <em>Search</em> at the top of the side menu. Type part of a page name, or a word to search projects, your tasks or people, then press <kbd>Enter</kbd>.</li>
  <li><strong>Theme:</strong> click <i class="bi bi-palette2"></i> in the top bar (on a phone: your picture) and pick <em>Glass</em> (the default, frosted see-through layers), <em>Midnight</em> (dark glow in Seyal blue), <em>Studio</em> (warm paper and ink) or <em>Bold</em> (bright colours), then <em>Light</em> or <em>Dark</em> underneath. Your choice is remembered on this browser.</li>
</ul>

<h2 id="day">Your day: Start, log work, Close</h2>
<ol>
  <li><strong>Start Day</strong> — click the green <em>Start Day</em> button (top bar, Dashboard or My Day) when you begin work. Your start time is recorded. If your company has switched on location, the browser asks to share your location; see <a href="#faq">Questions and fixes</a> if it is not captured.</li>
  <li><strong>Log work</strong> — on <strong>My Day</strong>, add an entry for each piece of work:
    <ul>
      <li><strong>Task</strong> — pick one of your tasks, or <em>Other work (not a task)</em> and describe it.</li>
      <li><strong>What did you do?</strong> — a short description.</li>
      <li><strong>Time spent</strong> — hours and minutes (see <a href="#time">Entering time</a>).</li>
      <li><strong>Task status now</strong> — optionally move the task on, e.g. to <em>Done</em>.</li>
      <li><strong>I used AI for this work</strong> — see <a href="#ai">Recording AI use</a>.</li>
      <li><strong>Blockers</strong> — anything stopping you; your manager sees it in Team Day.</li>
    </ul>
    You can edit or delete entries until the day is closed.</li>
  <li><strong>Close Day</strong> — click <em>Close Day</em>, check the summary, add an optional note and confirm. The day is locked, the summary is emailed to your manager (and posted to Microsoft Teams if set up). If you logged no work, a note explaining why is required (only for roles that log their work).</li>
</ol>
<p>Reminders arrive if you have not started your day by the start time or closed it by the evening. Days left open are closed automatically late at night and flagged. If you need to add something to a closed day, ask your manager to <strong>reopen</strong> it. <strong>My past days</strong> (on My Day) shows your history.</p>

<h2 id="time">Entering time</h2>
<p>Time is always picked as <strong>hours + minutes</strong> — for example <kbd>1</kbd> h <kbd>20</kbd> min — and shown the same way everywhere ("1 h 20 min"). There is no need to convert minutes to decimals.</p>
<ul>
  <li>Use the quick buttons (15 min, 30 min, 1 h…) for common lengths.</li>
  <li>If you pick only minutes, the hours become 0 automatically.</li>
  <li>One entry can be up to 24 hours, and a day cannot total more than 24 hours.</li>
  <li>The same picker is used for AI time, time saved, and a task's estimated time.</li>
</ul>

<h2 id="ai">Recording AI use</h2>
<p>Switch on <strong>I used AI for this work</strong> on a work entry, then fill in:</p>
<ul>
  <li><strong>Which tools?</strong> — e.g. ChatGPT, Gemini, Claude (your administrator manages the list).</li>
  <li><strong>Time using AI</strong> — time spent asking and working with the AI tool (cannot be more than the entry's time).</li>
  <li><strong>Time saved</strong> — your honest estimate of how much time AI saved.</li>
  <li><strong>Used AI for</strong> — coding, debugging/testing, writing, research, design, data analysis, documentation, translation, email or other.</li>
  <li><strong>Quality of the AI output</strong> — 1 (poor) to 5 (excellent).</li>
</ul>
<p>This shows the team and management where AI really helps.</p>

<h2 id="mytasks">My Tasks</h2>
<p>Everything assigned to you across all projects.</p>
<ul>
  <li><strong>Tabs:</strong> Open, Overdue, Due in 7 days, Done (last 30 days). <strong>List</strong> or <strong>Board</strong> view.</li>
  <li><strong>Filters:</strong> search, plus <em>Project</em>, <em>Status</em>, <em>Priority</em> and <em>Due</em>. Each filter lets you tick several values; close the list to apply. <em>Clear filters</em> resets them.</li>
  <li><strong>Add task:</strong> with one project, opens the new-task form directly; with several, pick the project first. New tasks are assigned to you by default, and you come back to My Tasks after saving.</li>
  <li><strong>Change status</strong> straight from the list, or drag cards on the board.</li>
</ul>

<h2 id="projects">Projects and tasks</h2>
<ul>
  <li><strong>Projects</strong> lists the projects you manage, belong to or have tasks in. Open one for its <strong>List</strong>, <strong>Board</strong> and <strong>History</strong>. The task list and board have the same multi-select filters as My Tasks, plus <em>Assignee</em> (including <em>Unassigned</em>). The <strong>List</strong> opens without <em>Done</em> tasks; tick <em>Done</em> under <em>Status</em>, or click <em>Show them</em>, to see them.</li>
  <li><strong>Task details:</strong> assignee, status, priority, <strong>weightage</strong> (1 = very small … 5 = critical; it weights project progress and performance scores), estimated time, start and due dates.</li>
  <li><strong>Changing a due date</strong> on an existing task asks for a reason, which is saved in the history.</li>
  <li><strong>Subtasks:</strong> on a task, type a title in the quick-add row and click <em>Add</em>, or click <i class="bi bi-sliders"></i> <em>More options</em> to open the full form with what you typed already filled in.</li>
  <li><strong>Comments and files</strong> can be added on every task.</li>
  <li><strong>Who adds tasks:</strong> project managers (and above) add and assign tasks. If a project has <em>Team members can add their own tasks</em> switched on, its team members can add tasks too — always assigned to themselves, and without setting the weightage.</li>
</ul>

<h2 id="chat">Team chat</h2>
<p>Open <strong>Chat</strong> in the menu. The red number next to it counts new messages for you.</p>
<ul>
  <li><strong>Channels</strong> are for a topic or a team. Everyone is in <strong>#general</strong>. Use <i class="bi bi-search"></i> to browse and join other channels; managers and above can create new ones with <i class="bi bi-plus-lg"></i>. A <i class="bi bi-lock"></i> private channel can be found and read only by the people in it; anyone in it can add others.</li>
  <li><strong>Projects:</strong> every project has its own chat. You are added to the chats of the projects you are on, and the <strong>Chat</strong> tab on a project page opens it. Everyone who can see the project can read its chat.</li>
  <li><strong>Direct messages</strong> are between two people. Click <i class="bi bi-plus-lg"></i> next to <em>Direct messages</em>, or <strong>Send a message</strong> on someone's page under Users. <strong>Nobody else can read them, not even the Super Admin.</strong></li>
  <li><strong>Writing:</strong> <kbd>Enter</kbd> sends, <kbd>Shift</kbd>+<kbd>Enter</kbd> starts a new line. Type <code>@</code> and a name to mention someone (it is highlighted for them and counts even in a muted chat), and <code>#123</code> to link task 123. <code>*bold*</code>, <code>_italic_</code> and <code>`code`</code> work too. Point at your own message to edit or delete it.</li>
  <li><strong>Mute</strong> (<i class="bi bi-bell"></i>) a busy conversation so it stops adding to your count; mentions still count. You can leave a channel, except #general and the chats of projects you are on.</li>
  <li>New messages show up within a few seconds while the chat is open. Use the search box at the top of the list to find old messages in your conversations.</li>
</ul>
<p><strong>Who controls channels:</strong> whoever created a channel can rename it, remove people from a private channel or archive it (an archived channel stays readable). People with the <em>chat moderator</em> permission (the Super Admin by default) can do this for any channel they can see and remove messages in it. Who may chat and create channels is set under <strong>Roles &amp; Permissions</strong>.</p>

<h2 id="ask-seyal">Ask Seyal</h2>
<p>Click <strong><i class="bi bi-stars"></i> Ask Seyal</strong> at the top of any page and type a question in your own words. The answer appears in the panel, with links to the projects, tasks and pages it used.</p>
<ul>
  <li><strong>Good questions:</strong> "How many leave days do I have left?", "What is overdue for me this week?", "My net pay for the last 6 months", "Which projects are off track or at risk?", "Who is on leave next week?", "Hours logged on the website project this month, by person".</li>
  <li><strong>Text, table or chart:</strong> under the question box, choose <em>Answer as</em> Text, Table or Chart, or leave it on Auto to let Seyal pick. Under a chart, <em>Show the numbers</em> lists the figures it is drawn from.</li>
  <li><strong>Follow-ups</strong> work: after an answer, ask "only the urgent ones" or "and last month?". <i class="bi bi-plus-square"></i> starts a new conversation, <i class="bi bi-clock-history"></i> shows your recent questions and <i class="bi bi-trash3"></i> deletes your question history.</li>
  <li><strong>Only your data:</strong> Ask Seyal looks things up as you, so it uses the same projects, tasks and team you can already see. Your leave balance, payslips, expense claims and loans are your own: nobody can see them through Ask Seyal, and you cannot see anyone else's, even if you work in HR. It never reads employee records (ID, bank, documents) or chat messages, and it cannot change anything.</li>
  <li><strong>Private questions:</strong> only you can read your questions and answers. Administrators see how many questions were asked, not what they were.</li>
  <li><strong>Your own AI key:</strong> if your administrator allows it, you can use your own Claude, ChatGPT or Gemini account under <strong>My Profile → Ask Seyal: my own AI key</strong>. It is stored encrypted, never shown again, and used only for your questions; the company's daily limit does not apply to it.</li>
  <li><strong>Check important numbers:</strong> AI can make mistakes. Open the linked page before acting on a figure that matters.</li>
</ul>
<p>Ask Seyal appears once an administrator has turned it on (Settings → Ask Seyal). Who may use it is set under <strong>Roles &amp; Permissions</strong> (everyone except client logins by default), and there may be a daily limit on questions asked with the company AI.</p>

<h2 id="managers">For managers <?= $who('Managers') ?></h2>
<h3>Team Day</h3>
<p>Who has started, closed, not started, is on leave or started late — with hours, AI time and blockers for each person. A <i class="bi bi-geo-alt-fill"></i> pin next to a time shows where the day was started or closed (when location is switched on); click it to open the map. Click a name to see that person's day. From there you can <strong>Reopen</strong> a closed day (with a reason) or use <strong>Mark leave</strong> (see <a href="#leave">Leave and attendance</a>).</p>
<h3>Project Pulse</h3>
<p>Every project at a glance: % done, target date vs <strong>forecast</strong> date (from the last 4 weeks' pace), and 🟢 on track / 🟡 at risk / 🔴 off track. Also today's attendance, overdue tasks and weekly AI use.</p>
<h3>Task ratings and weekly reviews</h3>
<ul>
  <li><strong>Task ratings:</strong> when a task of someone who reports to you is done, rate its quality 1–5. Whether it was on time is worked out from the due date. The menu shows how many are waiting.</li>
  <li><strong>Weekly reviews:</strong> rate each direct report's week 1–5 with comments. You can share the comments; the rating stays private.</li>
</ul>

<h2 id="perf">Performance and appraisals</h2>
<ul>
  <li><strong>Performance score (0–100)</strong> = weightage × quality × on-time, compared with the best possible. Late tasks count at a reduced value (set by the administrator).</li>
  <li><strong>Appraisals</strong> go <em>Draft</em> → <em>Finalised</em> (figures frozen) → <em>Published</em>. The employee is emailed, reads it and clicks <em>Acknowledge</em>.</li>
  <li><strong>Employees see their own scores only after an appraisal is published.</strong></li>
</ul>

<h2 id="hr">Your employee details (HR)</h2>
<p>HR keeps one record per employee: personal details, address, emergency contacts, Aadhaar, PAN, UAN, passport, bank account for salary, education, nominee and employment details, plus document copies.</p>
<ol>
  <li>Open your name at the top right → <strong>My employee details</strong> (the dashboard also reminds you until you have sent them).</li>
  <li>Click <strong>Fill in my details</strong>. Fields marked <span class="text-danger">*</span> are needed. Use <strong>Save draft</strong> to finish later.</li>
  <li>Click <strong>Save and send to HR</strong>. Then upload copies (Aadhaar card, PAN card, certificates and so on) under <strong>Documents</strong>: PDF, JPG, PNG or WEBP, up to 5 MB each.</li>
  <li>HR checks your details and marks them <em>Verified</em>, or asks for changes (you'll see their note on the dashboard). After HR <em>locks</em> your record, ask HR to make any further change.</li>
</ol>
<p><strong>Who sees what:</strong> only you and HR see your details. Your managers see only your blood group and emergency contacts (on your page under Users). ID and bank numbers are hidden as <span class="font-monospace">•••• 1234</span> until someone clicks <em>Show full numbers</em>; when HR does that, it is recorded in the audit log. To change a saved number, type the new one; leave the box empty to keep it.</p>
<h3>For HR <?= $who('HR') ?></h3>
<ul>
  <li>To make someone HR, the Super Admin opens <strong>Users</strong>, edits that person and sets <strong>HR access</strong> to <em>View HR records</em>, <em>View and manage HR records</em> or <em>Manage HR records and payroll</em>. This works whatever their role. (A whole role can also be given HR access under <strong>Roles &amp; Permissions</strong>. The Super Admin always has it.) <strong>People → Employee records</strong> then lists everyone, with a badge for records waiting for you.</li>
  <li>Open a record to <strong>Mark as verified</strong>, <strong>Ask for changes</strong> (write what to fix), <strong>Lock</strong> it, fill in the <em>Employment</em> section (employee ID, joining date, type, location, probation, last working day, professional tax state, and whether the person is paid through payroll, PF and ESI) and keep private <em>HR notes</em>. Employment details are kept unencrypted so payroll can use them; ID and bank numbers stay encrypted.</li>
  <li>People with payroll access see <strong>HR &amp; Payroll settings</strong> on the Employee records page: the country and currency, the registered company name, address and logo for payslips, company PAN, TAN, PF and ESI codes (or, outside India, the company tax number), the default professional tax state, the financial year and the pay day.</li>
  <li>The fields follow the company's country. In India the record asks for Aadhaar, PAN, UAN, PF and ESIC numbers and the IFSC code; elsewhere it asks for a national ID number, tax number, IBAN (checked as you save) and SWIFT / BIC, and the account number may have letters.</li>
  <li><strong>Export to Excel</strong> gives every detail in full, for payroll or PF filing. Keep that file safe and delete it when done; each export is recorded in the audit log.</li>
  <li>Personal, ID, bank and other details are stored encrypted with the <code>app_key</code> in <code>config/config.php</code>. <strong>Keep a safe copy of that file</strong>: without it, the details and documents cannot be read, even from a backup.</li>
</ul>

<h2 id="onboarding">Onboarding and exit checklists</h2>
<p>When someone joins, HR adds them as a <strong>new joiner</strong>. Seyal creates their login, records their employment details and starts an <strong>onboarding checklist</strong>: the steps for the new person, their manager, HR and IT, each with a due date counted from the joining date.</p>
<h3>If you are new</h3>
<ol>
  <li>Open the <strong>Welcome</strong> email and click <strong>Set your password</strong>. The link works for 3 days; if it has expired, ask HR for a new one.</li>
  <li>Log in with your work email. The dashboard shows your onboarding progress and your next steps; your name at the top right → <strong>My onboarding</strong> opens the whole checklist.</li>
  <li>Some steps tick themselves: <em>Fill in your employee details</em> is done when you send them to HR, and upload steps are done when the document is uploaded on <strong>My employee details</strong>. Policy steps ask you to read the text and click <strong>Accept</strong>.</li>
</ol>
<h3>For managers <?= $who('Manager') ?></h3>
<p>You get an email when someone joins or leaves your team, listing your steps. They also appear under <strong>People → Onboarding</strong>; tick each one when done. The red number next to Onboarding counts steps due today or earlier.</p>
<h3>For HR <?= $who('HR') ?></h3>
<ul>
  <li><strong>People → Onboarding → New joiner</strong> (also on Employee records): name, work email, role, department, manager, joining date and employment details, the checklist to use, and whether to email the invite now. If email is not set up, or sending fails, you get a <strong>link to copy</strong> and send another way. On the checklist page you can send a new invite at any time; a new link replaces the old one.</li>
  <li>A checklist shows every step by owner. HR can tick any step for someone (for example a policy signed on paper), add a one-off step, remove a step or cancel the whole checklist. IT steps can be ticked by HR or by anyone who manages Settings.</li>
  <li><strong>Exit checklist:</strong> enter a <em>Last working day</em> in the person's Employment details and the exit checklist starts by itself (handover, exit interview, collecting equipment, removing access, relieving letter and final settlement). You can also start either checklist from the <em>Onboarding and exit</em> box on an employee record.</li>
  <li><strong>Checklist templates</strong> sets the steps. For each step choose who does it, how it gets done (ticked, details sent, details verified, a document uploaded, or read and accepted) and the day it is due: a negative number means before the joining date or last working day. Changing a template does not change checklists already started.</li>
</ul>

<h2 id="leave">Leave and attendance</h2>
<p>Everyone's attendance comes from <strong>Start Day</strong> and <strong>Close Day</strong>. Working days, weekly offs and holidays decide which days count, and leave is asked for and approved in Seyal.</p>
<h3>Taking leave</h3>
<ol>
  <li>Open <strong>Leave</strong> in the side menu. The cards show what you have left of each type this leave year, what you have taken and what is waiting for approval.</li>
  <li>Click <strong>Apply for leave</strong>, choose the type and the dates, and add a reason if you like. For one date you can ask for the first or second half only (if that type allows half days). Holidays and weekly offs inside the dates are not counted.</li>
  <li>The request goes to your manager (your <em>Reports to</em>; if there is nobody, HR). You get an email when it is approved or rejected.</li>
  <li>You can withdraw a request while it waits, and cancel approved leave that has not started yet. The days go back to your balance.</li>
</ol>
<p><strong>Leave types:</strong> paid types (for example casual, sick and earned leave) need enough balance. <em>Loss of pay</em> needs no balance but those days are not paid. Quotas are given at the start of the leave year (a share of it if you join during the year) or a little each month; some types carry unused days into the next year. Some types have a <em>monthly limit</em>: the most days you can take in one calendar month; days not used in a month are not added to the next.</p>
<p><strong>Work from home (working day types):</strong> some types, such as work from home, are asked for and approved like leave but are not leave. On those days you still click <strong>Start Day</strong> and <strong>Close Day</strong> as usual (and log your work if you normally do), and the day counts as a working day.</p>
<h3>Forgot to start or close your day?</h3>
<p>Open the day from <strong>My Day → My past days</strong> and click <strong>Ask to correct this day</strong>. Enter the times you really worked and a reason. When your manager approves, the day is changed to those times. On a day of half-day leave, click <em>Start Day</em> as usual for the half you work.</p>
<h3>For managers <?= $who('Managers') ?></h3>
<ul>
  <li>The red number next to <strong>Leave</strong> counts leave requests and day corrections waiting for you. Open <strong>Leave → To approve</strong>; you can approve, or reject with a note. The request page also shows who else in the team is away at the same time.</li>
  <li>On <strong>Team Day</strong>, <strong>Mark leave</strong> lets you choose the leave type for someone who did not come in. It is recorded as one approved day of leave and taken from their balance; <em>Undo leave</em> gives it back.</li>
  <li><strong>People → Attendance</strong> shows your team's month.</li>
</ul>
<h3>For HR <?= $who('HR') ?></h3>
<ul>
  <li><strong>People → Attendance</strong> is the monthly sheet: one row per person, one column per day. <strong>P</strong> present, <strong>HD</strong> half day, <strong>A</strong> absent, the leave code (CL, SL, EL…; ½ for half a day), <strong>LOP</strong> unpaid leave, <strong>H</strong> holiday and <strong>WO</strong> weekly off; a dot marks a late start. The totals show present days, paid leave, loss-of-pay days and <strong>payable days</strong> (present + paid leave + holidays and weekly offs). <strong>Excel</strong> downloads the sheet.</li>
  <li>A day counts as present when the time between Start and Close reaches the <em>full day</em> hours, and as a half day when it reaches the <em>half day</em> hours (set in <strong>Attendance → Settings</strong>, with the working days, the late-start time, whose attendance is tracked and the month the leave year starts). Days closed automatically count as present; check them and change them if needed.</li>
  <li>Click a day to see what was recorded and to <strong>change how it counts</strong> (present, half day or absent) with a reason. For leave, add a leave request instead so the balance is right.</li>
  <li><strong>Lock month</strong> (once the month is over) makes it final for payroll: nobody can change its days, leave or corrections. Decide waiting requests first. You can unlock it if something must be fixed.</li>
  <li><strong>Attendance → Holidays</strong>: add or remove holidays for each year. Nobody is marked absent on a holiday and leave does not count it.</li>
  <li><strong>Leave → Balances</strong> lists everyone's balance; open a name to see every credit and debit, <strong>adjust a balance</strong> (opening balance, compensatory day off) or <strong>add leave</strong> that is approved at once. <strong>Leave types</strong> sets the codes, quotas, how they are given, carry forward, the monthly limit and half days. Tick <strong>Working day</strong> for a type such as work from home: it is approved like leave but the person still starts and closes the day and counts as present (a blue dot on the sheet). With <em>Only what HR adds</em> it has no balance and only the monthly limit applies.</li>
</ul>
<h2 id="expenses">Expense claims</h2>
<ul>
  <li><strong>Claiming.</strong> Under <strong>Expenses → New claim</strong>, give the date, the amount, a category and what it was for, and attach the receipt (PDF or a photo, up to 5 MB). Claim one expense at a time. The claim goes to the same person who approves your leave (the person you report to, else your department head, else HR), and you can withdraw it while it waits. Receipts are stored encrypted; opening someone else's receipt is recorded in the Audit Log.</li>
  <li><strong>Approving.</strong> Managers see claims waiting for them under <strong>Expenses → To approve</strong> (the number on the menu), with the receipt one click away. A note is needed to reject. HR, and people who run payroll, can decide anyone's claim except their own, and see every claim under <strong>All claims</strong>, with an Excel export; managers see their team's.</li>
  <li><strong>Payment.</strong> By default an approved claim is paid back with the next salary: when a payroll is worked out, claims approved by the end of its month are added as a line that is not taxed and does not count for contributions, and they are marked paid when the payroll is locked. A payroll shows a warning if claims were approved after it was worked out: work it out again to add them. Claims in another currency, or approved after the month ended, wait for HR or the next payroll. HR can also <strong>Mark as paid</strong> a claim paid by bank transfer or cash, or cancel an approved claim, as long as the payroll that took it is still a draft.</li>
  <li><strong>Settings</strong> <?= $who('HR') ?> — the categories, the amount over which a receipt is needed (0: always), and whether approved claims are paid with the salary or by HR.</li>
</ul>

<h2 id="loans">Loans and advances</h2>
<ul>
  <li><strong>Asking.</strong> Under <strong>Loans → Ask for a loan or advance</strong>, give the amount, what it is for and, for a loan, how many monthly instalments you would like. A <em>salary advance</em> is taken back from the next salary in one go. HR decides; your page shows what is still owed and the months still to repay.</li>
  <li><strong>Approving</strong> <?= $who('HR') ?> — on the request, set the amount, the number of instalments and the first month of repayment, then <strong>Mark as paid out</strong> once the money is given. <strong>Add for someone</strong> adds an approved loan directly (tick <em>Already paid out today</em> if it was). The number on the menu counts requests to decide and loans to pay out. Nobody approves their own loan.</li>
  <li><strong>Repayment.</strong> Each payroll takes the monthly instalment from the salary as a deduction (named with what is still owed) once the loan is paid out and its first month has come; it does not change income tax. The repayment is recorded when the payroll is locked, and replaced if a corrected payroll is locked again. If someone's last working day falls in the month, everything they still owe is taken back, with a warning. A month without a payroll for them moves the plan on by a month.</li>
  <li><strong>Changes</strong> <?= $who('HR') ?> — change the monthly instalment, or choose a later first month to pause repayment; record money paid back directly; or write off the rest. Then work out any draft payroll again. A loan closes when it is repaid. <strong>All loans</strong> lists everyone's loans with what is still owed, with an Excel export.</li>
  <li><strong>Settings</strong> <?= $who('HR') ?> — whether employees can ask themselves (otherwise only HR adds loans) and the most monthly instalments. Loans are interest-free; where such a loan counts as a taxable benefit, add the benefit to the pay by hand.</li>
</ul>

<h2 id="letters">HR letters</h2>
<ul>
  <li><strong>My letters.</strong> Letters HR issues to you (appointment, confirmation, promotion, salary revision, transfer, experience and relieving letters, employment certificates and others) are listed under <strong>Letters</strong>, with your offer letter. Open one to print it or save it as a PDF. Your employee details page lists them too.</li>
  <li><strong>Issuing</strong> <?= $who('HR') ?> — <strong>Letters → Issue a letter</strong> (or <em>Issue a letter</em> on the person's employee page): choose the person and the letter, fill in what it needs (for example the effective date, the new designation, the new work location or department, or the subject of a warning) and click <strong>Prepare the letter</strong>. The text is filled in from the person's details; change it for this letter if needed, then <strong>Issue letter</strong>. Each letter gets a reference number (such as HR/2027/001) and is kept exactly as issued.</li>
  <li><strong>Options.</strong> <em>Show it to them under My letters</em> (untick to keep a letter internal), <em>Email them that it is ready</em>, and for promotion, confirmation and transfer letters, <em>update their record</em> (designation, confirmation date, or work location and department) at the same time. Experience and relieving letters use the last working day from the employee details, so set it first.</li>
  <li><strong>Salary in letters.</strong> People with payroll access can include the salary in force on the effective date: the annual CTC in the text and, for appointment, promotion and salary revision letters, the salary breakdown below it. A salary revision letter also shows the previous CTC, so add the new salary (from its start date) before issuing it. HR users without payroll access do not see letters that include a salary.</li>
  <li><strong>Withdraw</strong> <?= $who('HR') ?> — on the person's employee page, withdraw a letter issued by mistake, with the reason. The employee no longer sees it; HR still sees it, marked as withdrawn.</li>
  <li><strong>Templates</strong> <?= $who('HR') ?> — <strong>Letters → Templates</strong> holds the text of every letter. Change any of them (<em>Use the default text</em> brings the original back) or add your own letter types, for example an address proof letter. Use placeholders such as <code>{first_name}</code>, <code>{designation}</code>, <code>{effective_date}</code> and <code>{ctc}</code>; a paragraph whose placeholder has no value is left out. The reference number prefix is set there too. The signatory and the company name, address and logo come from <strong>Settings → HR &amp; Payroll</strong>, as on offer letters.</li>
  <li><strong>All letters</strong> lists every letter issued, with filters by letter, status and year, and an Excel export. Offer letters are listed there for people with payroll access.</li>
</ul>

<h2 id="salary">Salaries <?= $who('Payroll') ?></h2>
<p><strong>People → Salaries</strong> is for people with payroll access (HR access <em>Manage HR records and payroll</em>, set on the user's page by a Super Admin). Managers and other HR users do not see salaries. Opening a salary is recorded in the audit log; the amounts are stored encrypted and never appear in the log.</p>
<ul>
  <li><strong>Add salary</strong>: choose the date it starts, then fill the amounts from the <strong>annual CTC</strong>, the <strong>monthly take-home</strong> or the <strong>yearly take-home</strong>: pick one, enter the amount and click <strong>Fill</strong>. Seyal finds the gross pay that gives it; Basic is a share of the gross (50%), HRA a share of Basic (40%), fixed allowances as set, and the special allowance takes the rest. Change any amount by hand; the estimate on the right updates as you type and says if it no longer matches the amount you filled from.</li>
  <li>The <strong>CTC</strong> is gross pay plus what the employer pays on top: employer PF (shown as pension 8.33% on up to ₹25,000 and the rest to PF), employer ESI, PF admin and EDLI, gratuity provision (4.81% of Basic) and employer benefits such as medical insurance. Whether PF admin, EDLI and gratuity are included is set in <strong>Salary components</strong>.</li>
  <li><strong>Revise salary</strong> adds a new salary from a date (for example an increment from 1 April); the old one stays in the history and a future one shows as <em>Upcoming</em> until it starts.</li>
  <li>PF and ESI follow the employee record (<em>PF applies</em>, <em>ESI applies</em>). The <em>Professional tax state</em> can be chosen right on the salary form: the estimate changes as you pick it, and saving the salary also updates the employee record. New joiners get the default state from <strong>Settings → HR &amp; Payroll</strong>. ESI is only due when the ESI wage is ₹21,000 a month or less.</li>
  <li><strong>Income tax</strong>: choose the new or old regime, add other income the employee declared, and for the old regime their deductions (80C, 80D, HRA exemption…). The tax shown is an estimate for a full year; payroll works it out each month.</li>
  <li><strong>Salary components</strong> sets the earnings, fixed monthly deductions (such as the employee share of medical insurance) and <em>employer benefits</em> (such as medical insurance paid by the company: part of the CTC, not paid out), with how <em>Fill</em> sets them and whether each counts for tax, PF, ESI and attendance. It also sets whether PF is worked out on the PF wage up to ₹25,000 (the ceiling since 17 September 2026) or on the full wage, and what the CTC includes.</li>
  <li>The statutory rates (PF, ESI, professional tax for Karnataka and Tamil Nadu, income-tax slabs) are built in. Check them with your accountant each financial year.</li>
</ul>
<h3 class="h6 mt-3" id="offer-letters">Offer letters</h3>
<ul>
  <li>On <strong>Onboarding → New joiner</strong>, payroll people see <strong>Salary and offer letter</strong>: fill the salary from the annual CTC or the take-home (the gross, take-home and CTC show as you type), and switch on <em>Email them the offer letter now</em>. The salary is saved from the joining date. The letter can go to their work email or a personal email.</li>
  <li>The email has a link to the letter, which works without logging in. The joiner can print it or save it as a PDF, and <strong>accept</strong> or <strong>decline</strong> it (with a reason) until the reply-by date. Whoever sent it gets an email with the answer.</li>
  <li>On the person's salary page, the <strong>Offer letter</strong> card shows the status (waiting, accepted, declined, expired), and lets you view the letter, send it again (the earlier link stops working) or withdraw it. If email is not set up, copy the link from there.</li>
  <li>The letter text, who signs it and how many days the joiner has to reply are set in <strong>Settings → HR &amp; Payroll → Offer letter</strong>. Use placeholders such as <code>{designation}</code>, <code>{joining_date}</code> and <code>{ctc}</code>; a paragraph whose placeholder has no value (for example no manager) is left out. The salary annexure (earnings, employer contributions, CTC and estimated take-home) is added below the letter. A letter that has been sent does not change if the salary or the template changes later.</li>
</ul>
<h3 class="h6 mt-3" id="my-salary">My salary</h3>
<p>Everyone with a salary sees <strong>My salary</strong> in their profile menu (top right): their current salary with earnings, deductions, estimated take-home and CTC, their salary history, the income-tax estimate and their offer letter. A future revision shows from the day it starts.</p>
<p><strong>Payslips</strong> are on the same page once a month's payroll is locked: open one to see it, then <em>Print / Save as PDF</em>. Each payslip shows your paid and unpaid days, earnings, deductions, net pay in words and your totals for the financial year so far. <strong>Yearly statement</strong> lists every month of a financial year with the income tax worked out and deducted. The dashboard shows your next payday, your latest payslip and your leave balance.</p>
<h2 id="payroll">Payroll <?= $who('Payroll') ?></h2>
<p><strong>People → Payroll</strong> works out everyone's pay for a month. Like salaries, it is for people with payroll access; anyone given the <em>View payroll registers and reports</em> permission (Roles &amp; Permissions) can see runs and download the reports but not change them or download bank details.</p>
<ol>
  <li><strong>Work out payroll</strong>: choose the month. Everyone on payroll who was employed in the month and has a salary is included; anyone without a salary is listed so you can add it.</li>
  <li><strong>How pay is worked out</strong>: each day of the month counts at the salary in force that day, so a joiner, a leaver or a salary change part-way through the month is paid for their days only. Earnings set to change with attendance are cut for unpaid days (absent, unpaid leave, half days) from the attendance sheet; a month is counted in calendar days. People whose attendance is not tracked are paid for every day employed.</li>
  <li><strong>Deductions</strong>: PF on the month's PF wage, ESI when the full-month ESI wage is within the limit (a short month does not make it due), professional tax by state (Karnataka ₹300 in February), and income tax: the tax on the projected year (pay already paid in locked payrolls, this month, and the current salary for the rest of the financial year), less tax already deducted, spread over the months left.</li>
  <li><strong>Check and adjust</strong>: open a person to see each line, add <em>adjustments</em> for this month only (bonus, arrears, incentive, reimbursement, leave encashment and notice pay to pay; loan or advance recovery to deduct; mark whether an addition is taxable), or set the income tax by hand. A warning sign shows things to check: missing bank details, UAN, ESI number or PAN, no professional tax state, net pay below zero, someone leaving. <strong>Work out again</strong> picks up salary and attendance changes and keeps adjustments.</li>
  <li><strong>Approve</strong> needs the month's attendance to be locked. When <em>Settings → HR &amp; Payroll</em> asks for a second person, someone who did not work out or change the payroll must approve it. <strong>Back to draft</strong> undoes an approval; while a payroll is approved or locked, its attendance cannot be unlocked.</li>
  <li><strong>Lock</strong> once salaries are paid. Its pay and tax count as already paid for the next months' income tax, and everyone in it can open and download their payslip under <em>My salary</em> (no email is sent). <em>Settings → HR &amp; Payroll</em> can also show employer contributions on payslips.</li>
  <li><strong>Unlock to correct</strong> (the latest locked month, while no later month is approved) asks for a reason and makes the payroll a draft again. The figures as they were are kept as history. Correct, approve and lock again: the payslips of people whose pay changed are marked <em>Revised</em>. The payslip icon on each row shows a person's payslip at any stage (marked <em>Draft</em> until locked).</li>
</ol>
<p><strong>Export</strong> gives the payroll register, a bank transfer sheet (net pay with account numbers and IFSC), the PF ECR text file for the EPFO portal, ESI contributions, professional tax by state and the income tax (TDS) summary. Every view and export is recorded in the audit log.</p>
<p><strong>Year reports</strong> (below the list of payrolls) open anyone's <strong>salary statement</strong> for a financial year, and download the <strong>Form 16 Part B</strong> figures for everyone: gross salary, the part not taxable, standard deduction, professional tax, taxable income, tax on it and income tax deducted. They use locked payrolls only. Form 16 itself is issued from the TRACES portal.</p>
<h3 class="h6 mt-3" id="country">Country and currency</h3>
<p>The company's <strong>country</strong> is chosen when Seyal is installed (India if none was picked). Check it and the <strong>currency</strong> under <em>Settings → HR &amp; Payroll</em> before adding salaries. Choosing a country picks its usual currency and financial year (April in India, January elsewhere); you can change both. Once a payroll has been run they are locked, because amounts are never converted between currencies. Amounts show with the currency's decimals (none for Rupees, three for Kuwaiti Dinars) and net pay in words uses its names ("Dirhams … and … Fils Only").</p>
<p><strong>India</strong> has PF, ESI, professional tax, income tax, the PF, ESI, PT and TDS exports, Form 16 figures and Statutory rules built in. <strong>Other countries</strong> run the same payroll (attendance, proration, adjustments, approval, payslips, statements and the bank sheet with IBAN and SWIFT) and HR sets up the country's contributions and income tax under <strong>Statutory rules</strong> (see below). Until then nothing statutory is deducted.</p>
<p><strong>Statutory rules</strong> (India, on the Payroll page) holds the PF, ESI, professional tax and income tax rates as versions by start date: a payroll uses the version in force on the last day of its month, salary estimates use today's. It starts with the rules from April 2025 (PF wage ceiling ₹15,000) and from 17 September 2026 (ceiling ₹25,000). When the law changes, add a <strong>New version</strong> from the date it starts; it is filled in from today's rules so you only change what is new.</p>
<h3 class="h6 mt-3" id="custom-rules">Statutory rules outside India</h3>
<p>For other countries, <strong>Payroll → Statutory rules → New version</strong> starts empty; you add what your country needs:</p>
<ul>
  <li><strong>Contributions and deductions</strong> (social security, pension, health insurance…): a code and a name, the wage it is worked out on (gross pay, taxable pay or chosen components) and either a <strong>percentage</strong> for the employee and for the employer, with an optional monthly wage cap, or a <strong>table by wage</strong> with fixed employee and employer amounts for each band. <em>Due from</em> and <em>Due up to</em> limit it to a range of monthly wage, judged on the full month's salary. Tick <em>Employee part is free of income tax</em> when it is deducted before tax. The employee part comes off pay; the employer part adds to the cost to company. Payroll adjustments never count.</li>
  <li><strong>Income tax</strong> (optional): the name on payslips (for example PAYE), yearly slabs (income from, rate %) and a tax-free allowance. <em>Over the year</em> projects the year's taxable pay, takes off tax already deducted in locked payrolls and spreads the rest over the months left; <em>Each month on its own</em> taxes each month's pay as if it were every month. Only components marked <strong>Taxable</strong> count. The tax for a month can still be set by hand on the person's payroll.</li>
</ul>
<p>Payslips, the register, statements and the <strong>Contributions and tax</strong> export show each line by its name. Every payslip keeps the lines it was worked out with, so changing the rules later never changes a locked month. Check the rates with your accountant before the first payroll.</p>
<p>Each contribution also has <strong>Applies to</strong>: <em>Everyone</em>, <em>Nationals only</em> or <em>Everyone but nationals</em>. Whether someone is a national is set on their employee record (<em>National of the company's country</em>, under Employment); not set counts as not a national.</p>

<h3 class="h6 mt-3" id="provider">Pay worked out by a payroll provider</h3>
<p>In many countries (much of Europe, for example) an outside payroll provider or accountant works out income tax and social contributions. Outside India, choose <strong>Our payroll provider or accountant</strong> under <em>Settings → HR &amp; Payroll → Who works out pay</em>. Seyal still keeps attendance, salaries and adjustments; each month:</p>
<ol>
  <li>Work out the payroll as usual and add any adjustments. The figures are Seyal's estimate until the provider's results come in.</li>
  <li>On the payroll, click <strong>Inputs</strong> and send the file to the provider: each person's employee ID, IDs and IBAN, joining and leaving dates, what changed this month, paid and unpaid days, monthly salary, this month's amount for each component and the adjustments.</li>
  <li>The provider sends back their results. <strong>Results template</strong> gives them a sheet to fill in; any CSV or Excel file works if it has an <em>Employee ID</em> and a <em>Net pay</em> column, and it may also have <em>Gross pay</em>, <em>Income tax</em>, <em>Employee contributions</em> and <em>Employer contributions</em>. Amounts can be written either 1,234.56 or 1.234,56.</li>
  <li>Choose the file and click <strong>Import results</strong>. Each person's payroll page, payslip and the register then show the provider's figures; whatever they took off that is not tax or contributions shows as <em>Other deductions (provider)</em>, so everything adds up to their net pay.</li>
  <li>Approve and lock as usual. A payroll cannot be approved until everyone in it has results.</li>
</ol>
<p>Results are kept when the payroll is worked out again. If someone's days, salary or adjustments change afterwards, their results are dropped and the payroll page asks you to send the inputs again. Everyone needs an employee ID for their results to be matched.</p>

<h3 class="h6 mt-3" id="gulf">UAE and Saudi Arabia</h3>
<ul>
  <li><strong>Ready-made rules.</strong> On <em>Statutory rules</em>, <strong>Start from…</strong> fills a new version with the usual contributions: in the UAE, pension (GPSSA) for UAE nationals, 11% employee and 12.5% employer; in Saudi Arabia, GOSI on basic pay and housing up to 45,000 a month: annuities 9% + 9% and unemployment insurance (SANED) 0.75% + 0.75% for Saudis, and occupational hazards 2% employer for everyone. Neither country has income tax on salaries. Rates change (for example for new GOSI entrants), so check every rate before saving.</li>
  <li><strong>End-of-service gratuity.</strong> When someone's <em>Last working day</em> falls in the payroll month, their payroll page shows the gratuity and <strong>Add to this month's pay</strong> adds it as an adjustment (not taxable). UAE: nothing under a year of service, then 21 days' wage for each of the first five years and 30 days' for each year after, a day being a thirtieth of the monthly wage, at most two years' wage. Saudi Arabia: half a month's wage for each of the first five years and a month's for each year after; on resignation nothing under two years, a third up to five, two thirds up to ten, all of it from ten. Set <em>Reason for leaving</em> on the employee record. The wage is made of the components chosen under <em>Settings → HR &amp; Payroll</em> (usually basic pay in the UAE, basic and housing in Saudi Arabia). Unpaid leave is not taken off the service, so adjust the amount if it should be. The <strong>End-of-service gratuity provision</strong> export lists what is owed to everyone at the month's end, for the accounts.</li>
  <li><strong>WPS salary file (UAE).</strong> Enter the company's <em>MOHRE employer ID</em> (13 digits) and its bank's <em>routing code</em> (9 digits) under <em>Settings → HR &amp; Payroll</em>, and each person's <em>MOHRE person ID</em> (14 digits), <em>IBAN</em> and <em>Bank routing code</em> on their employee record. <strong>Export → WPS salary file (SIF)</strong> on a payroll then gives the file to upload to your bank or exchange house: net pay split into fixed and variable (adjustments added that month) and unpaid days as leave. If anything is missing, Seyal lists it instead of making a file the bank would reject.</li>
  <li><strong>Weekend.</strong> The working week is set under <em>Attendance → Settings</em> (for example Monday to Friday in the UAE, Sunday to Thursday in Saudi Arabia); a new installation picks the country's usual week.</li>
</ul>

<h2 id="reports">Reports and exports</h2>
<p><strong>Reports</strong> offers Timesheets, AI usage, Project status, Performance and Attendance, filtered by period, person, department or project. Export to <strong>Excel</strong>, <strong>CSV</strong> or <strong>PDF</strong> (choose <em>Save as PDF</em> in the print window). In Excel and CSV, hours are decimal numbers (1 h 20 min = 1.33) so they can be added up.</p>

<h2 id="clients">Clients and the client portal <?= $who('Managers') ?></h2>
<p>Project managers, department heads and senior management can add clients. On a client's page, <strong>Client portal access → Add a portal login</strong> gives the client a read-only view of their own projects' progress, status and dates — never hours, ratings, comments, files, AI use or staff details. Switch off <em>Show in client portal</em> on a project to hide it.</p>

<h2 id="admin">For administrators <?= $who('Admins') ?></h2>
<ul>
  <li><strong>Users</strong> — add people, set their role, department and <em>Reports to</em> (this builds the hierarchy and decides who rates whom). Deactivate rather than delete, to keep history. <strong>Org Chart</strong> shows the structure. By default Team Members don't see these two menus; change this under <em>Roles &amp; Permissions</em>.</li>
  <li><strong>Roles &amp; Permissions</strong> — what each role may do.</li>
  <li><strong>AI Tools</strong> — the list of tools people can pick.</li>
  <li><strong>Settings:</strong>
    <ul>
      <li><em>General</em> — company name, time zone, date format, default language for new users.</li>
      <li><em>Email</em> and <em>Microsoft Teams</em> — where Close Day summaries and digests go (each has a test button).</li>
      <li><em>Daily work</em> — who logs their day, reminder times, and <strong>Location at Start Day and Close Day</strong> (Off / Ask / Required; needs HTTPS). Working days and holidays are under <strong>People → Attendance</strong>.</li>
      <li><em>Ask Seyal</em> — turn it on, set the company AI (Claude, ChatGPT, Gemini, or a local model run with Ollama: provider, API key, model and a daily limit per person) and choose whether people may add their own AI key in My Profile. <strong>Test connection</strong> checks the company key. The tab shows how many questions were asked in the last 30 days, never what was asked.</li>
      <li><em>Performance</em>, <em>File uploads</em>, <em>Backup</em> (back up now, nightly backups), <em>Demo data</em>, <em>System</em> (version, scheduler, <strong>Run database updates</strong> after an upgrade).</li>
    </ul></li>
  <li><strong>Audit Log</strong> — every change: who, what and when.</li>
</ul>

<h2 id="phone">Using Seyal on your phone</h2>
<p>Seyal works in any phone browser. To open it like an app with its own icon: on <strong>Android (Chrome)</strong> choose <em>⋮ → Add to Home screen / Install app</em>; on <strong>iPhone (Safari)</strong> tap <em>Share → Add to Home Screen</em>. On a phone the side menu opens with the <i class="bi bi-list"></i> button.</p>

<h2 id="faq">Questions and fixes</h2>
<dl>
  <dt>My location is not captured at Start / Close Day.</dt>
  <dd>Allow location for the site (🔒 icon next to the address → Location → Allow) and make sure location is on in your phone. Browsers only share location on <strong>https://</strong> addresses (or localhost). If it still fails, tell your administrator.</dd>
  <dt>I can't see "Add task" on a project.</dt>
  <dd>Only project managers can add tasks, unless the project has <em>Team members can add their own tasks</em> switched on and you are on its team.</dd>
  <dt>I forgot to start or close my day.</dt>
  <dd>Open the day from My Day → My past days and click <em>Ask to correct this day</em> (see <a href="#leave">Leave and attendance</a>).</dd>
  <dt>I closed my day too early.</dt>
  <dd>Ask your manager to reopen it from Team Day.</dd>
  <dt>I can't see my performance score.</dt>
  <dd>Scores become visible once your manager publishes an appraisal for that period.</dd>
  <dt>The page says "The system is being updated".</dt>
  <dd>An administrator needs to run <em>Settings → System → Run database updates</em>. Try again in a few minutes.</dd>
  <dt>Something looks wrong after an update.</dt>
  <dd>Reload the page without the cache: <kbd>Ctrl</kbd>+<kbd>F5</kbd> (Windows) or <kbd>Cmd</kbd>+<kbd>Shift</kbd>+<kbd>R</kbd> (Mac).</dd>
</dl>

<h2 id="support">Getting more help</h2>
<ul>
  <li>Watch the tour again: <i class="bi bi-question-circle"></i> → <strong>Take the tour</strong>.</li>
  <li>Ask your manager or your Seyal administrator.</li>
  <li>Installation and setup support from the developers: <a href="<?= e(APP_SUPPORT_URL) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://#', '', APP_SUPPORT_URL)) ?></a>.</li>
</ul>
